<?php

declare(strict_types=1);

/**
 * Detector estático determinista de calidad UX/UI y reglas de Eber Framework.
 *
 * Uso CLI:
 *   php frame_ui_detect.php <ruta1> [ruta2...] [--json] [--platform=web|mobile|universal]
 *                           [--config=<ruta>] [--strict-frame] [--include-tests] [--list-rules]
 *
 * Códigos de salida:
 *   0 = Sin hallazgos (al menos 1 archivo soportado escaneado)
 *   2 = Se encontraron hallazgos (impresos en stdout)
 *   1 = Error de argumentos/rutas/lectura o 0 archivos soportados escaneados
 *
 * Basado en ideas de Impeccable (Apache 2.0), Hallmark (MIT), Unslop (CC BY 4.0)
 * e idnd (MIT), reescrito nativamente en PHP 8+ para Eber Framework.
 */

final class FrameUiDetector
{
  private const MAX_FILE_BYTES = 1000000;

  /** @var array<int, string> */
  private const SUPPORTED_EXTENSIONS = [
    "php",
    "html",
    "htm",
    "css",
    "js",
    "mjs",
    "jsx",
    "tsx",
    "vue",
    "svelte",
    "json",
  ];

  /** @var array<int, string> */
  private const EXCLUDED_DIRS = [
    "vendor",
    "node_modules",
    "logs",
    "cache",
    "uploads",
    "dist",
    "build",
    "coverage",
    "generated",
    "__generated__",
    "pods",
    "deriveddata",
    "carthage",
    "www",
  ];

  /** @var array<int, string> */
  private const TEST_DIRS = [
    "test",
    "tests",
    "testing",
    "__tests__",
    "__mocks__",
    "__fixtures__",
    "fixtures",
    "mocks",
    "e2e",
  ];

  /** @var array<int, string> */
  private const EXCLUDED_REL_PREFIXES = [
    "app/public/min/",
  ];

  /** @var array<int, string> */
  private const EXCLUDED_REL_FILES = [
    "app/public/css/jit-compiled.css",
    "app/config/preloadfonts.json",
  ];

  private string $platform;
  private bool $strictFrame;
  private bool $includeTests;
  /** @var array<int, string> */
  private array $ignoreRules;
  /** @var array<int, string> */
  private array $ignorePaths;

  /** @var array<int, array<string, mixed>> */
  private array $findings = [];
  /** @var array<int, array<string, string>> */
  private array $skipped = [];
  /** @var array<int, string> */
  private array $errors = [];
  private int $filesScanned = 0;
  private bool $hasGlobalReducedMotionReset = false;

  /**
   * @param string             $platform
   * @param bool               $strictFrame
   * @param bool               $includeTests
   * @param array<int, string> $ignoreRules
   * @param array<int, string> $ignorePaths
   */
  public function __construct(
    string $platform = "web",
    bool $strictFrame = false,
    bool $includeTests = false,
    array $ignoreRules = [],
    array $ignorePaths = []
  ) {
    $this->platform = $platform;
    $this->strictFrame = $strictFrame;
    $this->includeTests = $includeTests;
    $this->ignoreRules = array_values(array_unique(array_map("strtolower", $ignoreRules)));
    $this->ignorePaths = array_values(array_unique(array_map(static fn (string $p): string => self::normPath($p), $ignorePaths)));
  }

