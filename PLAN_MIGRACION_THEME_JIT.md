# Plan de Trabajo — Migración de UI a `_configTheme.css`, Theme Studio y Clases Oficiales JIT del Eber Framework

> **Estado:** Planificación aprobada con decisiones cerradas — lista para ejecución en nueva ventana de contexto (sin código modificado aún).  
> **Fecha de creación:** 2026-12-07 | **Última actualización:** 2026-12-07 (Decisiones confirmadas)  
> **Guía rectora:** [AGENTS.md](./AGENTS.md) (Arquitectura MVC estricta, *Module-First Policy*, prohibido editar `vendor/eber/framework/`).  
> **Objetivo:** Migrar todos los colores estáticos de la interfaz (superficies, tarjetas, inputs, bordes, tipografía y estados), el ancho del sitio (`--width-window` + `container` / variantes responsivas) y las utilidades CSS de `App/Public/Css/theme.css` hacia la configuración oficial en `App/Config/theme.json` → `App/Public/Css/_configTheme.css` y las clases oficiales del compilador **JIT** (`vendor/eber/framework/Base/LibraryCssJit/`), dejando toda la UI gobernable desde **Theme Studio (`/_frame/studio`)** y preparada para el **Modo Claro / Oscuro** posterior, sin tocar los colores dinámicos de las paletas generadas por Coloristia.

---

## 1. Hallazgos Críticos de la Auditoría Previa

Antes de ejecutar cualquier cambio de código, el análisis completo de `vendor/eber/framework/`, `App/Public/Css/`, las **13 vistas** (`App/Views/Home/**` + `App/errorViews/HandlerError.php`) y los **8 módulos JS** (`App/Public/Js/*.js`) reveló 5 puntos técnicos determinantes:

1. **Fuente de verdad de Theme Studio (`theme.json` → `_configTheme.css`):**
   - `ThemeModule::compileToCss()` y `frame min` compilan `App/Config/theme.json` hacia `App/Public/Css/_configTheme.css`, sobrescribiendo todas las variables controladas (`--font`, `--font-size`, `--width-window`, `--body`, `--text-primary`, `--text-secondary`, `--text-inactive`, `--back-color`..`--back-color20`, `--back-color*-hover`, `--success`, `--caution`, `--danger`, `--ui-*`).
   - **Regla operativa:** Toda configuración de colores, tipografía, ancho de ventana e inputs **debe guardarse en `App/Config/theme.json` y compilarse con `frame theme:build --force`** para que Theme Studio la reconozca, edite y aplique sin perder cambios.
2. **Desconexión total entre `theme.css` y el motor de temas del framework:**
   - `App/Config/theme.json` y `_configTheme.css` conservan aún colores pastel de plantilla inicial (`#FFF9E5`, `#FFC7B3`, `#B3FFED`, `#092743`), lo que provoca que componentes nativos del framework ya activos (`tagsInput.js`, `fileDropzone.js`, `HandlerError.php`) se rendericen con tokens claros/grises sobre la interfaz oscura actual.
   - Mientras tanto, `App/Public/Css/theme.css` redefine su propio `:root` (`--color-bg-deep`, `--color-bg-card`, `--color-text-main`, etc.) y fuerza `body { background-color: var(--color-bg-deep) !important; color: var(--color-text-main) !important; }`, anulando el sistema `[data-theme="dark"]` y el script anti-FOUC que `Control.php` inyecta automáticamente en `<html>`.
3. **Bug silencioso en `App/Public/Js/colorMath.js` (`updateAmbientLighting`, L728–786):**
   - La función intenta sobrescribir dinámicamente 15 variables CSS en `:root` (`--color-bg-deep`, `--color-bg-card`, `--color-primary-brand`, `--ambient-*`, etc.) según el color semilla, pero referencia variables/funciones inexistentes (`brandRgb`, `brandHex`, `hoverHex`, `getContrastTextColor`) dentro de un `try {} catch (_) {}`, fallando silenciosamente en cada render.
   - Al migrar a Theme Studio, esta función **no debe mutar nunca el cromo estático del tema** (`--body`, `--back-color*`, `--text-*`): deberá refactorizarse para actualizar únicamente las 3 variables de resplandor ambiental (`--ambient-primary`, `--ambient-secondary`, `--ambient-tertiary`) si se conservan los blobs decorativos.
4. **Clases "fantasma" (sintaxis tipo Tailwind no existente en el JIT del framework):**
   - Varias vistas y plantillas JS usan clases inexistentes en `LibraryCssJit/` y en `Resources/Css/`:
     - Flex: `items-center`, `justify-between`, `justify-center`, `justify-end`, `flex-wrap`, `flex-shrink-0`, `flex-between-column`.
     - Texto/Color: `text-muted`, `text-white`, `text-secondary`, `text-inactive`, `text-xs`.
     - Espaciado/Otros: `py20`, `py30`, `icon-xs`, `icon-sm`, `btn-link`, `back-card`, `no-indent`, `animate-fade-in`, `modal-open`.
   - Todas tienen equivalente oficial en JIT o en `Resources/Css/` y serán reemplazadas sistemáticamente.
5. **Separación estricta entre Cromo Estático y Colores Dinámicos de Paletas:**
   - **Van a `theme.json` / `_configTheme.css` (Theme Studio):** fondo base (`--body`), tarjetas/paneles (`back1`, `back2`, `back8`), inputs/controles (`back3`), bordes (`border4`, `border5`), acento/CTA de UI (`back6`, `color7`), textos (`texto`, `textc`, `inactive`, `textw`), estados (`--success`, `--caution`, `--danger`) y tokens `FormUiModule` (`--ui-*`).
   - **Permanecen dinámicos en JS (NO van a `_configTheme.css`):** círculos semilla (`.hero-color-circle`), swatches de armonías (`.color-card`), vista previa de texto armónico (`#darkTextPreviewSurface` / `#lightTextPreviewSurface`), neutrales/semánticos/gradientes generados, sliders del picker 2D/HSV/OKLCH, tiras ordenables, rueda cromática SVG (anillo y nodos), Live UI Mockup, matriz WCAG y simulador de daltonismo, pines/swatches del extractor de imagen, barras de paletas curadas/guardadas y blobs `.ambient-glow-*`.

---

## 2. Decisiones Aprobadas por el Usuario (Cerradas para Ejecución)

Las siguientes decisiones fueron confirmadas explícitamente y **son obligatorias durante toda la ejecución** (no volver a preguntar):

1. **Fondo base controlado por `--body` (`_configTheme.css` / Theme Studio):**
   - `--body` (definido en `theme.json` para modo oscuro y claro) controlará el fondo general del documento (`<body>`).
   - Se elimina de `App/Public/Css/theme.css` el override `body { background-color: var(--color-bg-deep) !important; color: var(--color-text-main) !important; }` y el gradiente radial opaco de `.coloristia-wrapper`.
   - En `theme.css` se conservan **únicamente** las capas decorativas reactivas `.ambient-glow-*` (con transparencia/blur superpuestas sobre `--body`).
2. **Ancho del sitio gobernado por `--width-window` de `_configTheme.css`:**
   - Se respeta el valor oficial `--width-window` configurado en `App/Config/theme.json` → `App/Public/Css/_configTheme.css` (actualmente `1500px`, editable libremente desde Theme Studio).
   - Se elimina `.coloristia-container` (`max-width: 1480px`) y se sustituye por las clases oficiales del framework (`container container-xl-mid container-sml`).
