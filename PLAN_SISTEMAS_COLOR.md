# Plan de Trabajo: Separación en Dos Estudios de Color (Estudio de Paletas y Estudio Multi-Semilla)

> [!IMPORTANT]
> **Alcance:** Reorganizar Coloristia en **dos estudios exclusivos a pantalla completa** (*Estudio de Paletas* y *Estudio Multi-Semilla*), desacoplando sus fuentes de verdad, adaptando las vistas compartidas y rediseñando el exportador para reflejar fielmente el estudio activo.
> **Este documento es la única guía de ejecución.** El agente ejecutor debe ceñirse estrictamente a estas fases, archivos y contratos sin inventar módulos, rutas ni estilos fuera de lo especificado.

---

## 1. Reglas Obligatorias de Ejecución (Framework-First)

1. **Prioridad absoluta a `vendor/eber/framework` (PROHIBIDO editar `vendor/`):**
   - **Acordeones:** Usar el módulo nativo `accordion.js` (`.accordion`, `.accordion-item`, `.accordion-header`, `.accordion-content.hidden`, `window.accordion()`) habilitándolo en [jsConfig.json](file:///c:/Users/eber/Proyectos/coloristia/jsConfig.json). **No crear JS manual de acordeón.**
   - **Pestañas (si aplica a tabs declarativos):** Usar `tabs.js` (`.tabs`, `.tabs-nav`, `.tab-btn`, `.tab-content`, evento `fme:tabChanged`) habilitándolo en [jsConfig.json](file:///c:/Users/eber/Proyectos/coloristia/jsConfig.json) o mantener la API explícita del switcher sincronizada con `tabs.js`.
   - **Módulos JS ya activos a reutilizar:** `modal.js`, `sortableContent.js`, `fileDropzone.js`, `tagsInput.js`, `stepperInput.js`, `copyToClipboard.js`, `notification.js`, `http.js`, `lang.js`, `floatingScroll.js`.
   - **PHP MVC estricto:** Toda nueva sección HTML en `App/Views/Home/<Parte>/<parte>.php`, invocada desde el orquestador [home.php](file:///c:/Users/eber/Proyectos/coloristia/App/Views/Home/home.php) con `_part("Home.<parte>", $data)`. Textos de UI traducibles en [es/coloristia.php](file:///c:/Users/eber/Proyectos/coloristia/App/Lang/es/coloristia.php) y [en/coloristia.php](file:///c:/Users/eber/Proyectos/coloristia/App/Lang/en/coloristia.php) usando `__('coloristia.*')`.
2. **Reglas de CSS (`_configTheme.css` + JIT primero):**
   - Respetar todos los tokens existentes de [_configTheme.css](file:///c:/Users/eber/Proyectos/coloristia/App/Public/Css/_configTheme.css) (`--body`, `--text-primary`, `--text-secondary`, `--text-inactive`, `--back-color`..`--back-color8`, `--success`, `--caution`, `--danger`, `--ui-*`). **Nunca sobrescribir ni duplicar variables de `_configTheme.css` en `theme.css`.**
   - Maquetar primero con **clases JIT** (`flex-row`, `flex-column`, `center-between`, `center-start`, `wrap`, `gap6..24`, `p12..24`, `pt*`, `pb*`, `mt*`, `mb*`, `br8..14`, `back1..8`, `border4`, `border-b-4`, `border-t-4`, `texto`, `textc`, `textw`, `bold600`, `bold800`, `x16`, `x18`, `x24`, `w100`, `hidden`, `pointer`).
   - Escribir en [theme.css](file:///c:/Users/eber/Proyectos/coloristia/App/Public/Css/theme.css) **únicamente** estilos estructurales o de estado que no existan como utilidad JIT.
   - Ejecutar `composer min-script` (o `frame min`) al cerrar fases con cambios de vistas/JS/CSS para regenerar `App/Public/Css/jit-compiled.css` y `App/Public/Min/*`.
3. **Gestión de contexto y Bitácora:**
   - Actualizar la **Sección 4 (Bitácora de Avance)** al finalizar cada fase.
   - Vigilar la ventana de contexto: si tras completar una fase el consumo se acerca al límite, **detenerse al cierre de esa fase**, actualizar la bitácora y pedir al usuario ejecutar `/compact` antes de continuar con la siguiente fase.

---

## 2. Decisiones Cerradas de Producto (Especificación Inmutable)

| Aspecto | Decisión aprobada |
|---|---|
| **Arquitectura de Layout** | **Opción B:** Dos estudios exclusivos a pantalla completa con Conmutador de Primer Nivel. |
| **Pantalla inicial** | Entra directo a **Estudio de Paletas** (1 semilla) con el conmutador superior visible para pasar a **Estudio Multi-Semilla** en 1 clic. |
| **Nombres en interfaz** | **`Estudio de Paletas`** (1 semilla) y **`Estudio Multi-Semilla`** (2–6 semillas). |
| **Puente entre estudios** | **Bidireccional:**<br>• En *Estudio de Paletas*: botón *"Llevar armonía a Multi-Semilla"* (extrae 2–3 anclas reales de la armonía activa y cambia a *Estudio Multi-Semilla*).<br>• En *Estudio Multi-Semilla*: botón *"Explorar armonías de esta semilla"* (abre la semilla en foco dentro de *Estudio de Paletas*). |
| **Rueda Cromática SVG** | **Exclusiva de Estudio de Paletas.** Oculta/no disponible en *Estudio Multi-Semilla*. |
| **Neutrales Tintados (50–950) y Semánticos en Multi-Semilla** | **Fijados siempre a la Semilla 1 (`seeds[0]`, Primario).** Editar S2..S6 nunca altera el tinte de neutrales ni semánticos. |
| **Tarjeta "Colores de Texto y Fondo"** | Presente en **ambos estudios** (usando `accordion.js` del framework):<br>• *Estudio de Paletas*: calcula `body`, `text-primary`, `text-secondary` y contraste WCAG a partir de la armonía activa (y modo claro/oscuro).<br>• *Estudio Multi-Semilla*: calcula `body`, `text-primary`, `text-secondary` y contraste WCAG sobre los neutrales de la Semilla 1 + contraste sobre las semillas activas. |
| **Escalas 50–950 por rol en Multi-Semilla** | **Opcionales y ocultas dentro de un acordeón nativo (`.accordion`) colapsado por defecto**, tanto en la vista del Compositor Multi-Semilla como en las opciones del Modal de Exportación, para mantener el foco en la paleta principal / rol primario. |
| **Contenido obligatorio en Exportación** | En **ambos estudios** (CSS, Tailwind v3, Tailwind v4, SCSS, JSON, Figma DTCG, SVG, PNG):<br>1. **Colores de la variante activa** (6 a 20 variaciones).<br>2. **Color de `body`** (fondo base del sistema).<br>3. **Color primario de texto** (`text-primary`).<br>4. **Color secundario de texto** (`text-secondary`).<br>5. **Colores semánticos:** `success`, `warning`, `danger` (+ `info` si aplica).<br>6. En Multi-Semilla: alcance contextual (`Sistema UI 60–30–10`, `Puente Perceptual`, `Armonización Cruzada`, `Semillas Base`) + **acordeón opcional** para activar/incluir escalas `50–950` por rol y neutrales `50–950`. |

---

## 3. Fases de Implementación

### Fase 0 — Recursos del Framework, i18n y Modelo de Estado Aislado
**Objetivo:** Preparar la base sin romper la UI actual: habilitar `accordion.js` (y `tabs.js` si se usa en paneles declarativos), añadir textos i18n, separar el estado de ambos estudios y crear las funciones matemáticas de contrato (`computeSystemSurfaceAndTextTokens`, `generateMultiSeedGradients`, `generateSeedRoleScale`, `extractHarmonyAnchorHexes`).

- **Archivos a modificar:**
  1. [jsConfig.json](file:///c:/Users/eber/Proyectos/coloristia/jsConfig.json): agregar `"accordion.js"` (y `"tabs.js"`) en `priority` y `functions.defer`.
  2. [App/Lang/es/coloristia.php](file:///c:/Users/eber/Proyectos/coloristia/App/Lang/es/coloristia.php) y [App/Lang/en/coloristia.php](file:///c:/Users/eber/Proyectos/coloristia/App/Lang/en/coloristia.php): añadir claves para `Estudio de Paletas`, `Estudio Multi-Semilla`, botones puente, roles de texto/body (`body`, `text_primary`, `text_secondary`), acordeón de escalas `50–950` y alcances de exportación Multi-Semilla.
  3. [App/Public/Js/colorMath.js](file:///c:/Users/eber/Proyectos/coloristia/App/Public/Js/colorMath.js):
     - Añadir `computeSystemSurfaceAndTextTokens(anchorHex, paletteColors, mode)` → retorna `{ light: { body, surface, textPrimary, textSecondary, ratios }, dark: { body, surface, textPrimary, textSecondary, ratios } }` garantizando contraste WCAG AA/AAA y coherencia con la paleta/neutrales.
     - Añadir `generateMultiSeedGradients(seeds, engine)` → genera gradientes CSS interpolando directamente las semillas activas (`S1 → S2 → S3...`).
     - Añadir `generateSeedRoleScale(seedHex, engine)` → genera escala `50–950` (11 pasos) para cualquier rol cuando el usuario abre/activa el acordeón opcional.
     - Añadir `extractHarmonyAnchorHexes(seedHex, harmonyKey, engine, maxCount)` → extrae 2–3 anclas reales de una armonía para el botón puente hacia Multi-Semilla y para roles del UI Mockup en Estudio de Paletas.
  4. [App/Public/Js/colorState.js](file:///c:/Users/eber/Proyectos/coloristia/App/Public/Js/colorState.js):
     - Añadir `state.activeWorkspace = "palettes"` (`"palettes"` | `"multi-seed"`).
     - Separar sub-estados persistentes:
       - `state.single = { hex, activeHarmony, selectedHarmonyFilter, viewMode, lockedSwatches }`
       - `state.multi = { seeds (mínimo 2), activeSeedIndex, activeStrategy ("roles"|"bridge"|"cross"), viewMode, lockedSwatches, includeRoleScalesInExport: false, includeNeutralsInExport: false }`
     - Mantener getters/sincronización limpia para no romper referencias mientras avanzan las fases 1–4.
     - Actualizar `saveWorkspaceToStorage()`, `loadWorkspaceFromStorage()`, `pushHistory()`, `applyHistorySnapshot()`, `serializeStateToUrl()` (`?ws=palettes|multi`) y `hydrateStateFromUrl()` (retrocompatible con URLs sin `ws`).
- **Criterio de verificación Fase 0:** Carga sin errores JS, `window.accordion` disponible tras `composer min-script`, estado se hidrata/serializa por estudio y URL retrocompatible funciona.

---

### Fase 1 — Vistas PHP Modulares y Conmutador de Estudios (Pantalla Completa)
**Objetivo:** Incorporar el conmutador de primer nivel (*Estudio de Paletas* vs *Estudio Multi-Semilla*), los controles contextuales por estudio y los acordeones nativos del framework con clases JIT y variables de `_configTheme.css`.

- **Archivos a crear/modificar:**
  1. **Nuevo parcial:** `App/Views/Home/WorkspaceSwitcher/workspaceSwitcher.php`
     - Conmutador superior a pantalla completa con dos botones claros: **Estudio de Paletas** (activo por defecto) y **Estudio Multi-Semilla**.
     - Subtítulo breve contextual y botón puente discreto de transferencia hacia el otro estudio.
  2. [App/Views/Home/home.php](file:///c:/Users/eber/Proyectos/coloristia/App/Views/Home/home.php):
     - Insertar `_part("Home.workspaceSwitcher", [...])` entre `navBar` y `controlsBar`, y añadir `data-workspace="palettes"` en `#coloristiaWrapper`.
  3. [App/Views/Home/HeroSeed/heroSeed.php](file:///c:/Users/eber/Proyectos/coloristia/App/Views/Home/HeroSeed/heroSeed.php):
     - Mantener `#heroSeedsTrack` y el picker; añadir contenedor de acción puente contextual (`#workspaceBridgeActionBar`) para:
       - En Paletas: *"Llevar armonía a Multi-Semilla →"*
       - En Multi-Semilla: *"Explorar armonías de esta semilla →"*
  4. [App/Views/Home/Harmonies/harmonies.php](file:///c:/Users/eber/Proyectos/coloristia/App/Views/Home/Harmonies/harmonies.php):
     - En la cabecera de trabajo: mostrar selector claro y siempre visible según estudio:
       - En *Estudio de Paletas*: **Selector de Armonía Activa** (`#activeHarmonySelect`, sincronizado con las 12 armonías, visible en todas las vistas del Estudio 1).
       - En *Estudio Multi-Semilla*: **Selector de Estrategia Activa** (`#activeMultiStrategySelect`: *Sistema UI 60–30–10*, *Puente Perceptual OKLCH*, *Armonización Cruzada Pro*).
     - Migrar `#paletteTextColorsCard` a la estructura nativa de `accordion.js` (`.accordion > .accordion-item > .accordion-header + .accordion-content.hidden`), añadiendo visualización de **Body (fondo)**, **Texto Primario** y **Texto Secundario** (con contraste WCAG) adaptable a ambos estudios.
     - En `#multiSeedComposerPanel`: añadir al final un **acordeón nativo `.accordion` colapsado por defecto** (`#multiSeedRoleScalesAccordion`) para mostrar opcionalmente las escalas `50–950` por rol (`Primario`, `Secundario`, `Acento`...) sin opacar el bloque principal.
     - En `#viewModesSwitcher`: etiquetar pestañas según estudio (`data-studio-scope="palettes|multi|both"`):
       - *Estudio de Paletas*: `Columnas`, `Tiras Interactivas`, `Rueda SVG`, `UI Mockup`, `WCAG & Daltonismo`.
       - *Estudio Multi-Semilla*: `Compositor`, `Tiras Interactivas`, `UI Mockup`, `WCAG & Daltonismo` (sin `Columnas` ni `Rueda SVG`).
  5. [App/Views/Home/Modals/modals.php](file:///c:/Users/eber/Proyectos/coloristia/App/Views/Home/Modals/modals.php):
     - En `#exportModal`: preparar el selector `#exportScopeSelect` para ser poblado dinámicamente según el estudio activo, y añadir un **acordeón nativo `.accordion` colapsado por defecto** (`#exportAdvancedOptionsAccordion`) para opciones adicionales en Multi-Semilla (activar escalas `50–950` por rol y escala neutral `50–950`).
  6. [App/Public/Css/theme.css](file:///c:/Users/eber/Proyectos/coloristia/App/Public/Css/theme.css):
     - Añadir solo las reglas mínimas no cubiertas por JIT (estados activos del Workspace Switcher, badge de columna activa en Estudio de Paletas y ajustes visuales de los acordeones nativos usando únicamente `var(--back-color*)`, `var(--text-*)`).
- **Criterio de verificación Fase 1:** HTML válido, 0 estilos inline innecesarios, 0 variables duplicadas de `_configTheme.css`, acordeones colapsados por defecto sin destello (`.hidden`).

---

### Fase 2 — Lógica de Conmutación de Estudios, HeroSeed y Compositor
**Objetivo:** Hacer que ambos estudios funcionen de forma 100% aislada en UI y estado, implementando los puentes bidireccionales y corrigiendo la aleatorización multi-semilla.

- **Archivos a modificar:**
  1. [App/Public/Js/colorCombiner.js](file:///c:/Users/eber/Proyectos/coloristia/App/Public/Js/colorCombiner.js):
     - `renderHeroTrackForWorkspace(seedsTrack)`:
       - En `palettes`: renderiza **1 sola esfera** (sin `+ Agregar`, sin borrar).
       - En `multi-seed`: garantiza mínimo **2 semillas** (si solo había 1, sugiere automáticamente la 2.ª armónica), muestra rol por esfera (`Primario`, `Secundario`, `Acento`, `Extra 4..6`), pin de bloqueo, botón eliminar solo si `seeds.length > 2` y botón `+ Agregar` hasta el límite del plan (3 Estándar / 6 Pro).
     - `renderCombinedPalettePanel()`:
       - Visible solo en `multi-seed` cuando la vista activa es `composer`.
       - Renderiza la estrategia activa destacada arriba + estrategias complementarias debajo.
       - Renderiza el contenido del acordeón opcional `#multiSeedRoleScalesAccordion` con las escalas `50–950` de cada semilla (`Primario`, `Secundario`, `Acento`...) sin expandirlo automáticamente.
     - `setActiveMultiStrategy(strategy)`: permite elegir explícitamente qué estrategia (`roles` | `bridge` | `cross`) alimenta Tiras, WCAG y Exportador.
     - `randomizeMultiSeeds()`: regenera todas las semillas **no bloqueadas** en `multi-seed`.
  2. [App/Public/Js/coloristia.js](file:///c:/Users/eber/Proyectos/coloristia/App/Public/Js/coloristia.js):
     - Implementar `setActiveWorkspace(workspace, options)`:
       - Actualiza `state.activeWorkspace`, `dataset.workspace`, clases del switcher, visibilidad de pestañas/controles exclusivos de cada estudio, texto del botón puente, sincroniza el picker y re-renderiza el estudio activo.
     - Implementar los dos puentes:
       - `transferHarmonyToMultiSeed()`: usa `extractHarmonyAnchorHexes()` sobre la armonía activa de Estudio 1, carga 2–3 semillas en `state.multi.seeds`, cambia a `multi-seed` y registra historial.
       - `exploreSeedInPalettes()`: toma el color de la semilla focalizada en `state.multi.seeds[activeSeedIndex]`, lo fija en `state.single.hex` y cambia a `palettes`.
     - Hacer `generateRandomColor()` consciente del estudio (`palettes` → 1 semilla; `multi-seed` → llama a `randomizeMultiSeeds()`).
     - Marcar visualmente la columna activa en `#harmoniesGrid` (`.is-harmony-selected`) en Estudio 1 al hacer clic en una columna o cambiar `#activeHarmonySelect`.
     - Inicializar `window.accordion()` en `initColoristia()` (eliminando el código manual de acordeón de `#paletteTextAccordionToggle`).
- **Criterio de verificación Fase 2:** Al cambiar entre ambos estudios, cada uno conserva su estado independiente, las herramientas exclusivas no se mezclan, y los puentes transfieren colores con 1 clic.

---

### Fase 3 — Contrato Unificado `ActiveColorSystem`, Vistas Compartidas y Sistema Extendido
**Objetivo:** Conectar Tiras, UI Mockup, Matriz WCAG/Daltonismo, Tarjeta Texto/Body y Paletas Extendidas a un contrato único limpio para eliminar todas las inconsistencias entre estudios.

- **Archivos a modificar:**
  1. [App/Public/Js/colorViews.js](file:///c:/Users/eber/Proyectos/coloristia/App/Public/Js/colorViews.js):
     - Crear `getActiveColorSystem(harmonyData)` (contrato normalizado):
       - **En `palettes`:**
         - `workspace: "palettes"`
         - `anchorHex`: `state.single.hex`
         - `roles`: `[seed, ancla2DeArmonia, ancla3DeArmonia]` (usando `extractHarmonyAnchorHexes`)
         - `colors`: colores de `harmonyData.harmonies[activeHarmony]` (6–20 variaciones) con bloqueos de `state.single.lockedSwatches`
         - `neutralsAnchorHex`: `state.single.hex`
         - `semantics`: `generateSemanticColors(state.single.hex)`
         - `surfaceText`: `computeSystemSurfaceAndTextTokens(state.single.hex, colors)`
       - **En `multi-seed`:**
         - `workspace: "multi-seed"`
         - `anchorHex`: `state.multi.seeds[0].hex` (**fijado siempre a la Semilla 1**)
         - `roles`: `state.multi.seeds` (orden fijo `S1..SN`, nunca cambia por clic de edición)
         - `colors`: `generateCombinedPalette(state.multi.seeds, state.multi.activeStrategy, state.variations, state.colorEngine).colors` (6–20 variaciones)
         - `neutralsAnchorHex`: `state.multi.seeds[0].hex` (**siempre Semilla 1**)
         - `semantics`: `generateSemanticColors(state.multi.seeds[0].hex)` (**siempre Semilla 1**)
         - `surfaceText`: `computeSystemSurfaceAndTextTokens(state.multi.seeds[0].hex, colors)`
     - Actualizar `setViewMode()` y `renderActiveViewMode()`:
       - En `palettes`: admite `columns | strips | wheel | mockup | matrix`.
       - En `multi-seed`: admite `composer | strips | mockup | matrix` (bloquea `wheel` y `columns`, redirigiendo a `composer` si venía de ahí).
     - Actualizar `renderUiMockupView(system)`:
       - En `palettes`: consume `system.roles` (colores de la **armonía seleccionada**), `system.surfaceText` (`body`, `textPrimary`, `textSecondary`) y `system.semantics`; al cambiar `#activeHarmonySelect`, el Mockup cambia en vivo inmediatamente.
       - En `multi-seed`: consume `system.roles` (todas las **semillas combinadas** `S1..SN`), neutrales/semánticos anclados a `S1` y gradiente multi-semilla.
     - Actualizar `renderStripsView(system)` y `renderWcagMatrixAndVisionView(system)`:
       - Ambos consumen `system.colors` (y en Multi-Semilla WCAG incluye prioritariamente las semillas base + tonos representativos de la estrategia activa).
  2. [App/Public/Js/coloristia.js](file:///c:/Users/eber/Proyectos/coloristia/App/Public/Js/coloristia.js):
     - Actualizar `renderTextColorsCard(system)`:
       - Funciona en **ambos estudios** mostrando claramente los tokens de **Body (Fondo)**, **Texto Primario**, **Texto Secundario** y ratios WCAG en superficies clara y oscura, sincronizados con el mismo cálculo que usará el Exportador.
     - Actualizar `renderExtendedPalettes(system)`:
       - Neutrales Tintados (50–950) y Semánticos siempre desde `system.neutralsAnchorHex` (**Semilla 1 fija en Multi-Semilla**).
       - Gradientes: en `palettes` usa `generateHarmonicGradients(seed, harmonyColors, engine)`; en `multi-seed` usa `generateMultiSeedGradients(seeds, engine)` y actualiza el título de la sección (*Gradientes Armónicos* vs *Gradientes Multi-Semilla*).
- **Criterio de verificación Fase 3:** En Multi-Semilla hacer clic en S2/S3 para editarla NO altera los neutrales/semánticos de abajo ni colapsa el Mockup; en Paletas cambiar la armonía activa actualiza al instante Mockup, Rueda, Tiras, WCAG, Texto/Body y Gradientes.

---

### Fase 4 — Exportador Contextual Completo (CSS, Tailwind v3/v4, SCSS, JSON, Figma, SVG, PNG)
**Objetivo:** Reescribir [colorExporters.js](file:///c:/Users/eber/Proyectos/coloristia/App/Public/Js/colorExporters.js) sobre el contrato `ActiveColorSystem` para que cada estudio exporte exactamente sus tokens reales.

- **Archivos a modificar:**
  1. [App/Public/Js/colorExporters.js](file:///c:/Users/eber/Proyectos/coloristia/App/Public/Js/colorExporters.js):
     - Poblar `#exportScopeSelect` dinámicamente al abrir el modal según `state.activeWorkspace`:
       - **En `palettes`:** Armonía activa (seleccionada por defecto), cada una de las 12 armonías, Todas las Armonías (12).
       - **En `multi-seed`:** Estrategia activa (`roles`: Sistema UI 60–30–10, `bridge`: Puente Perceptual OKLCH, `cross`: Armonización Cruzada Pro) y `seeds-only` (Semillas Base).
     - Mostrar el **acordeón opcional `#exportAdvancedOptionsAccordion` (colapsado por defecto)** en Multi-Semilla con checkboxes:
       - `[ ] Incluir escalas 50–950 por cada rol (Primary, Secondary, Accent...)` (desactivado por defecto para priorizar el primario y mantener salida limpia).
       - `[ ] Incluir escala de Neutrales Tintados (50–950)` (anclada a Semilla 1).
     - Garantizar en **todos los formatos de código (`css`, `tailwind`, `tailwind4`, `scss`, `json`, `figma`)** la salida completa y consistente de:
       1. **Colores de la variante activa** (6 a 20 variaciones exactas según `state.variations`).
       2. **Tokens base de interfaz:** `body` (fondo base), `text-primary` (texto primario) y `text-secondary` (texto secundario).
       3. **Tokens semánticos:** `success`, `warning`, `danger` (e `info`).
       4. *(Solo si el usuario lo activa en el acordeón en Multi-Semilla)*: escalas `50–950` por rol (`primary-50..950`, `secondary-50..950`, `accent-50..950`...) y/o neutrales `50–950`.
     - Actualizar `generatePaletteSvgString()` y `downloadPalettePngCard()` para mostrar correctamente los metadatos, variaciones y roles del estudio activo (en Multi-Semilla etiqueta `60% Primario`, `30% Secundario`, `10% Acento`, etc., más la paleta combinada).
  2. [App/Public/Js/coloristia.js](file:///c:/Users/eber/Proyectos/coloristia/App/Public/Js/coloristia.js):
     - Conectar `#openExportModalBtn` para abrir el modal con el alcance por defecto del estudio activo (armonía activa en Paletas; estrategia activa en Multi-Semilla), y conectar el botón `#downloadExportPngBtn` al payload del estudio activo.
- **Criterio de verificación Fase 4:** Exportar desde Paletas y desde Multi-Semilla en los 7 formatos + PNG verifica presencia de las 6–20 variaciones, `body`, `text-primary`, `text-secondary`, `success`, `warning`, `danger`, y la opción en acordeón de escalas `50–950` por rol en Multi-Semilla.

---

### Fase 5 — Integración Transversal, Compilación JIT/Min y Pruebas
**Objetivo:** Alinear Proyectos guardados, Extractor de Imagen, Galería Curada, compilar assets del framework y validar todo el flujo.

- **Archivos a modificar/verificar:**
  1. [App/Public/Js/coloristia.js](file:///c:/Users/eber/Proyectos/coloristia/App/Public/Js/coloristia.js):
     - `saveCurrentProject()`: guarda desde el estudio activo (`combine_mode = "single"` + 1 semilla en Paletas; `combine_mode = activeStrategy` + 2–6 semillas en Multi-Semilla).
     - `renderProjectsList()`: muestra badge de tipo (`Paleta` vs `Multi-Semilla · N seeds`) y al pulsar **Cargar** cambia automáticamente al estudio correcto (`setActiveWorkspace`) restaurando semillas/armonía/estrategia.
  2. [App/Public/Js/colorImageExtractor.js](file:///c:/Users/eber/Proyectos/coloristia/App/Public/Js/colorImageExtractor.js):
     - Botón *"Usar color activo"* → aplica a `Estudio de Paletas` y activa ese estudio.
     - Botón *"Aplicar como multi-semilla"* → carga 2–6 muestras en `Estudio Multi-Semilla` y activa ese estudio.
  3. [App/Public/Js/colorStudioUi.js](file:///c:/Users/eber/Proyectos/coloristia/App/Public/Js/colorStudioUi.js):
     - En `loadCuratedGallery()`: aplicar una paleta curada de 2+ colores activa `Estudio Multi-Semilla`; si tiene 1 color (o el usuario elige usar solo el color base), activa `Estudio de Paletas`.
  4. **Compilación y tests del proyecto:**
     - Ejecutar `composer min-script` (regenera `App/Public/Css/jit-compiled.css` y `App/Public/Min/*`).
     - Ejecutar `composer test` (o `php vendor/bin/frame test`) para confirmar que las pruebas PHP en `tests/Unit/` y `tests/Feature/` siguen pasando en verde.
     - Verificar sintaxis JS y flujo completo en ambos estudios (`Paletas` vs `Multi-Semilla`, 6 y 20 variaciones, Mockup, Rueda, WCAG, Texto/Body, Acordeón 50–950 y Exportación en todos los formatos).

---

## 4. Bitácora de Avance (Persistencia entre `/compact`)

> [!NOTE]
> Esta tabla se actualiza al terminar cada fase. Si la conversación necesita ejecutar `/compact`, bastará leer este archivo para retomar exactamente en la siguiente fase pendiente sin perder contexto.

| Fase | Estado | Fecha | Archivos modificados | Notas / Decisiones / Próximo paso |
|---|---|---|---|---|
| **Planificación** | Completada | 2026-12-08 | [PLAN_SISTEMAS_COLOR.md](file:///c:/Users/eber/Proyectos/coloristia/PLAN_SISTEMAS_COLOR.md) | Plan escrito en raíz del proyecto con decisiones cerradas. Iniciando Fase 0. |
| **Fase 0** — Framework, i18n, Math y Estado | Completada | 2026-12-08 | `jsConfig.json`, `App/Lang/es/coloristia.php`, `App/Lang/en/coloristia.php`, `App/Public/Js/colorMath.js`, `App/Public/Js/colorState.js` | Habilitado `accordion.js` nativo, añadidos diccionarios ES/EN, agregadas `computeSystemSurfaceAndTextTokens`, `generateMultiSeedGradients`, `generateSeedRoleScale`, `extractHarmonyAnchorHexes` y aislado `state.activeWorkspace` + `state.single` / `state.multi`. |
| **Fase 1** — Vistas PHP y WorkspaceSwitcher | Completada | 2026-12-08 | `WorkspaceSwitcher/workspaceSwitcher.php`, `home.php`, `heroSeed.php`, `harmonies.php`, `extendedPalettes.php`, `modals.php`, `theme.css` | Creado conmutador superior de estudios, barra puente en HeroSeed, selectores de armonía/estrategia, migrado Texto/Body a `accordion.js` nativo, añadidos acordeones colapsados 50–950 en Compositor y Modal de Exportación. |
| **Fase 2** — Conmutación, HeroSeed y Compositor | Completada | 2026-12-08 | `App/Public/Js/colorCombiner.js`, `App/Public/Js/coloristia.js` | Aislado HeroSeed (1 semilla en Paletas vs 2–6 con roles en Multi-Semilla), poblado acordeón 50–950 por rol en compositor, implementados `setActiveWorkspace`, `setActiveHarmonyKey`, `setActiveMultiStrategy`, puentes bidireccionales, random multi-semilla y `accordion()` nativo. |
| **Fase 3** — Contrato Unificado y Vistas Compartidas | Completada | 2026-12-08 | `App/Public/Js/colorViews.js`, `App/Public/Js/coloristia.js` | Implementado `getActiveColorSystem()`, conectadas Tiras (hasta 20 variaciones), Live UI Mockup (anclas reales en Paletas y roles fijos S1..SN en Multi-Semilla), WCAG/Daltonismo, Tarjeta Texto/Body (claro/oscuro con body + primario + secundario) y Extendidas (neutrales/semánticos siempre fijados a S1 + gradientes multi-semilla). |
| **Fase 4** — Exportador Contextual Completo | Completada | 2026-12-08 | `App/Public/Js/colorExporters.js`, `App/Public/Js/coloristia.js` | Reescrito exportador sobre payload contextual por estudio (`palettes` vs `multi-seed`). Todos los formatos (`css`, `tailwind`, `tailwind4`, `scss`, `json`, `figma`, `svg`, `png`) incluyen 6–20 variaciones, `body`, `text-primary`, `text-secondary`, `success`, `warning`, `danger` (+ `info`) y acordeón opcional 50–950 por rol y neutrales en Multi-Semilla. |
| **Fase 5** — Proyectos/Imagen/Curadas, Build y Tests | Completada | 2026-12-08 | `App/Public/Js/coloristia.js`, `App/Public/Js/colorImageExtractor.js`, `App/Public/Js/colorStudioUi.js`, `App/Public/Js/colorCombiner.js`, `App/Public/Css/jit-compiled.css`, `App/Public/Min/*` | Proyectos guardados distinguen `Paleta` vs `Multi-Semilla` y conmutan de estudio al cargar; Extractor de Imagen y Galería Curada enrutan al estudio correcto; corregido conteo exacto de 6 variaciones en modo `roles` (60-30-10); `composer min-script`, `composer test`, `node --check js.min.js` y aserciones funcionales JS en verde. |
| **Fase 6** — Layout Pantalla Completa (`container-xl`) y Menú Lateral | Completada | 2026-12-08 | `App/Views/Home/home.php`, `SidebarPalette/sidebarPalette.php`, `WheelPanel/wheelPanel.php`, `WorkspaceSwitcher/workspaceSwitcher.php`, `ControlsBar/controlsBar.php`, `SeedControls/seedControls.php`, `Harmonies/harmonies.php`, `ViewModes/viewModes.php`, `ExtendedPalettes/extendedPalettes.php`, `App/Public/Js/colorState.js`, `App/Public/Js/colorViews.js`, `App/Public/Js/coloristia.js`, `App/Public/Css/theme.css`, `App/Public/Min/*` | Aplicado `container-xl` a pantalla completa en ambos estudios; en Estudio de Paletas el menú lateral aloja conmutador de estudio, controles globales, selector de armonía y la paleta seleccionada siempre visible; en el panel derecho la rueda SVG y Colores de Texto/Fondo quedan siempre visibles (sin acordeón oculto) junto a pestañas Tiras/Mockup/WCAG y Sistema Extendido abajo. En Multi-Semilla se conserva su arquitectura adaptada a `container-xl` con acordeón en Texto/Body. Responsivo tablet y teléfono adaptado a 1 paleta activa. |
| **Fase 7** — Sticky `sidebar.js`, Menú Hamburguesa Tablet `hamburgerMenu.js`, `floatingScroll.js` y Teléfono Enfocado | Completada | 2026-12-08 | `jsConfig.json`, `App/Lang/es/coloristia.php`, `App/Lang/en/coloristia.php`, `App/Views/Home/home.php`, `NavBar/navBar.php`, `WorkspaceSwitcher/workspaceSwitcher.php`, `PhoneNotice/phoneNotice.php`, `Modals/modals.php`, `CuratedGallery/curatedGallery.php`, `ImageExtractor/imageExtractor.php`, `ControlsBar/controlsBar.php`, `WheelPanel/wheelPanel.php`, `ExtendedPalettes/extendedPalettes.php`, `HeroSeed/heroSeed.php`, `SeedControls/seedControls.php`, `SidebarPalette/sidebarPalette.php`, `Harmonies/harmonies.php`, `ViewModes/viewModes.php`, `App/Public/Js/colorState.js`, `App/Public/Js/coloristia.js`, `App/Public/Css/theme.css`, `App/Public/Min/*` | Habilitados `sidebar.js` (sticky bidireccional en escritorio + `overflow-x: clip`), `hamburgerMenu.js` (drawer lateral izquierdo exclusivo de tablet `577px–992px` con `.hamburger-toggle` en `navBar.php`), y `floatingScroll.js` global + declarativo (`.floating-scroll` en `#studioSidebarInner`, modales, `.code-preview-pre` y `#curatedGalleryGrid`). Conmutador de estudio contextual (muestra únicamente el botón hacia el otro estudio). Encapsulado el grid Multi-Semilla de escritorio bajo `@media (min-width: 993px)` corrigiendo el orden natural y el ancho completo centrado de las semillas en Tablet Multi-Semilla. Modo teléfono minimalista + aviso de opciones avanzadas. Build y tests en verde. |
| **Fase 8** — Reorganización Live de Menú Paletas, Eliminación de Menú Hamburguesa en Multi-Semilla y Tokens de Texto Compactos en Tablet | Completada | 2026-12-08 | `App/Views/Home/home.php`, `App/Views/Home/Harmonies/harmonies.php`, `App/Public/Css/theme.css`, `App/Public/Js/coloristia.js`, `App/Public/Min/*` | En Estudio de Paletas: Semilla (`HeroSeed`), Rueda SVG (`WheelPanel`) y Paleta activa (`SidebarPalette`) unificados en el menú lateral sticky (`sidebar.js`) / drawer hamburguesa (`hamburgerMenu.js`), mientras Switch de modo (`WorkspaceSwitcher`), Laboratorio (`ControlsBar`) y Controles globales (`SeedControls`, barra horizontal compacta) viven en el panel principal para ver los cambios cromáticos en vivo. En Estudio Multi-Semilla: eliminado el menú hamburguesa (`#tabletStudioMenuToggle` oculto y drawer cerrado automáticamente vía `closeAll(true)`) restaurando todos los controles inline en la UI en Tablet. `Colores de Texto y Fondo del Sistema` (`#paletteTextColorsCard`) queda siempre abierto (sin acordeón) en ambos estudios y en Tablet (`577px–992px`) oculta la caja de ejemplo `Aa Tipografía Principal` mostrando únicamente los tokens copiables indispensables. Build y tests en verde. |
| **Fase 9** — Paridad Tablet Multi-Semilla, Laboratorio Contextual y Pestaña Fija de Semilla con Transiciones de Drawer | Completada | 2026-12-08 | `App/Views/Home/NavBar/navBar.php`, `App/Views/Home/home.php`, `App/Views/Home/ControlsBar/controlsBar.php`, `App/Views/Home/WheelPanel/wheelPanel.php`, `App/Public/Css/theme.css`, `App/Public/Js/coloristia.js`, `App/Public/Min/*` | Corregida alineación de ancho completo (`align-items: stretch`) en Tablet Multi-Semilla; eliminados botones `Imagen` y `Curadas` del Laboratorio Cromático en Estudio de Paletas; reemplazado el botón hamburguesa del navbar por una pestaña fija lateral izquierda (`#tabletStudioMenuToggle`) con círculo dinámico sincronizado al color de semilla activa (`#tabletSeedTabSwatch`); agregadas transiciones independientes de apertura (`0.36s`) y cierre (`0.26s`) en drawer + fade de overlay controlado por `×` y clic en overlay; corregido el orden interno del drawer (Título + `×` arriba → Semilla → Rueda SVG → Paleta activa) eliminando regla heredada `order: -1`; removida la descripción y píldora redundante en Geometría Cromática en Vivo para ahorrar espacio. Build y tests en verde. |

### Protocolo de Ventana de Contexto
- **Regla activa:** Al concluir cada fase, evaluar el volumen acumulado de lecturas y ediciones; antes de superar ~70–75% del contexto, registrar el punto exacto en esta Bitácora y avisar explícitamente al usuario para ejecutar `/compact`.
- **Estado actual de contexto:** Fases 0 a 9 completadas y verificadas con éxito. Bitácora actualizada.