  /**
   * Devuelve el catálogo completo de reglas soportadas con severidad y descripción.
   *
   * @return array<string, array{severity: string, platform: string, summary: string, fix: string}>
   */
  public static function ruleCatalog(): array
  {
    return [
      // Reglas web / universales
      "clickable-div" => [
        "severity" => "Critical",
        "platform" => "web",
        "summary" => "Elemento no interactivo (div/span/article/li) con manejador de clic sin semántica de botón.",
        "fix" => "Reemplazar por <button type=\"button\"> o <a href=\"...\">.",
      ],
      "focus-removed" => [
        "severity" => "Critical",
        "platform" => "web",
        "summary" => "outline: none / 0 sin reemplazo visible en :focus-visible.",
        "fix" => "Usar :focus-visible con anillo visible (ej. focus-ring2 o outline con variable de tema).",
      ],
      "hover-no-focus" => [
        "severity" => "Noticeable",
        "platform" => "web",
        "summary" => "Hoja de estilo con estados :hover sin contraparte :focus o :focus-visible.",
        "fix" => "Emparejar los estilos interactivos de :hover con :focus-visible.",
      ],
      "zoom-disabled" => [
        "severity" => "Critical",
        "platform" => "web",
        "summary" => "Viewport o script bloquea el zoom del navegador (user-scalable=no, maximum-scale=1 o gesturestart).",
        "fix" => "Eliminar la restricción de zoom para permitir escalado hasta 200%+.",
      ],
      "img-no-alt" => [
        "severity" => "Critical",
        "platform" => "web",
        "summary" => "Etiqueta <img> sin atributo alt.",
        "fix" => "Añadir alt descriptivo (o alt=\"\" si es puramente decorativa) o usar ViewOptimizerModule.",
      ],
      "reduced-motion" => [
        "severity" => "Noticeable",
        "platform" => "web",
        "summary" => "Animaciones o transiciones CSS sin respaldo @media (prefers-reduced-motion: reduce).",
        "fix" => "Añadir bloque @media (prefers-reduced-motion: reduce) que reduzca o desactive el movimiento.",
      ],
      "hidden-at-rest" => [
        "severity" => "Noticeable",
        "platform" => "web",
        "summary" => "Contenido oculto en reposo (opacity: 0) dependiente de JS para revelarse.",
        "fix" => "Ocultar solo bajo clase establecida por JS (.js .reveal) o mantener visible en reposo.",
      ],
      "rtl-physical" => [
        "severity" => "Noticeable",
        "platform" => "web",
        "summary" => "Propiedades físicas left/right o letter-spacing en archivo con soporte RTL.",
        "fix" => "Migrar a propiedades lógicas (margin-inline-start, padding-inline-end, text-align: start).",
      ],
      "placeholder-label" => [
        "severity" => "Noticeable",
        "platform" => "web",
        "summary" => "Campo de formulario usa placeholder como sustituto de <label> o aria-label.",
        "fix" => "Asociar un <label for=\"...\"> visible o usar FormUiModule (uiInput()).",
      ],
      "slop-gradient" => [
        "severity" => "Noticeable",
        "platform" => "universal",
        "summary" => "Gradiente morado/índigo/rosa genérico de plantilla IA.",
        "fix" => "Usar superficies y acento semántico de _configTheme.css.",
      ],
      "gradient-text" => [
        "severity" => "Noticeable",
        "platform" => "web",
        "summary" => "Texto con background-clip: text / gradiente decorativo.",
        "fix" => "Usar color de texto sólido con contraste >= 4.5:1.",
      ],
      "glow-shadow" => [
        "severity" => "Noticeable",
        "platform" => "web",
        "summary" => "Sombra de neón o resplandor coloreado decorativo.",
        "fix" => "Usar bordes sutiles o elevación neutra.",
      ],
      "decorative-blob" => [
        "severity" => "Noticeable",
        "platform" => "web",
        "summary" => "Mancha o blob desenfocado decorativo de fondo.",
        "fix" => "Eliminar el adorno y dejar que el contenido lleve la jerarquía.",
      ],
      "glass-everywhere" => [
        "severity" => "Noticeable",
        "platform" => "web",
        "summary" => "Uso repetido de backdrop-filter: blur sobre tarjetas o contenido.",
        "fix" => "Mantener superficies de contenido opacas con variables de _configTheme.css.",
      ],
      "sparkle-icon" => [
        "severity" => "Noticeable",
        "platform" => "universal",
        "summary" => "Icono de destellos (✨ / sparkles) usado como adorno o botón IA.",
        "fix" => "Reemplazar por un verbo claro o icono svg() funcional del dominio.",
      ],
      "emoji-icon" => [
        "severity" => "Noticeable",
        "platform" => "universal",
        "summary" => "Emoji usado en lugar de un icono de interfaz.",
        "fix" => "Reemplazar por un icono vectorial consistente (en Eber Framework, svg('nombre', 'x16 textc')).",
      ],
      "nested-cards" => [
        "severity" => "Noticeable",
        "platform" => "web",
        "summary" => "Tarjetas anidadas dentro de tarjetas.",
        "fix" => "Aplanar la jerarquía usando espacio y separadores en vez de cajas anidadas.",
      ],
      "static-badge" => [
        "severity" => "Minor",
        "platform" => "web",
        "summary" => "Insignia estática ('New', 'Beta', 'Hot', 'Nuevo') escrita en HTML sin condición real.",
        "fix" => "Eliminar la insignia decorativa o vincularla a un estado real del dominio.",
      ],
      "icon-tile" => [
        "severity" => "Noticeable",
        "platform" => "web",
        "summary" => "Contenedor cuadrado tintado con icono por cada fila o tarjeta.",
        "fix" => "Mostrar el icono limpio con color de texto o eliminar iconos redundantes.",
      ],
      "edge-stripe" => [
        "severity" => "Noticeable",
        "platform" => "web",
        "summary" => "Franja lateral gruesa coloreada sobre tarjeta o panel genérico.",
        "fix" => "Reservar bordes laterales solo para citas, alertas o estados activos.",
      ],
      "decorative-numbering" => [
        "severity" => "Noticeable",
        "platform" => "web",
        "summary" => "Numeración decorativa '01', '02', '03' sobre bloques que no son pasos secuenciales.",
        "fix" => "Eliminar los números o convertir a <ol> si representan pasos reales.",
      ],
      "tracked-caps-label" => [
        "severity" => "Noticeable",
        "platform" => "web",
        "summary" => "Etiqueta en mayúsculas con letter-spacing amplio o encabezado genérico ('Overview', 'Quick actions').",
        "fix" => "Usar sentence case y sustantivos propios del producto.",
      ],
      "accent-word" => [
        "severity" => "Minor",
        "platform" => "web",
        "summary" => "Una palabra aislada tintada en color de acento dentro de un titular.",
        "fix" => "Mantener el titular en un solo color tipográfico limpio.",
      ],
      "template-punctuation" => [
        "severity" => "Minor",
        "platform" => "web",
        "summary" => "Puntuación de plantilla: puntos medios (·) o flechas (→) pegadas a cada enlace/CTA.",
        "fix" => "Usar separación tipográfica real y botones/enlaces con verbos concretos.",
      ],
      "heavy-weight" => [
        "severity" => "Minor",
        "platform" => "web",
        "summary" => "Peso tipográfico 900 / black en encabezados o etiquetas de app.",
        "fix" => "Limitar a dos pesos funcionales (400 regular y 600/700 semibold/bold).",
      ],
      "off-grid-spacing" => [
        "severity" => "Minor",
        "platform" => "web",
        "summary" => "Espaciado arbitrario fuera de escala de 4px (ej. 13px, 7px, 19px).",
        "fix" => "Normalizar a múltiplos de 4px/8px (utilidades JIT p8, p16, p24, gap8, gap16).",
      ],
      "transition-all" => [
        "severity" => "Noticeable",
        "platform" => "web",
        "summary" => "Uso de transition: all / transition-all que anima propiedades de layout.",
        "fix" => "Transicionar solo propiedades explícitas (opacity, transform, color, border-color).",
      ],
      "hover-scale" => [
        "severity" => "Noticeable",
        "platform" => "web",
        "summary" => "Tarjetas o elementos que crecen al pasar el ratón (hover-scale / :hover transform: scale).",
        "fix" => "Usar cambio sutil de borde o superficie en lugar de escalar bloques.",
      ],
      "decorative-pulse" => [
        "severity" => "Noticeable",
        "platform" => "web",
        "summary" => "Animación infinita pulse/bounce sobre elementos que no son skeletons ni estado en vivo.",
        "fix" => "Retirar la animación infinita.",
      ],
      "animate-layout" => [
        "severity" => "Noticeable",
        "platform" => "web",
        "summary" => "Animación o transición de width/height/top/left/margin/padding.",
        "fix" => "Animar únicamente transform y opacity.",
      ],
      "count-up" => [
        "severity" => "Minor",
        "platform" => "web",
        "summary" => "Estadística animada que cuenta desde cero al cargar la página.",
        "fix" => "Mostrar el valor real inmediatamente.",
      ],
      "buzzword-copy" => [
        "severity" => "Noticeable",
        "platform" => "universal",
        "summary" => "Copy de relleno o hype IA en inglés ('Unlock your potential', 'seamless', 'supercharge').",
        "fix" => "Reescribir con sustantivos y verbos reales del producto.",
      ],
      "welcome-back" => [
        "severity" => "Minor",
        "platform" => "universal",
        "summary" => "Saludo genérico 'Welcome back' / 'Bienvenido de vuelta' ocupando el titular principal.",
        "fix" => "Encabezar con la tarea o el contenido que el usuario vino a gestionar.",
      ],
      "oops-error" => [
        "severity" => "Noticeable",
        "platform" => "universal",
        "summary" => "Mensaje de error genérico ('Oops!', 'Something went wrong', '¡Ups!') sin causa ni siguiente paso.",
        "fix" => "Explicar qué falló y qué acción concreta puede realizar el usuario.",
      ],
      "vague-button" => [
        "severity" => "Minor",
        "platform" => "universal",
        "summary" => "Botón con etiqueta vaga ('Submit', 'Enviar', 'Click here', 'Aceptar').",
        "fix" => "Usar un verbo específico ('Guardar pedido', 'Publicar artículo').",
      ],
      "narrated-ui" => [
        "severity" => "Minor",
        "platform" => "universal",
        "summary" => "Texto que narra la propia interfaz ('Click the button below', 'Usa el formulario de arriba').",
        "fix" => "Eliminar la narración y dejar que el control hable por sí mismo.",
      ],
      "reassurance-note" => [
        "severity" => "Minor",
        "platform" => "web",
        "summary" => "Nota repetitiva de tranquilidad bajo botones ('No credit card required', 'Sin tarjeta de crédito').",
        "fix" => "Mostrar políticas reales solo donde el usuario decide.",
      ],
      "staccato-slogan" => [
        "severity" => "Minor",
        "platform" => "universal",
        "summary" => "Eslogan de palabras sueltas con punto ('Plan. Track. Ship.').",
        "fix" => "Escribir una frase concreta sobre lo que hace el producto.",
      ],
      "em-dash" => [
        "severity" => "Minor",
        "platform" => "universal",
        "summary" => "Raya larga (—) usada para unir cláusulas en microcopy de interfaz.",
        "fix" => "Reemplazar por punto o coma (permitida solo como guion solitario para valor vacío).",
      ],
      "placeholder-content" => [
        "severity" => "Critical",
        "platform" => "universal",
        "summary" => "Contenido de marcador de posición sin reemplazar (Lorem ipsum, John Doe, Acme Inc, $123,456, pravatar).",
        "fix" => "Usar datos reales o marcar explícitamente como datos de ejemplo.",
      ],
      "unverified-claim" => [
        "severity" => "Noticeable",
        "platform" => "universal",
        "summary" => "Prueba social o promesa de velocidad no verificada ('Trusted by 10,000+', '10x faster').",
        "fix" => "Confirmar con el propietario del producto o eliminar.",
      ],
      "invented-stat" => [
        "severity" => "Noticeable",
        "platform" => "universal",
        "summary" => "Métrica o KPI estático sospechoso de ser inventado en el marcado.",
        "fix" => "Conectar a datos reales del modelo o retirar la tarjeta.",
      ],
      "hover-only" => [
        "severity" => "Noticeable",
        "platform" => "mobile",
        "summary" => "Interacción dependiente de :hover en proyecto móvil.",
        "fix" => "Reemplazar por estados táctiles (active/pressed) o acciones visibles.",
      ],
      // 16 reglas exclusivas de Eber Framework (12 arquitectura/seguridad/tema + 4 anti-FOUC/CLS)
      "frame-raw-echo" => [
        "severity" => "Critical",
        "platform" => "web",
        "summary" => "Impresión directa de variable con etiqueta short-echo o echo sin escapar con e()/eUrl()/safeCssColor().",
        "fix" => "Envolver la salida en e(), eUrl(), safeCssColor(), __(), nd(), svg(), uiInput() o _chart().",
      ],
      "frame-missing-csrf" => [
        "severity" => "Critical",
        "platform" => "web",
        "summary" => "Formulario HTML method=\"post\" sin csrf_field() ni _form()/uiForm().",
        "fix" => "Añadir <?= csrf_field() ?> dentro del <form> o construirlo con FormUiModule.",
      ],
      "frame-hardcoded-hex" => [
        "severity" => "Noticeable",
        "platform" => "web",
        "summary" => "Color hex/rgb literal en theme.css o style=\"...\" de vistas que rompe [data-theme=\"dark\"].",
        "fix" => "Reemplazar por variables semánticas de _configTheme.css (var(--body), var(--text-primary), var(--back-color)).",
      ],
      "frame-external-framework" => [
        "severity" => "Critical",
        "platform" => "web",
        "summary" => "Referencia a framework CSS/JS o librería externa prohibida (Tailwind, Bootstrap, Lucide, FontAwesome, React, Vue, Alpine, jQuery).",
        "fix" => "Usar utilidades CSS JIT, _configTheme.css, svg() y Vanilla ES Modules de Eber Framework.",
      ],
      "frame-jit-slop" => [
        "severity" => "Noticeable",
        "platform" => "web",
        "summary" => "Uso de clases JIT de adorno excesivo (text-gradient-*, text-glow-*, text-shimmer*, hover-scale, hover-glow, pulse decorativo).",
        "fix" => "Sustituir por jerarquía tipográfica y variables semánticas del tema.",
      ],
      "frame-hardcoded-copy" => [
        "severity" => "Noticeable",
        "platform" => "web",
        "summary" => "Texto visible literal en etiqueta HTML de vista sin pasar por __('grupo.clave') / t() / __n().",
        "fix" => "Mover el texto a App/Lang/{locale}/ y renderizarlo con __('grupo.clave').",
      ],
      "frame-monolithic-view" => [
        "severity" => "Noticeable",
        "platform" => "web",
        "summary" => "Vista en App/Views/ con más de 150 líneas HTML y cero llamadas a _part()/_component()/_form()/_menu().",
        "fix" => "Dividir en Orquestador + subcarpetas de partes reutilizables con _part() y _each().",
      ],
      "frame-sql-in-view" => [
        "severity" => "Critical",
        "platform" => "web",
        "summary" => "Consulta SQL, Builder/Conexion, superglobal \$_POST/\$_GET o extract() dentro de una vista o segmento.",
        "fix" => "Mover la lógica al controlador/modelo y pasar datos validados vía ViewData.",
      ],
      "frame-inline-script" => [
        "severity" => "Noticeable",
        "platform" => "web",
        "summary" => "Bloque <script> inline con lógica de UI dentro de una vista o segmento.",
        "fix" => "Extraer a un ES Module vanilla en App/Public/Js/ y registrarlo en jsConfig.json.",
      ],
      "frame-emoji-instead-of-svg" => [
        "severity" => "Noticeable",
        "platform" => "web",
        "summary" => "Emoji usado como icono de UI en vista de Eber Framework en lugar de svg().",
        "fix" => "Usar <?= svg('nombre', 'x16 textc') ?> desde App/Rsc/Ico/ o App/Rsc/Ico/Custom/.",
      ],
      "frame-es-ai-copy" => [
        "severity" => "Noticeable",
        "platform" => "web",
        "summary" => "Copy genérico de IA en español ('Potencia tu', 'Desbloquea todo', 'Sin fricciones', '¡Ups! Algo salió mal', '!!').",
        "fix" => "Reescribir el texto en App/Lang/{locale}/ con voz concreta y sobria del producto.",
      ],
      "frame-dark-mode-gap" => [
        "severity" => "Minor",
        "platform" => "web",
        "summary" => "Variable CSS personalizada declarada en :root de theme.css sin contraparte en [data-theme=\"dark\"].",
        "fix" => "Declarar el valor equivalente dentro de [data-theme=\"dark\"] para evitar contrastes rotos.",
      ],
      "frame-fouc-inline-style-link" => [
        "severity" => "Noticeable",
        "platform" => "web",
        "summary" => "Etiqueta <link rel=\"stylesheet\"> o <style> escrita dentro de una vista/segmento (provoca FOUC fuera de LoadStyle.php).",
        "fix" => "Mover reglas a utilidades JIT o App/Public/Css/theme.css y compilar con frame min (usar \$this->inlineCss(true) si se requiere CSS crítico).",
      ],
      "frame-fouc-img-dimensions" => [
        "severity" => "Noticeable",
        "platform" => "web",
        "summary" => "Etiqueta <img> cruda en vista sin width/height ni aspect-ratio (provoca saltos de layout CLS / FOUC visual).",
        "fix" => "Usar ViewOptimizerModule::eagerImage() (hero) / lazyImage() o declarar atributos width y height explícitos.",
      ],
      "frame-fouc-unhidden-overlay" => [
        "severity" => "Noticeable",
        "platform" => "web",
        "summary" => "Panel flotante (modal, drawer, dropdown-menu, popover-panel o role=\"dialog\") sin .hidden, hidden ni .js-hide-on-load en HTML inicial.",
        "fix" => "Iniciar paneles cerrados con clase .hidden o atributo hidden desde PHP para evitar parpadeo antes de hidratar JS.",
      ],
      "frame-fouc-gsap-from" => [
        "severity" => "Noticeable",
        "platform" => "web",
        "summary" => "Uso de gsap.from() que provoca FOUC de 1-2 frames si el elemento nace visible antes de cargar GSAP.",
        "fix" => "Usar animations.js ([data-animate] / window.animate) o html.js-loading + gsap.fromTo(el, { autoAlpha: 0 }, { autoAlpha: 1, clearProps: 'transform,opacity,visibility' }).",
      ],
      "frame-aria-hidden-focusable" => [
        "severity" => "Critical",
        "platform" => "web",
        "summary" => "Elemento interactivo (<button>, <a href>, <input>, <select>, <textarea>) con aria-hidden=\"true\" sin tabindex=\"-1\" ni disabled (fallo Lighthouse aria-hidden-focus).",
        "fix" => "Añadir tabindex=\"-1\" o disabled al ocultar con aria-hidden=\"true\", o quitar aria-hidden si debe ser interactivo.",
      ],
      "frame-aria-icon-no-label" => [
        "severity" => "Critical",
        "platform" => "web",
        "summary" => "Botón o enlace solo-icono (svg() / <svg> / <i>) sin texto visible ni aria-label/aria-labelledby/title (fallo Lighthouse button-name / link-name).",
        "fix" => "Añadir aria-label=\"<?= e(__('...')) ?>\" o texto accesible <span class=\"sr-only\">...</span>.",
      ],
      "frame-aria-invalid-ref" => [
        "severity" => "Noticeable",
        "platform" => "web",
        "summary" => "Referencia ARIA inválida (aria-controls vacío o apuntando a \"body\", o role=\"scrollbar\" sin tabindex, o múltiples <nav> sin aria-label).",
        "fix" => "Apuntar aria-controls a un id existente, usar role=\"presentation\" para adornos visuales y nombrar cada <nav> repetido con aria-label.",
      ],
      "frame-js-forced-reflow" => [
        "severity" => "Noticeable",
        "platform" => "web",
        "summary" => "Lectura de layout (getBoundingClientRect/offsetHeight/scrollHeight/clientHeight/getComputedStyle) mezclada con escrituras .style/.classList en bucle o justo tras mutar DOM (provoca [Violation] Forced reflow).",
        "fix" => "Separar en fase de lectura agrupada seguida de fase de escritura, o diferir mediciones iniciales con requestAnimationFrame.",
      ],
      "frame-native-dialog" => [
        "severity" => "Critical",
        "platform" => "web",
        "summary" => "Uso de diálogo nativo de JS (alert(), confirm() o prompt()) para advertencias o confirmaciones.",
        "fix" => "Reemplazar por modal.js (.modal-btn), confirmDialog.js (await confirmDialog(...)) o toast.js (window.toast(...)).",
      ],
    ];
  }