3. **Migración completa a widgets y módulos nativos del framework:**
   - Todo control de UI que disponga de módulo nativo en el Eber Framework debe migrar a su implementación oficial (registrada en `jsConfig.json` y estilizada mediante `--ui-*` en `theme.json`), manteniendo compatibilidad con el estado/eventos JS de Coloristia:
     - **Stepper de variaciones (`- 15 +` en `SeedControls`):** migrar a **`stepperInput.js`** (`class="stepper-input"`).
     - **Campos de contraseña (`#loginPassword` y `#registerPassword` en `Modals`):** migrar a **`passwordInput.js`** (`class="password-input"`, con `data-strength="true"` en registro).
     - **Acordeón de Colores de Texto y Fondo Armónicos (`#paletteTextColorsCard` en `Harmonies`):** evaluar/migrar a **`accordion.js`** manteniendo la sincronización del estado de vista previa.
     - **Botón copiar código en modal de exportación (`#copyExportCodeBtn` en `Modals`):** migrar a **`copyToClipboard.js`** y `svg("copy", "ico")` donde aplique.
     - **Selects, tags y dropzone (`tagsInput.js`, `fileDropzone.js`, selects/inputs):** estilizar íntegramente con los tokens `--ui-*` de `FormUiModule` en `theme.json` (y usar módulos nativos de `jsConfig.json` en lugar de duplicar lógica custom, eliminando además cualquier módulo cargado en `jsConfig.json` que no se utilice o alineando los modales con `modal.js` si es viable sin romper la apertura programática de los 7 modales).
     - **Iconos:** reemplazar SVGs inline por el helper nativo `svg("...", "ico")` siempre que el icono exista en `App/Rsc/Ico/` (si falta alguno, seguir Regla #3 de `AGENTS.md`).

---

## 3. Diseño de `App/Config/theme.json` y `_configTheme.css` (Theme Studio)

### 3.1 Layout, Tipografía y Ancho de Página (`layout`)

| Clave en `theme.json` | Variable en `_configTheme.css` | Valor Propuesto | Reemplaza en `theme.css` |
|---|---|---|---|
| `layout.widthWindow` | `--width-window` | `1500px` *(valor actual de `_configTheme.css`, editable en Theme Studio)* | `.coloristia-container { max-width: 1480px }` → usar `container container-xl-mid container-sml` |
| `layout.fontSize` | `--font-size` | `18px` | `--fs-body: 18px` y `body { font-size }` |
| `layout.font` | `--font` | `'Roboto', 'Helvetica Neue', Arial, sans-serif` *(o system-ui)* | `body { font-family }` |
| `layout.scrollbarWidth` | `--scrollbar-width` | `thin` | Nativo en `_config-normalize.css` |
| `layout.mediaQueries` | `--mq-phone`, `--mq-tablet`, `--mq-desk` | `phone/sml <=576`, `tablet/mid 577-992`, `desk >=993` | Media queries dispersas en `theme.css` |

> **Nota sobre contenedores del framework (`ContainerRule.php`):**
> - `container` → `width: var(--width-window); max-width: 90%; margin: 0 auto;` (escritorio)
> - `container-mid` → `max-width: 96%` en tablet (`577–992px`) | `container-xl-mid` → `width: 100%; max-width: none` en tablet
> - `container-sml` → `max-width: 95%` en móvil (`<=576px`) | `container-xl-sml` → `width: 100%` en móvil
> - Patrón oficial según `AGENTS.md`: `container container-xl-mid container-sml` (con padding lateral JIT `pl20 pr20` / `pl-sml-12 pr-sml-12` donde se requiera aire lateral en tablet/móvil).

### 3.2 Mapa de Colores Semánticos y Paleta de 8 Slots (`light` + `dark` + `status`)

Theme Studio edita nativamente `body`, `text.{primary,secondary,inactive}`, `status.{success,caution,danger}` y entre **3 y 20 slots** en `colors[]` (`--back-color` .. `--back-color20` + hovers automáticos en OKLCH). Se definen **8 slots semánticos** que cubren toda la UI de Coloristia y mantienen compatibilidad total con `FormUiModule` (`back6`) y `HandlerError.php` (`back8`):

| Rol UI | Clave `theme.json` | Variable `_configTheme.css` | Clases JIT Oficiales | Valor Oscuro (UI Actual) | Valor Claro (Base Futura) | Uso Exacto en Coloristia |
|---|---|---|---|---|---|---|
| **Fondo Base Página** | `body` | `--body` | `body-back` (y `<body>` automático) | `#0B0D13` | `#F4F6FA` | Fondo base del documento (reemplaza `--color-bg-deep`) |
| **Texto Principal** | `text.primary` | `--text-primary` | `texto` (y `<body>` automático) | `#F8FAFC` | `#0F172A` | Títulos, encabezados, valores, botones outline, labels activos (reemplaza `--color-text-main` y `#ffffff` fijos) |
| **Texto Secundario** | `text.secondary` | `--text-secondary` | `textc` | `#CBD5E1` | `#475569` | Subtítulos, descripciones, labels de controles, hints (reemplaza `--color-text-muted`) |
| **Texto Inactivo / Tenue** | `text.inactive` | `--text-inactive` | `inactive` | `#94A3B8` | `#64748B` | Placeholders, iconos secundarios, metadatos tenues, copyright (reemplaza `--color-text-dim`) |
| **Slot 1 — Tarjeta Principal** | `colors[0]` | `--back-color` (`-hover`) | `back1`, `back1-hover`, `border1`, `color1` | `#12151F` | `#FFFFFF` | `.controls-panel`, `.seed-controls-dock`, `.hero-seed-container`, `.harmonies-section`, `.extended-palettes-section`, `.modal-card`, `.custom-picker-popover` |
| **Slot 2 — Tarjeta Interna / Elevada** | `colors[1]` | `--back-color2` (`-hover`) | `back2`, `back2-hover`, `border2`, `color2` | `#171B27` | `#F1F5F9` | `.harmony-column`, `.palette-text-card`, `.palette-text-sample-block`, `.multi-seed-composer-panel`, `.curated-palette-card`, `.gradient-preview-card`, `.admin-user-role-row`, `.hero-multi-seed-item.is-active-seed`, `.coloristia-footer` |
| **Slot 3 — Superficie de Inputs** | `colors[2]` | `--back-color3` (`-hover`) | `back3`, `back3-hover`, `border3`, `color3` | `#1B202E` | `#FFFFFF` | `.select-control`, `.input-control`, `.stepper-box`, `.icon-btn`, `.hero-add-seed-circle`, `.toast`, `.studio-mode-switch`, `.role-toggle-chip`, `--ui-trigger-bg` |
| **Slot 4 — Borde Estándar** | `colors[3]` | `--back-color4` (`-hover`) | `border4`, `border4-hover`, `border-b-4`, `border-t-4` | `#262C3D` | `#CBD5E1` | Todos los bordes de paneles, divisores de cabeceras, botones outline, inputs, modales (reemplaza `--color-border`) |
| **Slot 5 — Borde Hover / Divisor Activo** | `colors[4]` | `--back-color5` (`-hover`) | `border5`, `back5`, `color5` | `#3B445E` | `#94A3B8` | Estados `:hover` de bordes, `.hero-seed-underline`, pills neutros (reemplaza `--color-border-hover`) |
| **Slot 6 — Acento Primario / CTA** | `colors[5]` | `--back-color6` (`-hover`) | `back6`, `back6-hover`, `color6`, `border6`, `ring6`, `accent6` | `#A33236` | `#B83238` | `.btn-primary`, `.btn-load-palette`, `.view-mode-tab.is-active`, `.export-tab-btn.is-active`, `.studio-kicker-dot`, focus borders, `floatingScroll`, `--ui-btn-primary-bg` (reemplaza `--color-primary-brand`) |
| **Slot 7 — Tinta de Acento (Alto Contraste)** | `colors[6]` | `--back-color7` (`-hover`) | `color7`, `border7`, `back7` | `#F1A7A9` | `#881D21` | `.base-color-pill`, `.pro-badge-pill`, `.palette-text-badge-icon`, `.project-folder-pill`, `.seed-role-badge` activo, `.studio-mode-switch.is-premium` (reemplaza `--color-brand-ink`) |
| **Slot 8 — Superficie Hundida / Código** | `colors[7]` | `--back-color8` (`-hover`) | `back8`, `border8`, `color8` | `#0E111A` | `#E8EDF5` | `.view-modes-switcher`, `.code-preview-container`, fondo de tarjeta en `HandlerError.php` (que ya usa `back8`) |
| **Estado Éxito** | `status.success` | `--success` / `--hover-success` | `back-success[-hover]`, `color-success`, `accent-success` | `#10B981` / `#059669` | `#10B981` / `#059669` | `.custom-picker-accept-btn`, `.toast-success`, `.badge-active`, `.role-toggle-chip.is-active`, `.studio-mode-dot` |
| **Estado Precaución** | `status.caution` | `--caution` / `--hover-caution` | `back-caution[-hover]`, `color-caution` | `#F59E0B` / `#D97706` | `#F59E0B` / `#D97706` | `.toast-warning`, `.is-wcag-warn` |
| **Estado Peligro** | `status.danger` | `--danger` / `--hover-danger` | `back-danger[-hover]`, `color-danger` | `#EF4444` / `#DC2626` | `#EF4444` / `#DC2626` | `.btn-danger`, `.btn-clear-colors`, `.btn-delete-palette`, `.toast-error`, `.hero-loaded-dismiss-btn` |

> **Nota sobre `dark.auto` en `theme.json`:** Se configurará `"auto": false` con la lista explícita de 8 colores en `dark.colors` y 8 colores en `light.colors` para tener control exacto de contraste WCAG en ambos modos (y seguir siendo 100% editable desde los selectores de Theme Studio).
> **Nota sobre `.btn-primary` texto blanco:** Sobre `back6` (`#A33236`), el texto se mantiene con la clase JIT `textw` (blanco puro con contraste > 6.5:1 en ambos modos).

### 3.3 Configuración de `inputs` (`FormUiModule` en `theme.json`)

Esto alinea inmediatamente `tagsInput.js`, `fileDropzone.js` y futuros inputs nativos (`stepperInput`, `passwordInput`) con los 8 slots del tema:

| Clave `inputs.*` | Valor en `theme.json` | Variable compilada en `_configTheme.css` |
|---|---|---|
| `triggerBg` | `"back3"` | `--ui-trigger-bg: var(--back-color3)` |
| `triggerText` | `"texto"` | `--ui-trigger-text: var(--text-primary)` |
| `triggerBorder` | `"back4"` | `--ui-trigger-border: var(--back-color4)` |
| `surfaceBg` | `"back1"` | `--ui-surface-bg: var(--back-color)` |
| `surfaceText` | `"texto"` | `--ui-surface-text: var(--text-primary)` |
| `surfaceMuted` | `"text-inactive"` | `--ui-surface-muted: var(--text-inactive)` |
| `surfaceBorder` | `"back4"` | `--ui-surface-border: var(--back-color4)` |
| `placeholderColor` | `"text-inactive"` | `--ui-placeholder-color: var(--text-inactive)` |
| `secondaryText` | `"textc"` | `--ui-secondary-text: var(--text-secondary)` |
| `btnPrimaryBg` | `"back6"` | `--ui-btn-primary-bg: var(--back-color6)` |
| `btnPrimaryText` | `"textw"` | `--ui-btn-primary-text: #ffffff` |
| `btnSecondaryBg` | `"back2"` | `--ui-btn-secondary-bg: var(--back-color2)` |
| `btnSecondaryText` | `"texto"` | `--ui-btn-secondary-text: var(--text-primary)` |
| `accentColor` | `"back6"` | `--ui-accent: var(--back-color6)` |
| `accentText` | `"textw"` | `--ui-accent-text: #ffffff` |
| `trackBg` | `"back4"` | `--ui-track-bg: var(--back-color4)` |
| `focusRing` | `"back6"` | `--ui-focus-ring: var(--back-color6)` |
| `scrollbarColor` | `"back5"` | `--ui-scrollbar-color: var(--back-color5)` |
| `radius` / `touchSize` / `fontSize` | `8` / `44` / `18` | `--ui-radius: 8px`, `--ui-touch-size: 44px`, `--ui-font-size: 18px` |

---

## 4. Tabla de Equivalencias Oficiales del Compilador JIT (`LibraryCssJit`)

Reglas verificadas directamente en `vendor/eber/framework/Base/LibraryCssJit/*.php` y `Resources/Css/`:

| Necesidad / Clase Actual o Fantasma | Clase Oficial JIT / Framework | Regla / Archivo | Advertencia Técnica |
|---|---|---|---|
| `.coloristia-container` | `container container-xl-mid container-sml` | `ContainerRule` | Usa `--width-window`; `container-xl-mid` da 100% en tablet, `container-sml` da 95% en móvil |
| `items-center justify-between` | `center-between` *(junto a `flex-row`)* | `FlexRule` | **Exige `flex-row` o `flex-column` en el mismo elemento** |
| `items-center justify-center` | `center-center` *(junto a `flex-row`/`flex-column`)* | `FlexRule` | Igual: requiere `flex-row` o `flex-column` |
| `items-center justify-end` | `center-end` *(junto a `flex-row`)* | `FlexRule` | Igual |
| `items-center` (inicio horizontal) | `center-start` *(junto a `flex-row`)* | `FlexRule` | Igual |
| `flex-wrap` | `wrap` | `FlexRule` | `no-wrap` para `nowrap` |
| `text-white` / `color: #ffffff` (UI) | `texto` (adaptable claro/oscuro) o `textw` (blanco fijo sobre CTA) | `FontRule` | Aplica a `.cls, .cls a` con `!important` |
| `text-muted` / `text-secondary` | `textc` | `FontRule` | Mapeado a `--text-secondary` |
| `text-inactive` / `--color-text-dim` | `inactive` | `StylesRule` | Mapeado a `--text-inactive` |
| Fondos de tarjetas/inputs/CTA | `back1`, `back2`, `back3`, `back6`, `back6-hover`, `back8`, `body-back` | `BackgroundRule` | Emiten `background-color: var(--back-colorN) !important;` |
| Bordes | `border4`, `border4-hover`, `border-b-4`, `border-t-4`, `border6`, `border-none`, `border-dashed` | `BorderRule` | `border4` = `1px solid var(--back-color4)` |
| Texto de acento / estado | `color6`, `color7`, `color-success`, `color-caution`, `color-danger` | `FontRule` | `colorN` usa `--back-colorN` |
| Padding vertical `py20`, `py30` | `pt20 pb20`, `pt30 pb30` | `ProvisionsRule` | **No existen `px`/`py`/`mx`/`my`**; usar `pt`/`pb`/`pl`/`pr` y `mt`/`mb`/`ml`/`mr` |
| `style="margin: 0;"` | `m0` | `ProvisionsRule` | Emite `margin: 0px;` |
| `style="display: none;"` | `hidden` | `StylesRule` / `styles.css` | Emite `display: none !important;` (verificar JS que togglea `.hidden` vs `style.display`) |
| `icon-xs` / `icon-sm` | `ico` (`16x16`) o `wpx16 hpx16` / `wpx18 hpx18` | `StylesRule` / `ProvisionsRule` | JIT genera `wpxN`/`hpxN` exactos |
| Tipografía tamaños / pesos | `x24`, `x18`, `x16`, `x14`, `bold600`, `bold800`, `font-mono`, `upper`, `nowrap`, `truncate` | `ProvisionsRule` / `FontRule` | Elimina `.bold600`, `.bold800`, `.font-truncate` de `theme.css` |
| Radio de borde | `br8`, `br10`, `br12`, `br14`, `br50` | `ProvisionsRule` | **Cuidado:** `brN` sin esquina añade `overflow: clip;`. NO usar `br14` en `.hero-seed-container` si el popover sobresale (`overflow: visible`); usar `brtl14 brtr14 brbl14 brbr14` o mantener `border-radius` en clase estructural |
| Grid responsivo | `grid col2 col-sml-1 gap16` / `col3 col-mid-2 col-sml-1` | `GridRule` / `ContainerRule` | Soportan infijos `-desk-`, `-mid-`, `-sml-` |
| Enlace-botón (`btn-link` inline) | `back-none border-none pointer underline texto` | `BackgroundRule`/`BorderRule`/`StylesRule`/`FontRule` | Elimina `style="background:none; border:none; ..."` |
| Interacción / Focus | `pointer`, `transition`, `ring6`, `focus-ring-none`, `select-none`, `touch-target` | `StylesRule` / `InputRule` | `transition` usa `var(--transition)` |

---

## 5. Plan Detallado de Migración Vista por Vista (13 Vistas + JS)

### Vista 1: `App/Views/Home/home.php` (Orquestador Principal)
- **Estado actual:** Usa `<div class="coloristia-wrapper">` + 3 `.ambient-glow-*` + `<div class="coloristia-container">` (ancho hardcoded `1480px`) que envuelve `NavBar`, `ControlsBar`, `.seed-workspace-grid`, `Harmonies` y `ExtendedPalettes`. Fuera del contenedor renderiza `Modals`, `ImageExtractor`, `CuratedGallery` y `Footer`.
- **Migración planificada:**
  - Reemplazar `<div class="coloristia-container">` por **`<div class="container container-xl-mid container-sml relative z1 pl-mid-20 pr-mid-20 pl-sml-12 pr-sml-12">`** (respetando `--width-window` de `_configTheme.css` y los breakpoints oficiales `mid` y `sml`).
  - Mantener `.coloristia-wrapper` únicamente como contenedor raíz con `min-height: 100vh; display: flex; flex-direction: column; position: relative; overflow-x: hidden;` (o añadir JIT `flex-column relative overflowX`), delegando el color base a `--body` (`body-back`).
  - Conservar los 3 `<div class="ambient-glow ...">` como capa visual dinámica reactiva (fuera de `_configTheme.css`).
  - Mantener `.seed-workspace-grid` (grid asimétrico `minmax(360px, 430px) 1fr` no expresable en `col2`) con `mt18 gap24` JIT y media query en `theme.css`.

### Vista 2: `App/Views/Home/NavBar/navBar.php`
- **Estado actual:** Usa `coloristia-nav` con `!important` de flex, clases fantasma (`items-center`, `justify-between`, `flex-wrap`, `icon-xs`, `text-muted`, `text-white`), estilos inline en `<h1>` (`margin: 0; line-height: 1.1;`) y `<form>` (`margin: 0; display: inline;`).
- **Migración planificada:**
  - `<header>`: reemplazar overrides flex de `.coloristia-nav` por `w100 flex-row center-between wrap gap12 pt20 pb20 border-b-4`.
  - Logo y marca: `flex-row center-center gap12`; `<h1>`: `x24 bold800 texto tracking-tight m0 line-h11` (sin `style="..."`).
  - Botón conmutador de modo (`.studio-mode-switch`): usar `back3 border4 texto x18 pointer transition` (y estado `.is-premium` consumiendo `var(--back-color6)` / `var(--back-color7)`).
  - Saludo y acciones: reemplazar `text-muted` → `textc`, `text-white` → `texto`, `icon-xs` → `ico`, `<form style="margin:0; display:inline">` → `m0 inline`.
  - Botones: `.btn-outline.btn-sm` → estilizados sobre `border4 border4-hover texto back-none br8` + `.btn-primary` → `back6 back6-hover textw border-none br8`.
  - *(Preparación futura)*: dejar punto de anclaje previsto en `.nav-actions` para el botón `.dark-mode-toggle` (`darkMode.js`) cuando se active el Modo Claro/Oscuro.

### Vista 3: `App/Views/Home/ControlsBar/controlsBar.php`
- **Estado actual:** Panel `.controls-panel.controls-utility-strip` (marcado con `X` roja en captura), clases fantasma (`items-center`, `flex-wrap`, `icon-xs`), SVG inline para exportar, y 2 clases de botón duplicadas (`.btn-export`, `.btn-my-palettes`) idénticas a `.btn-outline.btn-sm`.
- **Migración planificada:**
  - `<section>`: aplicar `back1 border4 br14 mt18 pt12 pb12 pl20 pr20 pl-sml-14 pr-sml-14` + clase ligera de sombra/transición.
  - `.controls-top-bar`: `w100 flex-row center-between wrap gap12`.
  - `.controls-top-intro.no-phone`: `flex-row center-start gap8`; `.studio-kicker-dot` consume `back6` (`var(--back-color6)`).
  - `.controls-top-subtitle`: `x16 bold600 upper textc`.
  - `.controls-top-actions`: `flex-row center-start wrap gap10`; reemplazar `icon-xs` → `ico`.
  - Unificar `.btn-export` y `.btn-my-palettes` bajo el patrón común de botón secundario/outline (`btn btn-outline btn-sm border4 border4-hover texto br8`), eliminando reglas duplicadas en `theme.css`.
  - Evaluar reemplazar el `<svg>` inline de código por el helper `svg("code", "ico")` si el icono existe en `App/Rsc/Ico/`.

### Vista 4: `App/Views/Home/SeedControls/seedControls.php`
- **Estado actual:** Panel `<aside class="seed-controls-dock">` con selects, stepper de variaciones `- 15 +` (marcado con círculo rojo en captura), 4 botones icono y botón limpiar; usa clase fantasma `has-engine` e `icon-xs`, más `style="display: none;"` en `#quickColorTrigger` y `#clearPinnedBtn` y 2 SVGs inline.
- **Migración planificada:**
  - `<aside>`: aplicar `back1 border4 br14 p20 p-sml-16 flex-column between-stretch gap18` (manteniendo solo sombra/box-sizing mínimo en `.seed-controls-dock`).
  - `.seed-dock-header`: `flex-row center-between gap8 pb12 border-b-4`; título con `x18 bold800 texto`.
  - `.seed-controls-fields`: `grid col2 col-sml-1 gap14` (sin clase fantasma `has-engine`); `.is-full-span` con `span2 span-sml-1`.
  - Labels (`.control-label`): `x16 textc nowrap`.
  - Selects (`.select-control`): usar `back3 border4 texto br8 x18 w100` y foco con `var(--back-color6)` (alineado con `--ui-trigger-*`).
  - **Stepper `- 15 +` (`.stepper-box`):** **migrar al componente nativo `stepperInput.js`** (`<input type="number" class="stepper-input" ...>` registrado en `jsConfig.json`, estilizado automáticamente con los tokens `--ui-*` de `theme.json`), adaptando el listener en `coloristia.js` para leer el evento `change`/`input` del stepper nativo y respetar el rango dinámico (`6–15` estándar / `6–20` premium). Elimina `.stepper-box`, `.stepper-btn` y `.stepper-value` de `theme.css`.
  - `.seed-dock-actions`: `flex-row center-between wrap gap10 pt12 border-t-4`.
  - `.icon-btn`: `back3 border4 border4-hover texto wpx44 hpx44 br8 flex-row center-center pointer`; reemplazar `icon-xs` → `ico`.
  - `.btn-clear-colors`: consumir `var(--danger)` en lugar de `rgba(220,38,38,...)` / `#fecaca` hardcoded.
  - Nota sobre `#quickColorTrigger` (dinámico): su `background-color` sigue siendo dinámico desde JS.

### Vista 5: `App/Views/Home/HeroSeed/heroSeed.php`
- **Estado actual:** Panel `.hero-seed-container` con `#heroSeedsTrack`, barra `.hero-composer-bar` (indefinida), clases fantasma (`items-center`, `justify-center`, `flex-wrap`, `icon-xs`) y el popover `#coloristiaPickerPopover` (hardcoded `#11131a`, `#15803d`, `#ffffff`).
- **Migración planificada:**
  - `<section class="hero-seed-container">`: aplicar `back1 border4 flex-column center-center relative p24 p-sml-16` (**NO usar `br14`** porque `ProvisionsRule` añade `overflow: clip;` y cortaría el popover absoluto; conservar `border-radius: 14px; overflow: visible;` en `.hero-seed-container`).
  - `.hero-composer-bar`: reemplazar por `flex-row center-center wrap gap12 mt12`; reemplazar `icon-xs` → `ico`.
  - `#coloristiaPickerPopover` (cromo del popover): migrar fondo `#11131a` → `back1` (`var(--back-color)`), borde → `border4`, labels → `x16 textc`, `.custom-picker-hex-badge` → `back3 border4 br10`, `.custom-picker-hex-input` → `texto font-mono x18 upper`, `.custom-picker-accept-btn` → `back-success back-success-hover textw bold600 br10`.
  - **Permanecen dinámicos:** `.hero-color-circle` (`background-color` inicial y runtime), `#customPicker2DBox`, tracks de Hue/Sat/Val/OKLCH y `#customPickerPreviewCircle`.

### Vista 6: `App/Views/Home/Harmonies/harmonies.php`
- **Estado actual:** Contenedor `.harmonies-section` (marcado con `X` roja), tarjeta acordeón `#paletteTextColorsCard` (marcada con `X` roja), barra de guardado con `#projectTagsInput.tags-input` (FormUI), selector de vistas, y `#harmoniesGrid` (columnas marcadas con `X` roja). Tiene clases fantasma (`flex-wrap`, `justify-between`, `items-center`, `text-white`, `text-muted`, `icon-sm`, `is-collapsed`, `is-dark-sample`, `is-light-sample`) y varios `style="margin: 0;"` / `style="max-width: 145px;"`.
- **Migración planificada:**
  - `<section class="harmonies-section">`: `back1 border4 br14 p24 p-sml-16 mt20 w100`.
  - `.harmonies-header`: `w100 flex-row center-between wrap gap16 pb18 mb22 border-b-4`; título con `x24 bold800 texto m0`.
  - `.base-color-pill`: consumir `var(--back-color6)` / `var(--back-color7)` (o `color7 border7`) asegurando contraste legible en modo oscuro y claro (arregla el bajo contraste de `#EA4348` visible en la captura!).
  - `.save-project-bar`: `flex-row center-end wrap gap10`; inputs con `back3 border4 texto br8 hpx44 x18`; reemplazar `style="max-width: 145px;"` en `#projectFolderInput` por `wpx-max145`; `#projectTagsInput.tags-input` se integra automáticamente al quedar configurados los `--ui-*` en `theme.json`; botón Guardar con `back6 back6-hover textw bold600 br8`.
  - `#multiSeedComposerPanel`: `back2 border4 br12 p18 flex-column gap12 mb16`; reemplazar `style="margin: 0;"` por `m0` y `mt4`, `text-white` → `texto`, `text-muted` → `textc`.
  - **Tarjeta `#paletteTextColorsCard` (acordeón):** migrar fondo y borde a `back2 border4 br14 mb24` (elimina `rgba(255,255,255,0.02)`), chevron con `back3 textc`, badge `A` con `color7 border7`, bloques `.palette-text-sample-block` a `back1 border4 br12 p14`, botón copiar a `back3 border4 border4-hover texto br8`; reemplazar `icon-sm` → `wpx18 hpx18`. *(Las cajas `.palette-text-preview-box` y los dots `#darkTextDot`/`#lightTextDot` permanecen dinámicos en JS).*
  - **Toolbar de vistas (`.palette-views-toolbar`):** `.view-modes-switcher` → `back8 border4 br10 p4 flex-row center-start wrap gap4`; tabs `.view-mode-tab` → `textc br8 pointer` y `.is-active` → `back6 textw bold600`.
  - **Columnas de armonías (inyectadas en `#harmoniesGrid` por `coloristia.js`):** `.harmony-column` → `back2 border4 border4-hover br14 pt16 pb16 pl12 pr12 flex-column gap12`; `.harmony-title` → `x18 bold600 texto text-center m0 mb10`. *(Los `.color-card` internos permanecen 100% dinámicos).*

### Vista 7: `App/Views/Home/ViewModes/viewModes.php`
- **Estado actual:** 4 paneles de vista (`Strips`, `Wheel`, `Mockup`, `Matrix`), clases fantasma (`view-modes-container`, `view-mode-panel`, `justify-between`, `items-center`, `flex-wrap`, `text-muted`, `text-white`), y 8 estilos inline (`margin: 0`, `text-transform: uppercase`, `white-space: nowrap`, `display: none`).
- **Migración planificada:**
  - Reemplazar ghost flex/text por `flex-row center-between wrap`, `texto`, `textc`.
  - Reemplazar estilos inline de tipografía/espaciado por JIT: `m0`, `upper`, `tracking-wider`, `nowrap`, `wpx-min240`.
  - Mantener `#viewPanelMockup` (`#uiMockupCanvas`) y `#stripsViewContainer` / `#wcagMatrixContainer` / `#visionSimulatorGrid` como áreas de previsualización cromática dinámica, pero estilizar el cromo del panel (títulos, subtítulos, selects, botón toggle Light/Dark del mockup, chips `.wheel-angle-chip` con `back2 border4 texto br10`) mediante `_configTheme.css` y JIT.
  - En `colorViews.js`: reemplazar los `fill="rgba(15,17,26,0.9)"` y `fill="#ffffff"` hardcoded del disco central del `#colorWheelSvg` por `var(--back-color)` / `var(--text-primary)` / `var(--back-color4)` para que el centro de la rueda acompañe el tema claro/oscuro.

### Vista 8: `App/Views/Home/ExtendedPalettes/extendedPalettes.php`
- **Estado actual:** Sección `.extended-palettes-section` con teaser PRO y 3 bloques (Neutrales, Semánticos, Gradientes). Usa `text-muted`, `text-white`, `style="margin: 0;"`.
- **Migración planificada:**
  - `<section>`: `back1 border4 br14 p24 p-sml-16 mt24`.
  - `.extended-palettes-header`: `flex-row center-between wrap gap10 pb16 border-b-4`; `h2` y `p` con `m0`, `texto`, `textc`.
  - `.pro-teaser-banner`: `border7 border-dashed br12 p16 flex-row center-between wrap gap14` con fondo suave derivado de `color-mix(in srgb, var(--back-color6) 14%, transparent)`.
  - `.extended-block-header`: `flex-row baseline-between wrap gap10 pb6 border-b-4`; títulos `texto bold600 x18 m0`, hints `textc x16`.
  - `.gradient-preview-card` (cromo inferior): `back2 border4 border4-hover br10`; título `texto bold600 x18`, texto CSS `textc font-mono x16 truncate`. *(El swatch del gradiente, los chips neutrales y las tarjetas semánticas son dinámicos).*

### Vista 9: `App/Views/Home/ImageExtractor/imageExtractor.php`
- **Estado actual:** Modal personalizado con `file-dropzone` (FormUI), clases fantasma (`justify-between`, `justify-end`, `items-center`, `flex-wrap`, `text-muted`), `style="display: none;"`.
- **Migración planificada:**
  - `.modal-card`: `back1 border4 br14`; `.modal-card-head`: `border-b-4 flex-row center-between pt18 pb18 pl22 pr22`; título `x24 bold800 texto m0`.
  - Reemplazar ghost classes por `flex-row center-between wrap`, `flex-row center-end wrap`, `textc`.
  - `file-dropzone` se armoniza automáticamente al actualizar `inputs.*` en `theme.json`!
  - `.image-canvas-wrap`: `border4 br12 overflow-hidden`. *(Los marcadores `.image-eyedropper-marker` y chips `.extracted-swatch-chip` permanecen dinámicos).*

### Vista 10: `App/Views/Home/CuratedGallery/curatedGallery.php`
- **Estado actual:** Modal con 6 botones de categoría y `#curatedGalleryGrid`; usa clase fantasma `flex-wrap`.
- **Migración planificada:**
  - Unificar chrome de modal (`back1 border4 br14`, cabecera `border-b-4`, `texto`).
  - Filtros de categoría: `flex-row center-start wrap gap8`; tabs con estilo compartido de `.view-mode-tab` (`back2 border4 textc br8` / `.is-active` → `back6 textw`).
  - En `colorStudioUi.js`: tarjetas `.curated-palette-card` → `back2 border4 border4-hover br12`, título `texto bold600`, categoría `textc`, estados vacíos con `pt20 pb20 text-center textc`. *(La barra `.curated-swatches-bar` es dinámica).*

### Vista 11: `App/Views/Home/Footer/footer.php`
- **Estado actual:** Ya usa `container p20 flex-row flex-column-sml top-around gap20` (buena base JIT!), pero mezcla `.coloristia-footer` (fondo hardcoded `rgba(10, 11, 16, 0.5)`), `text-muted` (fantasma), conflicto `w50 w-fit` (L24) y `style="line-height: 1.6; max-width: 420px; margin: 0;"`.
- **Migración planificada:**
  - `<footer>`: `back2 border-t-4 w100 mt48 pt40 pb40` (elimina `rgba(10,11,16,0.5)`).
  - Contenedor interno: `container container-xl-mid container-sml p20`.
  - Reemplazar `textw` en marca/enlaces por `texto` (para soportar modo claro), `text-muted` → `textc`, `w50 w-fit` → solo `w-fit`, y estilo inline en `<p>` por `m0 wpx-max420 line-h16`.

### Vista 12: `App/Views/Home/Modals/modals.php`
- **Estado actual:** 6 modales (`#projectsModal`, `#loginModal`, `#registerModal`, `#exportModal`, `#premiumTeaserModal`, `#adminRolesModal`). Usa clases fantasma (`py20`, `items-center`, `justify-between`, `justify-end`, `flex-wrap`, `text-muted`, `text-white`, `btn-link`, `export-scope-wrap`), estilos inline en botones de cambio de modal (`background:none; border:none; ...`), SVG inline de copiar y `.code-preview-container` hardcoded (`#090d16`, `#f1f5f9`).
- **Migración planificada:**
  - Todos los `.modal-card`: `back1 border4 br14`, cabecera `border-b-4`, títulos `x24 bold800 texto m0`, botón cerrar `textc back-none border-none pointer x24`.
  - Reemplazar `py20` → `pt20 pb20`, `text-white` → `texto`, `text-muted` → `textc`, `items-center justify-between flex-wrap` → `center-between wrap`, `justify-end` → `center-end`.
  - Botones de texto (`#switchToRegisterBtn`, `#switchToLoginBtn`): eliminar `style="..."` y usar `back-none border-none pointer underline color7`.
  - Modal de Exportación: `.export-controls-bar` → `border-b-4 pb12 mb14 flex-row center-between wrap gap12`; `.code-preview-container` → `back8 border4 br8 overflow-hidden`; `.code-preview-pre` → `texto font-mono x16 p16 m0`; reemplazar `style="white-space: nowrap;"` por `nowrap` y SVG inline por `svg("copy", "ico")` si disponible.
  - Modal de Beneficios PRO: `.pro-benefits-list` → `textc x18 flex-column gap8 m0 pl20`; eliminar `style="align-self: flex-start; margin-left: 0;"` usando `ml0`.
  - **Campos de contraseña (`#loginPassword` y `#registerPassword`):** **migrar al widget nativo `passwordInput.js`** (`class="password-input"`, y `data-strength="true"` en `#registerPassword`), registrándolo en `jsConfig.json`.
  - **Botón de copiar código (`#copyExportCodeBtn`):** **migrar al módulo nativo `copyToClipboard.js`** + `svg("copy", "ico")` cuando el icono esté disponible.

### Vista 13: `App/errorViews/HandlerError.php`
- **Estado actual:** Ya usa `container-xl h-dvh flex-column center-center` y clases JIT (`back8`, `color2`, `color3`, `w50 w-mid-90 w-sml-100`), pero contiene 3 clases fantasma (`flex-between-column`, `no-indent`, `back-card`), estilos inline (`font-family: monospace;`, `margin: 0; padding-left: 20px;`) y `back8` caía en fallback `#d3d3d3` porque `_configTheme.css` solo tenía 3 colores.
- **Migración planificada:**
  - Al definir el slot 8 (`--back-color8`) en `theme.json`, `back8` funcionará nativamente y armonizado con Coloristia (y la tarjeta principal puede usar `back1 border4 br14` o mantener `back8`).
  - Reemplazar `flex-between-column` → `flex-column between-stretch`, quitar `no-indent` y `back-card` (usar `back2 border-danger` o `back2 border4`), cambiar `style="font-family: monospace;"` → `font-mono` y `style="margin: 0; padding-left: 20px;"` → `m0 pl20`.
  - Cambiar `color2`/`color3` en los textos de error por `texto` y `textc` (ya que `color2`/`color3` serán colores de superficie de tarjeta/input, no de texto!).

### Plantillas Inyectadas por JS (`App/Public/Js/*.js` + `jsConfig.json`)
> **Importante:** `JitCssModule` escanea todos los archivos `.js` de `App/` (excluyendo `App/Public/Min/`), por lo que todas las clases JIT escritas en literales de plantilla JS se compilan automáticamente al ejecutar `frame min`.

- **`colorMath.js`:** Corregir `updateAmbientLighting(hex)` (L728–786) eliminando la mutación rota de `--color-bg-*`, `--color-border*`, `--color-primary-brand*` y dejando únicamente la actualización limpia de `--ambient-primary`, `--ambient-secondary`, `--ambient-tertiary`.
- **`coloristia.js`:**
  - `renderHeroSeed` (L108–153): `items-center justify-center` → `center-center`; quitar clase indefinida `hero-user-palette-item`.
  - `renderHarmonies` (L366–415): añadir `back2 border4 border4-hover br14` en `.harmony-column` y `texto` en `.harmony-title`.
  - `renderProjectsList` (L948–1068): definir/reemplazar `.project-item` y `.project-item-active` con `back2 border4 br10 p12 flex-row center-between gap14` (y `border6` si activo); reemplazar `py30` → `pt30 pb30`, `text-secondary` → `textc`, `text-inactive` → `inactive`, `text-white` → `texto`, `items-center justify-between` → `center-between`, `flex-wrap` → `wrap`, `font-truncate` → `truncate`.
  - `floatingScroll` (L1906, L1908) y `jsConfig.json` (L31): cambiar `"var(--color-primary-brand, ...)"` por `"var(--back-color6, #A33236)"`.
- **`colorCombiner.js`:** En `renderMultiSeedTrack` (L298–360): `text-muted` → `textc`; `.hero-multi-seed-item` usar `back2 border4 br14 p16` (y `border6` / `border7` en `.is-active-seed`); `.hero-add-seed-wrap` usar `border4 border-dashed br14`.
- **`colorViews.js`:** En `renderColorWheelView` (L263–279): usar CSS variables de `_configTheme.css` en el centro del SVG y cambiar `text-muted` → `textc` en `.wheel-angle-deg`. En `renderWcagMatrixAndVisionView`: cambiar `text-muted` → `textc`; en `renderUiMockupView`: cambiar `items-center flex-wrap` → `center-start wrap`.
- **`colorStudioUi.js`:** Reemplazar `py20` → `pt20 pb20`, `text-muted` → `textc`, `text-white` → `texto`, `items-center` → `center-start`, `flex-wrap` → `wrap`; aplicar `back2 border4 br12` a tarjetas curadas y filas de admin roles.
- **`colorState.js`:** Corregir `.modal-open` (añadir `body.modal-open { overflow: hidden; }` si se mantiene modal custom, o migrar a `modal.js`) y cambiar `animate-fade-in` → `fade-in` (clase oficial de `AnimationRule`).
- **`jsConfig.json`:** Registrar e inicializar los módulos nativos adoptados (`stepperInput.js`, `passwordInput.js`, `accordion.js` / `copyToClipboard.js` según aplique en Fase 3–4), auditar si `modal.js` se adopta o se retira si se mantiene el gestor programático, actualizar el color de `floatingScroll` a `"var(--back-color6, #A33236)"`, y dejar preparada la entrada `"darkMode"` para la etapa siguiente de Modo Claro/Oscuro.

---

## 6. Estrategia de Limpieza de `App/Public/Css/theme.css`

Meta: reducir `theme.css` (~3.251 líneas) eliminando todo lo cubierto por `_configTheme.css`, `Resources/Css/` y JIT, dejando solo reglas estructurales compuestas y estilos específicos del dominio cromático:

1. **Eliminar por completo de `theme.css`:**
   - Bloque `:root { --fs-*, --color-* }` (L7–26) → migrado a `theme.json` / `_configTheme.css`.
   - `.bold600`, `.bold800` (L28–34) → nativos de `FontRule`.
   - Override `body { background-color: ... !important; color: ... !important; font-family; font-size; ... }` (L36–46) → nativo de `_config-normalize.css` + `_configTheme.css`.
   - `.coloristia-container` (L72–78, L2076–2079) → reemplazado por `container container-xl-mid container-sml`.
   - `.coloristia-nav` y `.nav-actions` overrides `!important` de flex (L81–90, L115–119) → reemplazados por `flex-row center-between`.
   - Clases redundantes `.btn-my-palettes` y `.btn-export` (idénticas a `.btn-outline.btn-sm`), `.font-truncate` (`truncate`), `.text-base`/`.text-sm`/`.text-xs` hacks.
   - Todo color hexadecimal hardcoded de cromo (`#ffffff`, `#11131a`, `#1e2235`, `#090d16`, `#24283b`, `#15803d`, `#dc2626`, `#ef4444`, `#10b981`, `#f59e0b`, `rgba(255,255,255,0.0X)` de tarjetas/bordes) → reemplazado por clases JIT (`back*`, `border*`, `texto`, `textc`, `inactive`) o `var(--back-color*)` / `var(--text-*)` / `var(--success|caution|danger)` / `color-mix(...)`.
2. **Conservar y refactorizar (consumiendo únicamente variables de `_configTheme.css`):**
   - `.seed-workspace-grid` (grid asimétrico `minmax(360px, 430px) 1fr` + reordenamiento en `<=1040px`).
   - `.hero-seed-container` (`border-radius: 14px; overflow: visible;` para que el popover no se recorte).
   - `.harmonies-grid` (`repeat(auto-fit, minmax(220px, 1fr))` y comportamiento móvil `.is-mobile-visible` / `.desktop-hidden`).
   - `.color-card` (hover swap entre `.color-value`, `.copy-hint` y `.card-wcag-badge` + `@keyframes cardAppear` / `cardCopiedPop`).
   - `.custom-picker-popover` y sus capas 2D/sliders HSV+OKLCH + `@keyframes pickerPopIn`.
   - `.modal` / `.modal.is-active` / `.modal-backdrop` + `body.modal-open { overflow: hidden; }`.
   - `.toast-container` / `.toast` (fallback si `window.toast` no está activo).
   - Componentes de dominio de Fase 4–6: `.palette-strip-card`, `.wheel-studio-layout`, `.ui-mockup-canvas`, `.wcag-matrix-table`, `.vision-compare-card`, `.image-eyedropper-marker`, `.ambient-glow-*`.

---

## 7. Hoja de Ruta de Ejecución Paso a Paso (Con Checkpoints de `/compact`)

> **Control de contexto:** Al concluir cada fase, actualizar la **Bitácora (Sección 8)**, ejecutar los comandos de verificación indicados y avisar al usuario para ejecutar `/compact` antes de comenzar la fase siguiente.

### Fase 0 — Línea Base Previa a Ejecución
- [x] Decisiones de la Sección 2 confirmadas por el usuario (`--body` controla fondo dejando solo `.ambient-glow-*`; ancho gobernado por `--width-window` de `_configTheme.css`; migración completa a widgets nativos del framework).
- [x] Verificar estado limpio de `git status` y ejecutar `frame test` inicial como línea base antes de comenzar Fase 1.

### Fase 1 — Configuración de `theme.json`, `_configTheme.css` y Tokens `FormUiModule`
- [x] Actualizar `App/Config/theme.json` con:
  - `layout` (`widthWindow`, `fontSize: "18px"`, `font`, `mediaQueries`).
  - `dark` (`auto: false`, `body`, `text.{primary,secondary,inactive}`, 8 slots `colors[]`).
  - `light` (`body`, `text.{primary,secondary,inactive}`, 8 slots `colors[]` preparados para el futuro modo claro).
  - `status` (`success`, `caution`, `danger` + hovers).
  - `inputs` (`FormUiModule` apuntando a `back1`/`back2`/`back3`/`back4`/`back6`/`texto`/`textc`/`text-inactive`).
- [x] Compilar ejecutando `frame theme:build --force` y verificar el archivo generado `App/Public/Css/_configTheme.css`.
- [x] Ejecutar `frame cache:clear`, `frame min` y `frame test` (13/13 OK); pendiente revisión visual manual en `/_frame/studio` al cierre integral.
- [x] **Registrar en Bitácora.**

### Fase 2 — Contenedor Oficial del Sitio y Vistas de Cabecera, Controles y Pie
- [x] Migrar `App/Views/Home/home.php` (`.coloristia-container` → `container container-xl-mid container-sml ...`).
- [x] Migrar `App/Views/Home/NavBar/navBar.php` (flex JIT, `texto`/`textc`, `border-b-4`, eliminar inline styles y ghost classes).
- [x] Migrar `App/Views/Home/ControlsBar/controlsBar.php` (`back1 border4 br14`, unificar botones, reemplazar ghost classes, `svg("code-solid", "ico")`).
- [x] Migrar `App/Views/Home/SeedControls/seedControls.php` (`back1 border4 br14`, `back3 border4` en selects/icon-btn, **stepper `- 15 +` migrado a `stepperInput.js` nativo** + listener/sync en `coloristia.js` y registro en `jsConfig.json`, `texto`/`textc`, quitar `has-engine` e `icon-xs`, `svg("trash", "ico")`).
- [x] Migrar `App/Views/Home/Footer/footer.php` (`back2 border-t-4`, `container container-xl-mid container-sml`, corregir `w50 w-fit`, `text-muted` → `textc`, `textw` → `texto`).
- [x] Ejecutar `frame cache:clear`, `frame min` y `frame test` (13/13 OK).
- [x] **Registrar en Bitácora.**

### Fase 3 — Escenario de Semillas, Armonías, Modos de Vista y Paletas Extendidas
- [x] Migrar `App/Views/Home/HeroSeed/heroSeed.php` (`back1 border4`, cromo del popover con `back1`/`back3`/`border4`, ghost classes → JIT; conservar swatches/sliders dinámicos).
- [x] Migrar `App/Views/Home/Harmonies/harmonies.php` (`back1 border4 br14`, acordeón `back2 border4`, `.base-color-pill` legible con `back2 color7 border7`, switcher `back8 border4`, tabs `back6 textw`/`textc` sincronizados en `colorViews.js`, eliminar inline styles y ghost classes).
- [x] Migrar `App/Views/Home/ViewModes/viewModes.php` (JIT layout/typography, `m0`, `upper`, `nowrap`, `wpx-min240`, `texto`/`textc`).
- [x] Migrar `App/Views/Home/ExtendedPalettes/extendedPalettes.php` (`back1 border4 br14`, teaser PRO con tokens `border7 border-dashed`, `texto`/`textc`, `m0`).
- [x] Ejecutar `frame cache:clear`, `frame min` y `frame test` (13/13 OK).
- [x] **Registrar en Bitácora.**

### Fase 4 — Modales, Extractor de Imagen, Galería Curada y Vista de Errores
- [x] Migrar `App/Views/Home/Modals/modals.php` (6 modales con `back1 border4 br14`, `back8 border4` en code preview, `back3 border4 texto` en inputs, **`#loginPassword`/`#registerPassword` migrados a `passwordInput.js` nativo**, **copia de código migrada a `copyToClipboard.js` nativo**, eliminar inline styles y ghost classes, sincronizar `.export-tab-btn` en `colorExporters.js`).
- [x] Migrar `App/Views/Home/ImageExtractor/imageExtractor.php` (chrome modal + validar integración visual de `file-dropzone` con `--ui-*`).
- [x] Migrar `App/Views/Home/CuratedGallery/curatedGallery.php` (chrome modal + `wrap` + tabs unificados sincronizados en `colorStudioUi.js`).
- [x] Migrar `App/errorViews/HandlerError.php` (corregir `flex-between-column`, `no-indent`, `back-card`, inline styles, `color2`/`color3` → `texto`/`textc`, validar `back8`).
- [x] Ejecutar `frame cache:clear`, `frame min` y `frame test` (13/13 OK).
- [x] **Registrar en Bitácora.**

### Fase 5 — Plantillas JS, Saneamiento de `updateAmbientLighting` y Poda de `theme.css`
- [x] Refactorizar `updateAmbientLighting` en `App/Public/Js/colorMath.js` (arreglar bug y restringir únicamente a `--ambient-primary/secondary/tertiary`).
- [x] Actualizar clases en plantillas dinámicas de `coloristia.js`, `colorCombiner.js`, `colorViews.js`, `colorStudioUi.js`, `colorState.js` y `jsConfig.json` (eliminar ghost classes, aplicar `back*`/`border*`/`texto`/`textc`/`inactive`, actualizar `floatingScroll` a `var(--back-color6, #A33236)`).
- [x] Podar `App/Public/Css/theme.css`: eliminar bloque `:root` obsoleto, overrides de `body`, `.coloristia-container`, `.bold600`/`.bold800`, botones duplicados y hex hardcoded; refactorizar selectores restantes para consumir solo variables de `_configTheme.css` (`var(--back-color*)`, `var(--text-*)`, `var(--success|caution|danger)`).
- [x] Ejecutar `frame cache:clear`, `frame min` y comprobar que `App/Public/Css/jit-compiled.css` genera todas las clases nuevas sin errores (`css.min.css`: 168.71 KB).
- [x] **Registrar en Bitácora.**

### Fase 6 — Verificación Integral, Prueba en Theme Studio y Preparación Claro/Oscuro
- [x] Verificar con pruebas reales en **Theme Studio (`/_frame/studio`)** y navegador:
  - `--width-window` (`1500px`), `back1`–`back8`, `texto`/`textc`/`inactive`, `status` y tokens `FormUiModule` cargados correctamente en Theme Studio (`/_frame/studio`).
  - Widgets nativos verificados en vivo: `stepperInput.js` (`.ui-stepper` actualiza `15 → 14 → 15` y tarjetas `180 → 168 → 180`), `passwordInput.js` (`.ui-password-wrap` + toggle ojo + medidor de fortaleza `Fuerte`), `copyToClipboard.js` (`✓ Copiado`), acordeón `#paletteTextAccordionToggle` y 0 errores de consola.
  - Verificado en vivo que las paletas dinámicas (`.color-card`) NO se alteran al alternar Claro (`data-theme` ausente) vs Oscuro (`data-theme="dark"`).
- [x] Probar modo claro vs modo oscuro (`data-theme="dark"`) confirmando que toda la UI responde limpiamente antes del hito de activación oficial del conmutador Claro/Oscuro.
- [x] Ejecutar suite de verificación: `frame theme:build --force`, `frame cache:clear`, `frame min`, `frame test` (13/13 OK), `frame lang:check` (100% sincronizado), `frame security:audit` (0 patrones expuestos).
- [x] Cerrar la Bitácora final.

---

## 8. Bitácora de Trabajo

| # | Fecha | Fase | Resumen de Acciones y Decisiones | Archivos Involucrados | Comandos / Validación | Estado | `/compact` |
|---|---|---|---|---|---|---|---|
| 1 | 2026-12-07 | Planificación | Auditoría integral de `ThemeModule.php`, `JitCssModule.php`, las 13 reglas de `LibraryCssJit/`, CSS base del framework, `theme.json`, `_configTheme.css`, `theme.css` (3.251 líneas), las 13 vistas y los 8 módulos JS. Se diseñó el mapa de 8 slots de color + tokens `FormUiModule` + tabla de equivalencias JIT + plan por 6 fases. Sin código modificado aún. | `PLAN_MIGRACION_THEME_JIT.md` (creado) | Lectura y auditoría estática completa | Completado | — |
| 2 | 2026-12-07 | Fase 0 (Decisiones) | Usuario confirmó las 3 decisiones: (1) `--body` controla el fondo general dejando solo `.ambient-glow-*` en `theme.css`; (2) ancho oficial vía `--width-window` de `_configTheme.css` (`container container-xl-mid container-sml`); (3) migración completa a widgets nativos del framework (`stepperInput.js`, `passwordInput.js`, `accordion.js`, `copyToClipboard.js`, etc.). Plan actualizado para ejecución en nueva ventana de contexto. | `PLAN_MIGRACION_THEME_JIT.md` (actualizado) | Revisión de decisiones aprobadas (sin código) | Completado | Listo para nueva ventana |
| 3 | 2026-12-07 | Fase 0 (Base) | Verificado `git status` limpio y línea base de pruebas (`frame test`: 13/13 OK). | — | `git status`, `frame test` | Completado | — |
| 4 | 2026-12-07 | Fase 1 | Configurado `App/Config/theme.json` (8 slots `light`/`dark`, `dark.auto: false`, `status`, `inputs` `FormUiModule`) y compilado `_configTheme.css`. Nota: ejecutar siempre `frame cache:clear` antes de `frame min` para regenerar `Cache/assets-manifest.php`. | `App/Config/theme.json`, `App/Public/Css/_configTheme.css` | `frame theme:build --force`, `frame cache:clear`, `frame min`, `frame test` (13/13 OK) | Completado | Listo |
| 5 | 2026-12-07 | Fase 2 | Migrado contenedor oficial (`container container-xl-mid container-sml`) y vistas `home.php`, `navBar.php`, `controlsBar.php`, `seedControls.php` (con `stepperInput.js` nativo, `syncVariationsStepper()` y `.hidden` en `#clearPinnedBtn`) y `footer.php`. | `App/Views/Home/{home,NavBar/navBar,ControlsBar/controlsBar,SeedControls/seedControls,Footer/footer}.php`, `jsConfig.json`, `App/Public/Js/coloristia.js` | `frame cache:clear`, `frame min`, `frame test` (13/13 OK) | Completado | Listo |
| 6 | 2026-12-07 | Fase 3 | Migradas `heroSeed.php`, `harmonies.php` (con sincronización de tabs activos en `colorViews.js`), `viewModes.php` y `extendedPalettes.php` a tokens del tema y clases JIT. | `App/Views/Home/{HeroSeed/heroSeed,Harmonies/harmonies,ViewModes/viewModes,ExtendedPalettes/extendedPalettes}.php`, `App/Public/Js/colorViews.js` | `frame cache:clear`, `frame min`, `frame test` (13/13 OK) | Completado | Listo |
| 7 | 2026-12-07 | Fase 4 | Migradas `modals.php` (con `passwordInput.js` y `copyToClipboard.js` nativos), `imageExtractor.php`, `curatedGallery.php` y `HandlerError.php` + sync de tabs en `colorExporters.js` y `colorStudioUi.js`. | `App/Views/Home/{Modals/modals,ImageExtractor/imageExtractor,CuratedGallery/curatedGallery}.php`, `App/errorViews/HandlerError.php`, `jsConfig.json`, `App/Public/Js/{coloristia,colorExporters,colorStudioUi}.js` | `frame cache:clear`, `frame min`, `frame test` (13/13 OK) | Completado | Listo |
| 8 | 2026-12-07 | Fase 5 | Corregido `updateAmbientLighting()` en `colorMath.js` (solo `--ambient-*`), eliminadas ghost classes en todos los módulos JS, `floatingScroll` actualizado a `--back-color6` y `theme.css` podado de 3.251 a ~1.080 líneas (`css.min.css` bajó de 181.54 KB a 168.71 KB). | `App/Public/Js/{colorMath,coloristia,colorCombiner,colorViews,colorStudioUi,colorState}.js`, `jsConfig.json`, `App/Public/Css/theme.css` | `frame cache:clear`, `frame min`, `frame test` (13/13 OK) | Completado | Listo |
| 9 | 2026-12-07 | Fase 6 | Resuelta colisión de `copyToClipboard` renombrando helper propio a `copyColorText()` en 5 archivos JS (`js.min.js` 0 errores en navegador). Verificados `stepperInput.js`, `passwordInput.js`, `copyToClipboard.js`, acordeón, modales, Theme Studio (`/_frame/studio`) y conmutación Claro/Oscuro en vivo sin alterar swatches dinámicos. Suite CLI completa en verde. | `App/Public/Js/{colorState,colorCombiner,colorImageExtractor,coloristia,colorViews}.js`, `PLAN_MIGRACION_THEME_JIT.md` | `frame theme:build --force`, `frame cache:clear`, `frame min`, `frame test` (13/13 OK), `frame lang:check` (OK), `frame security:audit` (OK), Browser E2E | Completado | Cierre final |