  /**
   * Ejecuta el escaneo sobre una lista de archivos o directorios.
   *
   * @param array<int, string> $targets
   * @return array<string, mixed>
   */
  public function scan(array $targets): array
  {
    $files = [];
    foreach ($targets as $target) {
      $this->collectFiles($target, $files, true);
    }

    // Deduplicar conservando orden determinista
    $uniqueFiles = [];
    foreach ($files as $entry) {
      $uniqueFiles[$entry["abs"]] = $entry;
    }
    ksort($uniqueFiles);

    // Primera pasada rápida: detectar reset global de prefers-reduced-motion en CSS
    foreach ($uniqueFiles as $entry) {
      if ($entry["ext"] === "css") {
        $content = @file_get_contents($entry["abs"]);
        if ($content !== false && preg_match('/prefers-reduced-motion\s*:\s*reduce[\s\S]{0,400}\*\s*\{[\s\S]{0,250}animation-duration/i', $content)) {
          $this->hasGlobalReducedMotionReset = true;
          break;
        }
      }
    }

    foreach ($uniqueFiles as $entry) {
      $this->scanFile($entry["abs"], $entry["rel"], $entry["ext"]);
    }

    return [
      "tool" => "frame_ui_detect.php",
      "platform" => $this->platform,
      "strictFrame" => $this->strictFrame,
      "filesScanned" => $this->filesScanned,
      "findingsCount" => count($this->findings),
      "findings" => $this->findings,
      "skipped" => $this->skipped,
      "errors" => $this->errors,
    ];
  }

  /**
   * Recolecta archivos soportados respetando exclusiones y límites de tamaño.
   *
   * @param string                           $target
   * @param array<int, array<string, string>> $out
   * @param bool                             $isExplicit
   * @return void
   */
  private function collectFiles(string $target, array &$out, bool $isExplicit): void
  {
    if (!file_exists($target)) {
      $this->errors[] = "Ruta no encontrada: {$target}";
      return;
    }

    $real = realpath($target);
    if ($real === false) {
      $this->errors[] = "No se pudo resolver la ruta: {$target}";
      return;
    }

    if (is_link($target) && !$isExplicit) {
      $this->skipped[] = ["path" => self::normPath($target), "reason" => "symlink"];
      return;
    }

    $rel = $this->toRelative($real);

    if ($this->matchesIgnorePaths($rel)) {
      $this->skipped[] = ["path" => $rel, "reason" => "ignorePaths"];
      return;
    }

    if (is_file($real)) {
      $ext = strtolower((string)pathinfo($real, PATHINFO_EXTENSION));
      if (!in_array($ext, self::SUPPORTED_EXTENSIONS, true)) {
        return;
      }

      if (!$isExplicit && $this->isExcludedFile($rel)) {
        $this->skipped[] = ["path" => $rel, "reason" => "excluded-file"];
        return;
      }

      $size = @filesize($real);
      if ($size === false) {
        $this->errors[] = "No se pudo leer el tamaño de: {$rel}";
        return;
      }
      if ($size > self::MAX_FILE_BYTES) {
        $this->skipped[] = ["path" => $rel, "reason" => "size>1MB"];
        return;
      }

      $out[] = ["abs" => $real, "rel" => $rel, "ext" => $ext];
      return;
    }

    if (is_dir($real)) {
      $entries = @scandir($real);
      if ($entries === false) {
        $this->errors[] = "No se pudo listar el directorio: {$rel}";
        return;
      }

      foreach ($entries as $name) {
        if ($name === "." || $name === "..") {
          continue;
        }
        $childPath = $real . DIRECTORY_SEPARATOR . $name;
        if (is_link($childPath)) {
          $this->skipped[] = ["path" => $this->toRelative($childPath), "reason" => "symlink"];
          continue;
        }

        $childRel = $this->toRelative($childPath);
        if (is_dir($childPath)) {
          if ($this->isExcludedDir($name, $childRel)) {
            continue;
          }
          $this->collectFiles($childPath, $out, false);
        } else {
          $this->collectFiles($childPath, $out, false);
        }
      }
    }
  }

  private function isExcludedDir(string $dirName, string $relPath): bool
  {
    $lowerName = strtolower($dirName);
    if (str_starts_with($lowerName, ".")) {
      return true;
    }
    if (in_array($lowerName, self::EXCLUDED_DIRS, true)) {
      return true;
    }
    if (!$this->includeTests && in_array($lowerName, self::TEST_DIRS, true)) {
      return true;
    }
    $lowerRel = strtolower(trim($relPath, "/")) . "/";
    foreach (self::EXCLUDED_REL_PREFIXES as $prefix) {
      if (str_contains($lowerRel, $prefix)) {
        return true;
      }
    }
    return false;
  }

  private function isExcludedFile(string $relPath): bool
  {
    $lowerRel = strtolower(ltrim($relPath, "/"));
    foreach (self::EXCLUDED_REL_FILES as $excluded) {
      if ($lowerRel === $excluded || str_ends_with($lowerRel, "/" . $excluded)) {
        return true;
      }
    }
    if (str_ends_with($lowerRel, ".min.js") || str_ends_with($lowerRel, ".min.css") || str_ends_with($lowerRel, ".d.ts")) {
      return true;
    }
    if (!$this->includeTests && preg_match('/\.(test|spec|stories|preview|fixture|mock|cy)\.[^.]+$/i', $lowerRel)) {
      return true;
    }
    return false;
  }

  private function matchesIgnorePaths(string $relPath): bool
  {
    $lowerRel = strtolower($relPath);
    foreach ($this->ignorePaths as $pattern) {
      $pat = strtolower(trim($pattern, "/"));
      if ($pat === "") {
        continue;
      }
      if (str_contains($pat, "*") || str_contains($pat, "?")) {
        $regex = "/^" . str_replace(["\\*", "\\?"], [".*", "."], preg_quote($pat, "/")) . "$/i";
        if (preg_match($regex, $lowerRel) === 1) {
          return true;
        }
      } elseif ($lowerRel === $pat || str_starts_with($lowerRel, $pat . "/") || str_contains($lowerRel, "/" . $pat . "/") || str_ends_with($lowerRel, "/" . $pat)) {
        return true;
      }
    }
    return false;
  }

  private function scanFile(string $absPath, string $relPath, string $ext): void
  {
    $content = @file_get_contents($absPath);
    if ($content === false) {
      $this->errors[] = "No se pudo leer el archivo: {$relPath}";
      return;
    }

    $this->filesScanned++;
    $lines = preg_split('/\r\n|\r|\n/', $content);
    if ($lines === false) {
      $lines = [];
    }

    $isFrameView = $this->isFrameViewPath($relPath);
    $isFrameCss = $this->isFrameCssPath($relPath);
    $isFrameContext = $this->strictFrame || $isFrameView || $isFrameCss || $this->isFrameAppPath($relPath);
    $isMarkup = in_array($ext, ["php", "html", "htm", "jsx", "tsx", "vue", "svelte"], true);
    $isCss = $ext === "css";
    $isJs = in_array($ext, ["js", "mjs", "jsx", "tsx"], true);

    // Reglas a nivel de archivo
    if ($isMarkup) {
      $this->checkMarkupFileRules($relPath, $content, $lines, $isFrameView, $isFrameContext);
    }

    if ($isCss) {
      $this->checkCssFileRules($relPath, $content, $lines, $isFrameCss, $isFrameContext);
    }

    if ($isJs) {
      $this->checkJsFileRules($relPath, $content, $lines);
    }

    if ($isMarkup || $isCss || $isJs) {
      $this->checkRtlRules($relPath, $content, $lines);
    }

    // Reglas línea a línea
    foreach ($lines as $idx => $line) {
      $lineNo = $idx + 1;
      $prevLine = $idx > 0 ? $lines[$idx - 1] : "";

      if ($isMarkup) {
        $this->checkMarkupLine($relPath, $lineNo, $line, $prevLine, $isFrameView, $isFrameContext);
      }
      if ($isCss) {
        $this->checkCssLine($relPath, $lineNo, $line, $prevLine, $isFrameCss, $isFrameContext);
      }
      if ($isMarkup || $isJs || $ext === "php") {
        $this->checkCopyLine($relPath, $lineNo, $line, $prevLine, $isFrameContext);
      }
    }
  }

  /**
   * Comprueba reglas de archivo completo para vistas PHP/HTML.
   *
   * @param string             $relPath
   * @param string             $content
   * @param array<int, string> $lines
   * @param bool               $isFrameView
   * @param bool               $isFrameContext
   * @return void
   */
  private function checkMarkupFileRules(
    string $relPath,
    string $content,
    array $lines,
    bool $isFrameView,
    bool $isFrameContext
  ): void {
    // frame-missing-csrf: <form method="post"> sin csrf_field() ni _form()/uiForm()
    if ($isFrameContext && preg_match_all('/<form\b[^>]*method\s*=\s*["\']?post["\']?[^>]*>/i', $content, $matches, PREG_OFFSET_CAPTURE)) {
      $hasFormHelper = preg_match('/\b(csrf_field|_form|uiForm)\s*\(/i', $content) === 1;
      if (!$hasFormHelper) {
        foreach ($matches[0] as $match) {
          $lineNo = $this->offsetToLine($content, (int)$match[1]);
          $this->addFinding("frame-missing-csrf", $relPath, $lineNo, $lines, trim((string)$match[0]));
        }
      }
    }

    // frame-monolithic-view: App/Views/ > 150 líneas con HTML y cero _part()/_component()/_form()/_menu()
    if ($isFrameView && str_contains(strtolower($relPath), "app/views/")) {
      $lineCount = count($lines);
      $htmlTags = preg_match_all('/<(div|section|article|header|footer|main|aside|ul|table|form|h[1-6]|p)\b/i', $content);
      $hasModularCall = preg_match('/\b(_part|_each|_if|_component|_form|_menu|_template)\s*\(/i', $content) === 1;
      if ($lineCount > 150 && $htmlTags >= 10 && !$hasModularCall) {
        $this->addFinding("frame-monolithic-view", $relPath, 1, $lines, "Vista con {$lineCount} líneas y sin _part()/_component()");
      }
    }

    // frame-native-dialog dentro de bloques <script>...</script>
    if ($isFrameContext && preg_match_all('/<script\b(?![^>]*type\s*=\s*["\']application\/ld\+json["\'])[^>]*>([\s\S]*?)<\/script>/i', $content, $scriptMatches, PREG_OFFSET_CAPTURE)) {
      foreach ($scriptMatches[1] as $sm) {
        $scriptBody = (string)$sm[0];
        $baseOffset = (int)$sm[1];
        $baseLine = $this->offsetToLine($content, $baseOffset);
        $sLines = preg_split('/\r\n|\r|\n/', $scriptBody) ?: [];
        foreach ($sLines as $si => $sLine) {
          if (preg_match('/^\s*(\/\/|\*|\/\*)/', $sLine)) {
            continue;
          }
          if (preg_match('/(?<![.\w$])(?:window\.)?(alert|confirm|prompt)\s*\(/', $sLine) === 1) {
            $this->addFinding("frame-native-dialog", $relPath, $baseLine + $si, $lines, trim($sLine));
          }
        }
      }
    }

    // frame-aria-invalid-ref: múltiples <nav> sin aria-label/aria-labelledby en el mismo archivo
    if ($isFrameView && preg_match_all('/<nav\b([^>]*)>/i', $content, $navMatches, PREG_OFFSET_CAPTURE) && count($navMatches[0]) >= 2) {
      foreach ($navMatches[0] as $i => $navM) {
        $navAttrs = (string)$navMatches[1][$i][0];
        if (!preg_match('/\baria-label(ledby)?\s*=/i', $navAttrs)) {
          $lineNo = $this->offsetToLine($content, (int)$navM[1]);
          $this->addFinding("frame-aria-invalid-ref", $relPath, $lineNo, $lines, "Múltiples <nav> sin aria-label diferenciador");
        }
      }
    }

    // frame-fouc-inline-style-link: <link rel="stylesheet"> o <style> dentro del cuerpo de vistas/segmentos
    if ($isFrameView) {
      if (preg_match_all('/<link\b[^>]*\brel\s*=\s*["\']stylesheet["\'][^>]*>/i', $content, $linkMatches, PREG_OFFSET_CAPTURE)) {
        foreach ($linkMatches[0] as $lm) {
          $lineNo = $this->offsetToLine($content, (int)$lm[1]);
          $this->addFinding("frame-fouc-inline-style-link", $relPath, $lineNo, $lines, trim((string)$lm[0]));
        }
      }
      if (preg_match_all('/<style\b[^>]*>[\s\S]*?<\/style>/i', $content, $styleMatches, PREG_OFFSET_CAPTURE)) {
        foreach ($styleMatches[0] as $sm) {
          $lineNo = $this->offsetToLine($content, (int)$sm[1]);
          $this->addFinding("frame-fouc-inline-style-link", $relPath, $lineNo, $lines, "<style> inline dentro de vista");
        }
      }
    }

    // frame-inline-script: bloques <script> con lógica de UI en vistas/segmentos
    if ($isFrameView && preg_match_all('/<script\b([^>]*)>([\s\S]*?)<\/script>/i', $content, $scriptMatches, PREG_OFFSET_CAPTURE)) {
      foreach ($scriptMatches[0] as $i => $fullMatch) {
        $attrs = (string)$scriptMatches[1][$i][0];
        $body = trim((string)$scriptMatches[2][$i][0]);
        if ($body === "") {
          continue;
        }
        if (preg_match('/type\s*=\s*["\']application\/(ld\+json|json)["\']/i', $attrs)) {
          continue;
        }
        $lineNo = $this->offsetToLine($content, (int)$fullMatch[1]);
        $this->addFinding("frame-inline-script", $relPath, $lineNo, $lines, "<script> inline con lógica en vista");
      }
    }

    // nested-cards: elemento con clase card dentro de otro elemento con clase card
    if (preg_match_all('/<([a-z0-9]+)\b[^>]*class\s*=\s*["\'][^"\']*\bcard\b[^"\']*["\'][^>]*>/i', $content, $cardMatches, PREG_OFFSET_CAPTURE)) {
      if (count($cardMatches[0]) >= 2) {
        $depth = 0;
        foreach ($lines as $idx => $line) {
          if (preg_match('/<[a-z0-9]+\b[^>]*class\s*=\s*["\'][^"\']*\bcard\b[^"\']*["\'][^>]*>/i', $line)) {
            if ($depth >= 1) {
              $this->addFinding("nested-cards", $relPath, $idx + 1, $lines, trim($line));
              break;
            }
            $depth++;
          }
          if ($depth > 0 && preg_match('/<\/(div|article|section)>/i', $line) && !preg_match('/<(div|article|section)\b/i', $line)) {
            $depth = max(0, $depth - 1);
          }
        }
      }
    }

    // glass-everywhere: >= 3 backdrop-blur en marcado
    if (preg_match_all('/backdrop-blur|backdrop-filter\s*:\s*blur/i', $content, $glassM, PREG_OFFSET_CAPTURE) && count($glassM[0]) >= 3) {
      $lineNo = $this->offsetToLine($content, (int)$glassM[0][0][1]);
      $this->addFinding("glass-everywhere", $relPath, $lineNo, $lines, "Uso repetido de backdrop-blur/backdrop-filter (" . count($glassM[0]) . " veces)");
    }

    // placeholder-label: inputs con placeholder sin <label> asociado ni aria-label
    if (preg_match_all('/<input\b([^>]*)>/i', $content, $inputMatches, PREG_OFFSET_CAPTURE)) {
      $hasLabelTag = stripos($content, "<label") !== false;
      foreach ($inputMatches[0] as $i => $match) {
        $attrs = (string)$inputMatches[1][$i][0];
        if (preg_match('/type\s*=\s*["\']?(hidden|submit|button|reset|checkbox|radio)["\']?/i', $attrs)) {
          continue;
        }
        if (preg_match('/\bplaceholder\s*=/i', $attrs) && !preg_match('/\baria-label(ledby)?\s*=/i', $attrs)) {
          $id = "";
          if (preg_match('/\bid\s*=\s*["\']([^"\']+)["\']/i', $attrs, $idm)) {
            $id = $idm[1];
          }
          $hasForLabel = $id !== "" && preg_match('/<label\b[^>]*\bfor\s*=\s*["\']' . preg_quote($id, "/") . '["\']/i', $content) === 1;
          if (!$hasForLabel && !$hasLabelTag) {
            $lineNo = $this->offsetToLine($content, (int)$match[1]);
            $this->addFinding("placeholder-label", $relPath, $lineNo, $lines, trim((string)$match[0]));
          }
        }
      }
    }
  }

  /**
   * Comprueba reglas a nivel de archivo CSS.
   *
   * @param string             $relPath
   * @param string             $content
   * @param array<int, string> $lines
   * @param bool               $isFrameCss
   * @param bool               $isFrameContext
   * @return void
   */
  private function checkCssFileRules(
    string $relPath,
    string $content,
    array $lines,
    bool $isFrameCss,
    bool $isFrameContext
  ): void {
    // hover-no-focus
    if (preg_match('/:hover\b/', $content, $hm, PREG_OFFSET_CAPTURE) && !preg_match('/:focus(-visible|-within)?\b/', $content)) {
      $lineNo = $this->offsetToLine($content, (int)$hm[0][1]);
      $ruleId = $this->platform === "mobile" ? "hover-only" : "hover-no-focus";
      $this->addFinding($ruleId, $relPath, $lineNo, $lines, "Hoja CSS con :hover sin :focus/:focus-visible");
    }

    // reduced-motion
    if (
      !$this->hasGlobalReducedMotionReset
      && preg_match('/(@keyframes\b|\banimation\s*:)/i', $content, $am, PREG_OFFSET_CAPTURE)
      && !preg_match('/prefers-reduced-motion\s*:\s*reduce/i', $content)
    ) {
      $lineNo = $this->offsetToLine($content, (int)$am[0][1]);
      $this->addFinding("reduced-motion", $relPath, $lineNo, $lines, "Animación CSS sin bloque prefers-reduced-motion");
    }

    // glass-everywhere
    if (preg_match_all('/backdrop-filter\s*:\s*blur/i', $content, $gm, PREG_OFFSET_CAPTURE) && count($gm[0]) >= 3) {
      $lineNo = $this->offsetToLine($content, (int)$gm[0][0][1]);
      $this->addFinding("glass-everywhere", $relPath, $lineNo, $lines, "backdrop-filter: blur repetido " . count($gm[0]) . " veces");
    }

    // frame-dark-mode-gap: variables custom nuevas en :root de theme.css sin contraparte en [data-theme="dark"]
    if ($isFrameContext && $isFrameCss && !str_ends_with(strtolower($relPath), "_configtheme.css")) {
      if (preg_match('/:root\s*\{([\s\S]*?)\}/', $content, $rootBlock, PREG_OFFSET_CAPTURE)) {
        $darkVars = [];
        if (preg_match_all('/\[data-theme\s*=\s*["\']dark["\']\]\s*\{([\s\S]*?)\}/', $content, $darkBlocks)) {
          foreach ($darkBlocks[1] as $dBody) {
            if (preg_match_all('/(--[a-zA-Z0-9_-]+)\s*:/', $dBody, $dVars)) {
              foreach ($dVars[1] as $dv) {
                $darkVars[$dv] = true;
              }
            }
          }
        }
        if (preg_match_all('/(--[a-zA-Z0-9_-]+)\s*:\s*([^;]+);/', (string)$rootBlock[1][0], $rVars, PREG_OFFSET_CAPTURE)) {
          foreach ($rVars[1] as $i => $varMatch) {
            $varName = (string)$varMatch[0];
            $varVal = trim((string)$rVars[2][$i][0]);
            // Solo exigir contraparte dark en variables de color/superficie/borde/sombra
            $looksColor = preg_match('/(color|bg|surface|border|text|accent|shadow|tint|fill|stroke)/i', $varName) === 1
              || preg_match('/^(#[0-9a-f]{3,8}|rgba?\(|hsla?\(|oklch\()/i', $varVal) === 1;
            if ($looksColor && !isset($darkVars[$varName])) {
              $absOff = (int)$rootBlock[1][1] + (int)$varMatch[1];
              $lineNo = $this->offsetToLine($content, $absOff);
              $this->addFinding("frame-dark-mode-gap", $relPath, $lineNo, $lines, "{$varName} en :root sin contraparte en [data-theme=\"dark\"]");
            }
          }
        }
      }
    }

    // hover-scale en bloques :hover CSS
    if (preg_match_all('/:hover[^{]*\{([^}]*)\}/i', $content, $hoverBlocks, PREG_OFFSET_CAPTURE)) {
      foreach ($hoverBlocks[1] as $hb) {
        if (preg_match('/transform\s*:\s*[^;]*scale\(/i', (string)$hb[0])) {
          $lineNo = $this->offsetToLine($content, (int)$hb[1]);
          $this->addFinding("hover-scale", $relPath, $lineNo, $lines, "transform: scale() dentro de :hover");
        }
      }
    }
  }

  /**
   * Comprueba reglas específicas de archivos JS.
   *
   * @param string             $relPath
   * @param string             $content
   * @param array<int, string> $lines
   * @return void
   */
  private function checkJsFileRules(string $relPath, string $content, array $lines): void
  {
    if (preg_match('/gesture(start|change)[\s\S]{0,120}preventDefault\s*\(/i', $content, $zm, PREG_OFFSET_CAPTURE)) {
      $lineNo = $this->offsetToLine($content, (int)$zm[0][1]);
      $this->addFinding("zoom-disabled", $relPath, $lineNo, $lines, "preventDefault() sobre gesturestart/gesturechange");
    }

    if (preg_match('/\b(countUp|animateCounter|countFromZero)\b/i', $content, $cm, PREG_OFFSET_CAPTURE)) {
      $lineNo = $this->offsetToLine($content, (int)$cm[0][1]);
      $this->addFinding("count-up", $relPath, $lineNo, $lines, trim((string)$cm[0][0]));
    }

    // frame-fouc-gsap-from: gsap.from(...) provoca parpadeo inicial si el elemento nace visible
    if (preg_match_all('/\bgsap\.from\s*\(/i', $content, $gm, PREG_OFFSET_CAPTURE)) {
      foreach ($gm[0] as $match) {
        $lineNo = $this->offsetToLine($content, (int)$match[1]);
        $this->addFinding("frame-fouc-gsap-from", $relPath, $lineNo, $lines, trim((string)($lines[$lineNo - 1] ?? $match[0])));
      }
    }

    // frame-js-forced-reflow: bucle forEach/for que mezcla escritura .style/.classList con lectura síncrona de layout
    if (preg_match_all('/(\.forEach\s*\([^)]*\)\s*=>\s*\{|for\s*\([^)]*\)\s*\{)([\s\S]{1,700}?)\}/', $content, $loopMatches, PREG_OFFSET_CAPTURE)) {
      foreach ($loopMatches[2] as $lm) {
        $body = (string)$lm[0];
        $hasWrite = preg_match('/\.(style\.[a-zA-Z]+|classList\.(add|remove|toggle))\s*[=(]/', $body) === 1;
        $hasRead = preg_match('/\b(getBoundingClientRect|getComputedStyle)\s*\(|\.(offsetHeight|offsetWidth|clientHeight|clientWidth|scrollHeight|scrollWidth)\b/', $body) === 1;
        if ($hasWrite && $hasRead) {
          $lineNo = $this->offsetToLine($content, (int)$lm[1]);
          $this->addFinding("frame-js-forced-reflow", $relPath, $lineNo, $lines, "Lectura de layout y escritura DOM/style mezcladas en el mismo bucle");
        }
      }
    }

    // frame-native-dialog: prohibido alert(), confirm() y prompt() nativos de JS
    foreach ($lines as $idx => $jsLine) {
      if (preg_match('/^\s*(\/\/|\*|\/\*)/', $jsLine)) {
        continue;
      }
      if (
        preg_match('/(?<![.\w$])(?:window\.)?(alert|confirm|prompt)\s*\(/', $jsLine) === 1
        && preg_match('/\bfunction\s+(alert|confirm|prompt)\s*\(/', $jsLine) !== 1
      ) {
        $this->addFinding("frame-native-dialog", $relPath, $idx + 1, $lines, trim($jsLine));
      }
    }
  }

  /**
   * Comprueba reglas RTL solo cuando el archivo declara dir="rtl" o contiene texto árabe/hebreo.
   *
   * @param string             $relPath
   * @param string             $content
   * @param array<int, string> $lines
   * @return void
   */
  private function checkRtlRules(string $relPath, string $content, array $lines): void
  {
    $isRtlFile = preg_match('/dir\s*=\s*["\']rtl["\']|:dir\(rtl\)|[\x{0600}-\x{06FF}\x{0590}-\x{05FF}]/u', $content) === 1;
    if (!$isRtlFile) {
      return;
    }

    foreach ($lines as $idx => $line) {
      if (preg_match('/\b(margin-left|margin-right|padding-left|padding-right|border-left|border-right|text-align\s*:\s*(left|right))\b/i', $line)) {
        $this->addFinding("rtl-physical", $relPath, $idx + 1, $lines, trim($line));
      }
    }
  }

  /**
   * Comprueba reglas línea a línea sobre vistas PHP/HTML.
   *
   * @param string $relPath
   * @param int    $lineNo
   * @param string $line
   * @param string $prevLine
   * @param bool   $isFrameView
   * @param bool   $isFrameContext
   * @return void
   */
  private function checkMarkupLine(
    string $relPath,
    int $lineNo,
    string $line,
    string $prevLine,
    bool $isFrameView,
    bool $isFrameContext
  ): void {
    $linesCtx = [$lineNo - 1 => $line, $lineNo - 2 => $prevLine];

    // clickable-div
    if (
      preg_match('/<(div|span|article|section|li)\b[^>]*\b(onclick|@click|v-on:click)\s*=/i', $line)
      && !preg_match('/\brole\s*=\s*["\']button["\']/i', $line)
    ) {
      $this->addFinding("clickable-div", $relPath, $lineNo, $linesCtx, trim($line));
    }

    // zoom-disabled
    if (preg_match('/user-scalable\s*=\s*(no|0)|maximum-scale\s*=\s*1(\.0)?\b/i', $line)) {
      $this->addFinding("zoom-disabled", $relPath, $lineNo, $linesCtx, trim($line));
    }

    // img-no-alt
    if (preg_match('/<img\b([^>]*)>/i', $line, $im) && !preg_match('/\balt\s*=/i', $im[1])) {
      $this->addFinding("img-no-alt", $relPath, $lineNo, $linesCtx, trim($line));
    }

    // slop-gradient
    if (preg_match('/(linear-gradient|radial-gradient)\([^)]*(#6366f1|#7c3aed|#8b5cf6|#a855f7|#4f46e5|#ec4899|purple|violet|fuchsia)/i', $line)
      || preg_match('/from-(purple|indigo|violet)-\d+.*to-(pink|purple|indigo|fuchsia)-\d+/i', $line)
    ) {
      $this->addFinding("slop-gradient", $relPath, $lineNo, $linesCtx, trim($line));
    }

    // sparkle-icon
    if (str_contains($line, "✨") || preg_match('/svg\(\s*["\']sparkle/i', $line) || preg_match('/<Sparkles\b/i', $line)) {
      $this->addFinding("sparkle-icon", $relPath, $lineNo, $linesCtx, trim($line));
    }

    // emoji-icon y frame-emoji-instead-of-svg
    $emojiRegex = '/[\x{1F300}-\x{1F6FF}\x{1F900}-\x{1F9FF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}]/u';
    if (preg_match('/<(button|a|h[1-4]|li|span|nav)\b/i', $line) && preg_match($emojiRegex, $line) && !str_contains($line, "✨")) {
      if ($isFrameView) {
        $this->addFinding("frame-emoji-instead-of-svg", $relPath, $lineNo, $linesCtx, trim($line));
      } else {
        $this->addFinding("emoji-icon", $relPath, $lineNo, $linesCtx, trim($line));
      }
    }

    // static-badge
    if (preg_match('/class\s*=\s*["\'][^"\']*\b(badge|pill)\b[^"\']*["\'][^>]*>\s*(New|Beta|Hot|Nuevo|Popular)\s*</i', $line)) {
      $this->addFinding("static-badge", $relPath, $lineNo, $linesCtx, trim($line));
    }

    // icon-tile
    if (preg_match('/class\s*=\s*["\'][^"\']*\b(icon-tile|icon-box)\b[^"\']*["\']/i', $line)) {
      $this->addFinding("icon-tile", $relPath, $lineNo, $linesCtx, trim($line));
    }

    // decorative-numbering
    if (preg_match('/<(span|div|h[2-6]|p)\b[^>]*>\s*0[1-9]\s*<\/(span|div|h[2-6]|p)>/i', $line)) {
      $this->addFinding("decorative-numbering", $relPath, $lineNo, $linesCtx, trim($line));
    }

    // accent-word
    if (preg_match('/<h[12]\b[^>]*>.*<span\b[^>]*class\s*=\s*["\'][^"\']*(accent|color\d|text-primary|gradient)[^"\']*["\'][^>]*>[^<]+<\/span>.*<\/h[12]>/i', $line)) {
      $this->addFinding("accent-word", $relPath, $lineNo, $linesCtx, trim($line));
    }

    // count-up
    if (preg_match('/data-count(-up|-to)?\s*=/i', $line)) {
      $this->addFinding("count-up", $relPath, $lineNo, $linesCtx, trim($line));
    }

    // transition-all / hover-scale / decorative-pulse en atributos class
    if (preg_match('/class\s*=\s*["\'][^"\']*\btransition-all\b/i', $line)) {
      $this->addFinding("transition-all", $relPath, $lineNo, $linesCtx, trim($line));
    }
    if (preg_match('/class\s*=\s*["\'][^"\']*\b(hover:scale-\d+|hover-scale)\b/i', $line)) {
      $this->addFinding($isFrameContext ? "frame-jit-slop" : "hover-scale", $relPath, $lineNo, $linesCtx, trim($line));
    }
    if (preg_match('/class\s*=\s*["\'][^"\']*\b(animate-pulse|animate-bounce)\b/i', $line) && !preg_match('/(skeleton|loading|live|online)/i', $line)) {
      $this->addFinding("decorative-pulse", $relPath, $lineNo, $linesCtx, trim($line));
    }

    // --- Reglas exclusivas Eber Framework en marcado ---
    if ($isFrameContext) {
      // frame-external-framework
      if (preg_match('/(cdn\.tailwindcss\.com|tailwindcss|bootstrap(\.min)?\.(css|js)|unpkg\.com\/(lucide|react|vue|alpinejs)|font-awesome|fontawesome|fa-solid|jquery(\.min)?\.js)/i', $line)) {
        $this->addFinding("frame-external-framework", $relPath, $lineNo, $linesCtx, trim($line));
      }

      // frame-jit-slop
      if (preg_match('/class\s*=\s*["\'][^"\']*\b(text-gradient-[a-z0-9_-]+|text-glow-[a-z0-9_-]+|text-shimmer[a-z0-9_-]*|hover-glow)\b/i', $line)) {
        $this->addFinding("frame-jit-slop", $relPath, $lineNo, $linesCtx, trim($line));
      }
      if (preg_match('/class\s*=\s*["\'][^"\']*\bpulse\b[^"\']*["\']/i', $line) && !preg_match('/(live|online|status|skeleton|loading)/i', $line)) {
        $this->addFinding("frame-jit-slop", $relPath, $lineNo, $linesCtx, trim($line));
      }

      // frame-hardcoded-hex en style=""
      if (preg_match('/style\s*=\s*["\'][^"\']*(#[0-9a-f]{3,8}|rgba?\s*\()/i', $line) && !str_contains($line, "safeCssColor(")) {
        $this->addFinding("frame-hardcoded-hex", $relPath, $lineNo, $linesCtx, trim($line));
      }

      // frame-native-dialog en atributos on*= o javascript:
      if (
        preg_match('/(\bon[a-z]+\s*=|javascript:)/i', $line) === 1
        && preg_match('/(?<![.\w$])(?:window\.)?(alert|confirm|prompt)\s*\(/', $line) === 1
      ) {
        $this->addFinding("frame-native-dialog", $relPath, $lineNo, $linesCtx, trim($line));
      }
    }

    if ($isFrameView) {
      // frame-raw-echo: short-echo o echo $var sin helper de escape
      if (preg_match('/<\?=\s*([^?]+?)\s*\?' . '>/', $line, $em)) {
        $expr = trim($em[1]);
        if ($this->isUnsafeEchoExpression($expr)) {
          $this->addFinding("frame-raw-echo", $relPath, $lineNo, $linesCtx, trim($em[0]));
        }
      } elseif (preg_match('/\becho\s+([^;]+);/', $line, $em2)) {
        $expr = trim($em2[1]);
        if ($this->isUnsafeEchoExpression($expr)) {
          $this->addFinding("frame-raw-echo", $relPath, $lineNo, $linesCtx, trim($em2[0]));
        }
      }

      // frame-sql-in-view
      if (preg_match('/\b(Builder|Conexion)\b|\$_(POST|GET|REQUEST)\b|\bextract\s*\(|\bSELECT\s+.+\s+FROM\b/i', $line)) {
        $this->addFinding("frame-sql-in-view", $relPath, $lineNo, $linesCtx, trim($line));
      }

      // Normalizar bloques PHP inline para que el ">" de cierre PHP no corte atributos HTML
      $lineNoPhp = preg_replace('/<\?(?:php|=)?[\s\S]*?\?' . '>/', "__PHP__", $line) ?? $line;

      // frame-fouc-img-dimensions: <img> crudo sin width+height ni aspect-ratio
      if (preg_match('/<img\b([^>]*)>/i', $lineNoPhp, $imgM)) {
        $imgAttrs = (string)$imgM[1];
        $hasWidth = preg_match('/\bwidth\s*=/i', $imgAttrs) === 1;
        $hasHeight = preg_match('/\bheight\s*=/i', $imgAttrs) === 1;
        $hasAspect = preg_match('/\baspect[-_]ratio|\baspect-[a-z0-9]/i', $imgAttrs) === 1;
        if (!($hasWidth && $hasHeight) && !$hasAspect) {
          $this->addFinding("frame-fouc-img-dimensions", $relPath, $lineNo, $linesCtx, trim($line));
        }
      }

      // frame-fouc-unhidden-overlay: panel flotante abierto en HTML inicial sin .hidden, hidden ni js-hide-on-load
      if (preg_match('/<(div|section|aside|nav)\b([^>]*)>/i', $lineNoPhp, $ovM)) {
        $ovAttrs = (string)$ovM[2];
        $isOverlay = preg_match('/\brole\s*=\s*["\']dialog["\']/i', $ovAttrs) === 1
          || preg_match('/\bclass\s*=\s*["\'][^"\']*\b(modal|drawer|dropdown-menu|popover-panel)\b[^"\']*["\']/i', $ovAttrs) === 1;
        if ($isOverlay) {
          $isHiddenInitial = preg_match('/\bclass\s*=\s*["\'][^"\']*\b(hidden|js-hide-on-load)\b[^"\']*["\']/i', $ovAttrs) === 1
            || preg_match('/(?<![a-z0-9-])hidden(?=\s|=|>|$)/i', $ovAttrs) === 1
            || preg_match('/\bdata-[a-z0-9-]+-ready\b/i', $ovAttrs) === 1;
          if (!$isHiddenInitial) {
            $this->addFinding("frame-fouc-unhidden-overlay", $relPath, $lineNo, $linesCtx, trim($line));
          }
        }
      }

      // frame-aria-hidden-focusable: elemento interactivo con aria-hidden="true" sin tabindex="-1" ni disabled
      if (preg_match('/<(button|a|input|select|textarea)\b([^>]*)>/i', $lineNoPhp, $ahM)) {
        $tagLow = strtolower($ahM[1]);
        $ahAttrs = (string)$ahM[2];
        $isLinkOrControl = $tagLow !== "a" || preg_match('/\bhref\s*=/i', $ahAttrs) === 1;
        if (
          $isLinkOrControl
          && preg_match('/\baria-hidden\s*=\s*["\']true["\']/i', $ahAttrs) === 1
          && preg_match('/\btabindex\s*=\s*["\']?-1["\']?|\bdisabled\b/i', $ahAttrs) !== 1
        ) {
          $this->addFinding("frame-aria-hidden-focusable", $relPath, $lineNo, $linesCtx, trim($line));
        }
      }

      // frame-aria-icon-no-label: <button> o <a href> de una sola línea que solo contiene svg()/<svg>/<i> sin texto ni aria-label
      if (preg_match('/<(button|a)\b([^>]*)>([\s\S]*?)<\/\1>/i', $lineNoPhp, $ibM)) {
        $ibTag = strtolower($ibM[1]);
        $ibAttrs = (string)$ibM[2];
        $ibInner = trim((string)$ibM[3]);
        $isInteractiveLink = $ibTag !== "a" || preg_match('/\bhref\s*=/i', $ibAttrs) === 1;
        $hasIcon = preg_match('/<svg\b|<i\b/i', $ibInner) === 1 || preg_match('/\bsvg\s*\(/i', $line) === 1;
        $hasAccessibleName = preg_match('/\baria-label(ledby)?\s*=|\btitle\s*=/i', $ibAttrs) === 1;
        $visibleText = trim((string)preg_replace('/<svg\b[\s\S]*?<\/svg>|<i\b[\s\S]*?<\/i>|<[^>]+>|__PHP__/i', "", $ibInner));
        $hasPhpText = preg_match('/\b(__|t|__n|e|ee)\s*\(/i', $line) === 1;
        if ($isInteractiveLink && $hasIcon && !$hasAccessibleName && $visibleText === "" && !$hasPhpText) {
          $this->addFinding("frame-aria-icon-no-label", $relPath, $lineNo, $linesCtx, trim($line));
        }
      }

      // frame-aria-invalid-ref: aria-controls vacío o apuntando a "body", o role="scrollbar" sin tabindex
      if (
        preg_match('/\baria-controls\s*=\s*["\'](\s*|body)["\']/i', $lineNoPhp) === 1
        || (preg_match('/\brole\s*=\s*["\']scrollbar["\']/i', $lineNoPhp) === 1 && preg_match('/\btabindex\s*=/i', $lineNoPhp) !== 1)
      ) {
        $this->addFinding("frame-aria-invalid-ref", $relPath, $lineNo, $linesCtx, trim($line));
      }

      // frame-hardcoded-copy: texto literal visible en etiquetas HTML sin __()/t()/__n()
      if (
        preg_match('/<(h[1-6]|p|button|label|a)\b[^>]*>([^<]+)<\/\1>/i', $line, $cm)
        && !str_contains($line, "<?")
      ) {
        $inner = trim(html_entity_decode($cm[2], ENT_QUOTES | ENT_HTML5, "UTF-8"));
        if (preg_match('/[a-zA-ZáéíóúÁÉÍÓÚñÑ]{3,}/u', $inner)) {
          $this->addFinding("frame-hardcoded-copy", $relPath, $lineNo, $linesCtx, trim($cm[0]));
        }
      }
    }
  }

  /**
   * Evalúa si una expresión impresa con short-echo o echo carece de escapado seguro.
   */
  private function isUnsafeEchoExpression(string $expr): bool
  {
    if (!str_contains($expr, "$")) {
      return false;
    }
    $safePrefixes = [
      "e(",
      "ee(",
      "eUrl(",
      "safeCssColor(",
      "svg(",
      "uiInput(",
      "uiForm(",
      "_chart(",
      "__(",
      "t(",
      "__n(",
      "nd(",
      "ndp(",
      "csrf_field(",
      "classes(",
      "attrs(",
      "styles(",
      "route(",
      "htmlspecialchars(",
      "(int)",
      "(float)",
      "intval(",
      "count(",
      "ViewOptimizerModule::",
      "SecurityModule::sanitizeRichHtml(",
    ];
    foreach ($safePrefixes as $prefix) {
      if (str_starts_with($expr, $prefix) || str_starts_with($expr, "\\" . $prefix)) {
        return false;
      }
    }
    return true;
  }

  /**
   * Comprueba reglas línea a línea sobre archivos CSS.
   */
  private function checkCssLine(
    string $relPath,
    int $lineNo,
    string $line,
    string $prevLine,
    bool $isFrameCss,
    bool $isFrameContext
  ): void {
    $linesCtx = [$lineNo - 1 => $line, $lineNo - 2 => $prevLine];

    if (preg_match('/outline\s*:\s*(none|0)\b/i', $line) && !preg_match('/box-shadow|border-color|outline-offset/i', $line)) {
      $this->addFinding("focus-removed", $relPath, $lineNo, $linesCtx, trim($line));
    }

    if (preg_match('/(-webkit-)?background-clip\s*:\s*text\b/i', $line)) {
      $this->addFinding("gradient-text", $relPath, $lineNo, $linesCtx, trim($line));
    }

    if (preg_match('/(linear-gradient|radial-gradient)\([^)]*(#6366f1|#7c3aed|#8b5cf6|#a855f7|#4f46e5|#ec4899|purple|violet|fuchsia)/i', $line)) {
      $this->addFinding("slop-gradient", $relPath, $lineNo, $linesCtx, trim($line));
    }

    if (preg_match('/box-shadow\s*:\s*[^;]*(1[5-9]|[2-9]\d)px[^;]*(rgba?\(\s*(99|124|139|168|79|236|59|6|14)\s*,|#(6366f1|7c3aed|8b5cf6|a855f7|ec4899|38bdf8))/i', $line)) {
      $this->addFinding("glow-shadow", $relPath, $lineNo, $linesCtx, trim($line));
    }

    if (preg_match('/filter\s*:\s*blur\((4\d|[5-9]\d|\d{3,})px\)/i', $line)) {
      $this->addFinding("decorative-blob", $relPath, $lineNo, $linesCtx, trim($line));
    }

    if (preg_match('/opacity\s*:\s*0\s*;/i', $line) && preg_match('/(reveal|fade|animate|hidden)/i', $prevLine . " " . $line) && !preg_match('/\.js\b|\.js-loading\b|\[data-js|data-[a-z0-9-]+-ready/i', $prevLine)) {
      $this->addFinding("hidden-at-rest", $relPath, $lineNo, $linesCtx, trim($line));
    }

    if (
      preg_match('/border-(left|inline-start)\s*:\s*([3-9]|[1-9]\d)px\s+solid/i', $line)
      && !preg_match('/(blockquote|alert|callout|toast|notice|menu|timeline|active|current)/i', $prevLine . " " . $line)
    ) {
      $this->addFinding("edge-stripe", $relPath, $lineNo, $linesCtx, trim($line));
    }

    if (preg_match('/text-transform\s*:\s*uppercase/i', $line) && preg_match('/letter-spacing/i', $line . " " . $prevLine)) {
      $this->addFinding("tracked-caps-label", $relPath, $lineNo, $linesCtx, trim($line));
    }

    if (preg_match('/font-weight\s*:\s*900\b/i', $line)) {
      $this->addFinding("heavy-weight", $relPath, $lineNo, $linesCtx, trim($line));
    }

    if (preg_match('/\b(margin|padding|gap)(-(top|right|bottom|left|inline|block))?\s*:\s*[^;]*\b(3|5|7|9|11|13|15|17|19|21|23|25|27|29|31)px\b/i', $line)) {
      $this->addFinding("off-grid-spacing", $relPath, $lineNo, $linesCtx, trim($line));
    }

    if (preg_match('/transition(-property)?\s*:\s*all\b/i', $line)) {
      $this->addFinding("transition-all", $relPath, $lineNo, $linesCtx, trim($line));
    }

    if (preg_match('/animation\s*:[^;]*(pulse|bounce)[^;]*infinite/i', $line) && !preg_match('/(skeleton|loading|live)/i', $prevLine . " " . $line)) {
      $this->addFinding("decorative-pulse", $relPath, $lineNo, $linesCtx, trim($line));
    }

    if (preg_match('/transition\s*:\s*[^;]*\b(width|height|top|left|right|bottom|margin|padding)\b/i', $line)) {
      $this->addFinding("animate-layout", $relPath, $lineNo, $linesCtx, trim($line));
    }

    if ($isFrameContext && $isFrameCss && !str_ends_with(strtolower($relPath), "_configtheme.css")) {
      $trimmed = trim($line);
      // Ignorar declaraciones de custom properties (--token: #hex;) y comentarios
      if (!str_starts_with($trimmed, "--") && !str_starts_with($trimmed, "/*") && !str_starts_with($trimmed, "*")) {
        if (preg_match('/:\s*[^;]*(#[0-9a-f]{3,8}\b|rgba?\s*\()/i', $trimmed)) {
          $this->addFinding("frame-hardcoded-hex", $relPath, $lineNo, $linesCtx, $trimmed);
        }
      }
    }
  }

  /**
   * Comprueba reglas de copy y veracidad (inglés y español) línea a línea.
   */
  private function checkCopyLine(
    string $relPath,
    int $lineNo,
    string $line,
    string $prevLine,
    bool $isFrameContext
  ): void {
    $trimmed = trim($line);
    if ($trimmed === "" || str_starts_with($trimmed, "//") || str_starts_with($trimmed, "*") || str_starts_with($trimmed, "/*") || str_starts_with($trimmed, "#")) {
      return;
    }

    $linesCtx = [$lineNo - 1 => $line, $lineNo - 2 => $prevLine];

    if (preg_match('/\b(unlock your potential|supercharge|effortless|seamless(ly)?|all[- ]in[- ]one|game[- ]changer|next[- ]generation|elevate your)\b/i', $line)) {
      $this->addFinding("buzzword-copy", $relPath, $lineNo, $linesCtx, $trimmed);
    }

    if ($isFrameContext && preg_match('/(potencia tu|desbloquea (todo|el poder)|sin fricciones|experiencia fluida|revoluciona|lleva tu .{1,30} al siguiente nivel|todo en un solo lugar|¡ups!\s*algo salió mal|¡bienvenido de vuelta!|!!)/iu', $line)) {
      $this->addFinding("frame-es-ai-copy", $relPath, $lineNo, $linesCtx, $trimmed);
    }

    if (preg_match('/(welcome back!?|bienvenido de (vuelta|nuevo))/iu', $line)) {
      $this->addFinding("welcome-back", $relPath, $lineNo, $linesCtx, $trimmed);
    }

    if (preg_match('/(oops!|something went wrong|¡ups!|algo salió mal)/iu', $line)) {
      $this->addFinding("oops-error", $relPath, $lineNo, $linesCtx, $trimmed);
    }

    if (preg_match('/<button\b[^>]*>\s*(Submit|Click here|Enviar|Aceptar|Haz clic aquí)\s*<\/button>/iu', $line)) {
      $this->addFinding("vague-button", $relPath, $lineNo, $linesCtx, $trimmed);
    }

    if (preg_match('/(click the button below|use the form above|this chart shows|haz clic en el botón de abajo|usa el formulario de arriba|este gráfico muestra)/iu', $line)) {
      $this->addFinding("narrated-ui", $relPath, $lineNo, $linesCtx, $trimmed);
    }

    if (preg_match('/(no credit card required|cancel anytime|no spam,?\s*ever|sin tarjeta de crédito|cancela cuando quieras|cero spam)/iu', $line)) {
      $this->addFinding("reassurance-note", $relPath, $lineNo, $linesCtx, $trimmed);
    }

    if (preg_match('/\b[A-ZÁÉÍÓÚÑ][a-záéíóúñ]{2,14}\.\s+[A-ZÁÉÍÓÚÑ][a-záéíóúñ]{2,14}\.\s+[A-ZÁÉÍÓÚÑ][a-záéíóúñ]{2,14}\./u', $line)) {
      $this->addFinding("staccato-slogan", $relPath, $lineNo, $linesCtx, $trimmed);
    }

    if (preg_match('/[a-zA-Z0-9áéíóúñÁÉÍÓÚÑ]\s*—\s*[a-zA-Z0-9áéíóúñÁÉÍÓÚÑ]/u', $line)) {
      $this->addFinding("em-dash", $relPath, $lineNo, $linesCtx, $trimmed);
    }

    if (preg_match('/(lorem ipsum|\bjohn doe\b|\bjane doe\b|\bacme (inc|corp)\b|\$123,456|pravatar\.cc|via\.placeholder\.com|placehold\.co)/i', $line)) {
      $this->addFinding("placeholder-content", $relPath, $lineNo, $linesCtx, $trimmed);
    }

    if (preg_match('/(trusted by [\d,]+\+?|trusted by thousands|\b10x faster\b|con la confianza de más de|10x más rápido)/iu', $line)) {
      $this->addFinding("unverified-claim", $relPath, $lineNo, $linesCtx, $trimmed);
    }

    if (preg_match('/>(\s*)(99\.99%\s*uptime|10,000\+\s*(users|teams|clientes)|1M\+\s*(users|clientes)|\+500%\s*ROI)(\s*)</i', $line)) {
      $this->addFinding("invented-stat", $relPath, $lineNo, $linesCtx, $trimmed);
    }

    if (preg_match('/(learn more|get started|ver más|comenzar)\s*(→|&rarr;)/iu', $line) || preg_match('/[A-Za-zÁÉÍÓÚñ]+\s*(·|&middot;)\s*[A-Za-z0-9]+\s*(·|&middot;)/u', $line)) {
      $this->addFinding("template-punctuation", $relPath, $lineNo, $linesCtx, $trimmed);
    }

    if (preg_match('/<(span|p|div|h[2-6])\b[^>]*>\s*(OVERVIEW|QUICK ACTIONS|RECENT ACTIVITY|RESUMEN|ACCIONES RÁPIDAS)\s*<\/\1>/', $line)) {
      $this->addFinding("tracked-caps-label", $relPath, $lineNo, $linesCtx, $trimmed);
    }
  }

  /**
   * Registra un hallazgo si la regla no está silenciada por config o comentario inline.
   *
   * @param string              $ruleId
   * @param string              $relPath
   * @param int                 $lineNo
   * @param array<int, string>  $lines
   * @param string              $snippet
   * @return void
   */
  private function addFinding(
    string $ruleId,
    string $relPath,
    int $lineNo,
    array $lines,
    string $snippet
  ): void {
    $lowerRule = strtolower($ruleId);
    if (in_array($lowerRule, $this->ignoreRules, true)) {
      return;
    }

    $currentLine = $lines[$lineNo - 1] ?? "";
    $prevLine = $lines[$lineNo - 2] ?? "";
    if ($this->hasInlineIgnore($currentLine, $lowerRule) || $this->hasInlineIgnore($prevLine, $lowerRule)) {
      return;
    }

    $catalog = self::ruleCatalog();
    $meta = $catalog[$ruleId] ?? [
      "severity" => "Noticeable",
      "summary" => $ruleId,
      "fix" => "Revisar y corregir en contexto.",
    ];

    $cleanSnippet = trim(preg_replace('/\s+/', " ", $snippet) ?? $snippet);
    if (strlen($cleanSnippet) > 140) {
      $cleanSnippet = substr($cleanSnippet, 0, 137) . "...";
    }

    $this->findings[] = [
      "rule" => $ruleId,
      "severity" => $meta["severity"],
      "file" => $relPath,
      "line" => $lineNo,
      "message" => $meta["summary"],
      "fix" => $meta["fix"],
      "snippet" => $cleanSnippet,
    ];
  }

  /**
   * Detecta comentarios inline `frame-audit-ignore <regla>` o `unslop-anything-ignore <regla>`.
   */
  private function hasInlineIgnore(string $line, string $ruleId): bool
  {
    if (!preg_match('/(?:frame-audit-ignore|unslop-anything-ignore)\s+([a-z0-9_,\s-]+)/i', $line, $m)) {
      return false;
    }
    $rawIds = preg_split('/[\s,]+/', strtolower(trim($m[1])));
    if ($rawIds === false) {
      return false;
    }
    return in_array($ruleId, $rawIds, true);
  }

  private function isFrameViewPath(string $relPath): bool
  {
    $lower = strtolower($relPath);
    return str_contains($lower, "app/views/")
      || str_contains($lower, "app/segment/")
      || (str_contains($lower, "app/components/") && str_ends_with($lower, ".php"));
  }

  private function isFrameCssPath(string $relPath): bool
  {
    $lower = strtolower($relPath);
    return str_contains($lower, "app/public/css/") || str_ends_with($lower, "theme.css");
  }

  private function isFrameAppPath(string $relPath): bool
  {
    $lower = strtolower($relPath);
    return str_starts_with($lower, "app/")
      || str_contains($lower, "/app/")
      || str_ends_with($lower, "jsconfig.json");
  }

  private function offsetToLine(string $content, int $offset): int
  {
    return substr_count(substr($content, 0, max(0, $offset)), "\n") + 1;
  }

  private function toRelative(string $absPath): string
  {
    $cwd = getcwd();
    $normAbs = self::normPath($absPath);
    if ($cwd !== false) {
      $normCwd = rtrim(self::normPath($cwd), "/") . "/";
      if (stripos($normAbs, $normCwd) === 0) {
        return substr($normAbs, strlen($normCwd));
      }
    }
    return $normAbs;
  }

  private static function normPath(string $path): string
  {
    return str_replace("\\", "/", $path);
  }
}

/**
 * Carga ignoreRules e ignorePaths desde config.json si existe.
 *
 * @param string|null $explicitConfig
 * @return array{ignoreRules: array<int, string>, ignorePaths: array<int, string>}
 */
function loadAuditConfig(?string $explicitConfig): array
{
  $candidates = [];
  if ($explicitConfig !== null && $explicitConfig !== "") {
    $candidates[] = $explicitConfig;
  } else {
    $candidates[] = ".agents/design-audit/config.json";
    $candidates[] = ".unslop-anything/config.json";
  }

  foreach ($candidates as $path) {
    if (is_file($path)) {
      $raw = @file_get_contents($path);
      if ($raw === false) {
        continue;
      }
      $decoded = json_decode($raw, true);
      if (is_array($decoded)) {
        return [
          "ignoreRules" => array_values(array_filter(is_array($decoded["ignoreRules"] ?? null) ? $decoded["ignoreRules"] : [], "is_string")),
          "ignorePaths" => array_values(array_filter(is_array($decoded["ignorePaths"] ?? null) ? $decoded["ignorePaths"] : [], "is_string")),
        ];
      }
    }
  }

  return ["ignoreRules" => [], "ignorePaths" => []];
}

// Punto de entrada CLI
if (PHP_SAPI === "cli" && isset($argv) && realpath($argv[0] ?? "") === __FILE__) {
  $args = array_slice($argv, 1);
  $targets = [];
  $asJson = false;
  $platform = "web";
  $configPath = null;
  $strictFrame = false;
  $includeTests = false;
  $listRules = false;

  for ($i = 0; $i < count($args); $i++) {
    $arg = $args[$i];
    if ($arg === "--json") {
      $asJson = true;
    } elseif ($arg === "--strict-frame") {
      $strictFrame = true;
    } elseif ($arg === "--include-tests") {
      $includeTests = true;
    } elseif ($arg === "--list-rules") {
      $listRules = true;
    } elseif (str_starts_with($arg, "--platform=")) {
      $platform = strtolower(substr($arg, 11));
    } elseif ($arg === "--platform" && isset($args[$i + 1])) {
      $platform = strtolower($args[++$i]);
    } elseif (str_starts_with($arg, "--config=")) {
      $configPath = substr($arg, 9);
    } elseif ($arg === "--config" && isset($args[$i + 1])) {
      $configPath = $args[++$i];
    } elseif (str_starts_with($arg, "--")) {
      fwrite(STDERR, "Opción desconocida: {$arg}\n");
      exit(1);
    } else {
      $targets[] = $arg;
    }
  }

  if ($listRules) {
    $catalog = FrameUiDetector::ruleCatalog();
    if ($asJson) {
      echo json_encode($catalog, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
    } else {
      foreach ($catalog as $id => $meta) {
        echo sprintf("[%s] %-28s %s -> %s\n", $meta["severity"], $id, $meta["summary"], $meta["fix"]);
      }
    }
    exit(0);
  }

  if (!in_array($platform, ["web", "mobile", "universal"], true)) {
    fwrite(STDERR, "Plataforma no válida: {$platform}. Usa web, mobile o universal.\n");
    exit(1);
  }

  if (count($targets) === 0) {
    fwrite(STDERR, "Uso: php frame_ui_detect.php <rutas...> [--json] [--platform=web|mobile|universal] [--config=<ruta>] [--strict-frame]\n");
    exit(1);
  }

  $config = loadAuditConfig($configPath);
  $detector = new FrameUiDetector(
    $platform,
    $strictFrame,
    $includeTests,
    $config["ignoreRules"],
    $config["ignorePaths"]
  );
  $result = $detector->scan($targets);

  if ($asJson) {
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
  } else {
    echo sprintf(
      "frame_ui_detect: %d archivo(s) escaneados, %d hallazgo(s), %d error(es)\n",
      $result["filesScanned"],
      $result["findingsCount"],
      count($result["errors"])
    );
    foreach ($result["findings"] as $f) {
      echo sprintf(
        "- [%s] %s:%d (%s) %s -> %s\n",
        $f["severity"],
        $f["file"],
        $f["line"],
        $f["rule"],
        $f["message"],
        $f["fix"]
      );
    }
    foreach ($result["errors"] as $err) {
      echo "ERROR: {$err}\n";
    }
  }

  if (count($result["errors"]) > 0 || $result["filesScanned"] === 0) {
    exit(1);
  }
  exit($result["findingsCount"] > 0 ? 2 : 0);
}
