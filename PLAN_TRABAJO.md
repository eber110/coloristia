# Plan de Trabajo — Evolución de Coloristia a Nivel Profesional

> **Estado:** Planificación aprobada pendiente de ejecución (sin código implementado aún).  
> **Guía rectora:** [AGENTS.md](./AGENTS.md) (Arquitectura MVC estricta, *Module-First Policy*, consultas exclusivamente vía `Base\Builder\Builder`, prohibido editar `vendor/eber/framework/`).  
> **Objetivo:** Transformar Coloristia en un estudio cromático profesional manteniendo **dos modos** (Estándar y Premium), incorporando un sistema de **roles aditivos** listo para pasarela de pagos futura, maximizando la velocidad mediante ejecución **frontend-first** y aprovechando al 100% los módulos, helpers y componentes nativos del **Eber Framework**.

---

## 1. Principios Rectores y Reglas de Ejecución

1. **Arquitectura MVC Estricta (`AGENTS.md` §3 y §6):**
   - **Controladores (`App/Controllers/`):** Solo orquestación, validación mediante subclases de `Base\Http\FormRequest`, llamadas a modelos y respuestas (`$this->view()`, `ResponseModule::json()`, `ResponseModule::redirect()`). Cero SQL y cero HTML.
   - **Modelos (`App/Models/`):** Todos extienden `Base\Builder\Builder`, definen `protected $table` y `protected array $fillable`. Todas las consultas a SQLite/BD se ejecutan exclusivamente mediante `Builder.php` (`select`, `where`, `whereIn`, `innerJoin`, `create`, `update`, `delete`, `transaction`, y `raw()` / `rawQuery()` / `rawQueryOne()` para consultas personalizadas).
   - **Vistas (`App/Views/Home/`):** El orquestador `home.php` se mantiene limpio y delega cada nuevo bloque visual a su propia subcarpeta (`<Parte>/<parte>.php`) enlazada con `_part()` y `_if()`.
   - **Middlewares (`App/Middleware/`):** Implementan `MiddlewareInterface`, consultan únicamente modelos y controlan acceso por rol/capacidad.
2. **Module-First Policy (Cero Código Redundante):**
   - **Backend del Framework a reutilizar:** `Base\Builder\Builder`, `Base\Database\Migrator`, `Base\Database\Seeder`, `Base\Module\AuthModule`, `Base\Module\Session` (`setRoleResolver`, `role`, `admin`, `flash`), `Base\Module\TokenModule`, `Base\Module\ResponseModule`, `Base\Module\SecurityModule` (CSRF), `Base\Module\ValidatorModule`, `Base\Http\FormRequest`, `Base\Middleware\RateLimitMiddleware`, `Base\Testing\TestCase`, `Base\Module\LangModule` y helpers (`e()`, `eUrl()`, `safeCssColor()`, `csrf_field()`, `svg()`, `_part()`, `_if()`, `__()`, `__n()`).
   - **Frontend del Framework a reutilizar (vía `jsConfig.json` + `frame min`):** `sortableContent.js`, `fileDropzone.js`, `tabs.js`, `drawer.js`, `dropdown.js`, `tooltip.js`, `toast.js`, `modal.js`, `copyToClipboard.js`, `rangeSlider.js`, `stepperInput.js`, `tagsInput.js`, `codeBlock.js`, `confirmDialog.js`, `commandPalette.js`, `http.js`, `lang.js`.
   - Si durante la implementación se detecta que falta una capacidad a nivel de framework, **no modificar `vendor/eber/framework/`**: detenerse y solicitarlo al usuario.
3. **Estrategia de Velocidad (Frontend-First):**
   - **~85% en Frontend (Vanilla ES Modules en `App/Public/Js/`):** Motor cromático HSV/OKLCH, 12 armonías, compositor multi-semilla, bloqueo de paletas/swatches (*Lock*), reordenamiento, extractor de imagen con `<canvas>`, rueda cromática SVG, Live UI Mockup, matriz WCAG + simulador de daltonismo, generador de gradientes, exportación (CSS, Tailwind v4, SCSS, JSON, Figma Tokens, SVG, PNG), URL compartible e historial `Ctrl+Z` / `Ctrl+Y`.
   - **~15% en Backend + BD:** Autenticación, resolución de roles aditivos y capacidades, esquema preparado para planes/suscripciones/pagos, guardado de proyectos multi-semilla con etiquetas/carpetas, preferencias del usuario y galería de paletas curadas.
4. **Internacionalización y Seguridad:**
   - Todos los textos visibles pasan por `__('...')` con diccionarios en `App/Lang/es/` y `App/Lang/en/`, validados con `frame lang:check` y `frame lang:scan`.
   - Salidas escapadas con `e()`, `eUrl()` y `safeCssColor()`. Rutas mutables protegidas con CSRF (`CsrfMiddleware` + `X-CSRF-TOKEN`).
   - Tras cada modificación de CSS/JS, compilar siempre con `frame min` y limpiar caché con `frame cache:clear`.
5. **Control de Ventana de Contexto (`/compact`):**
   - Al concluir cada fase (o cuando la conversación acumule mucho historial antes de iniciar un nuevo hito), el agente deberá avisar explícitamente para que el usuario ejecute el comando `/compact` antes de continuar con la siguiente fase. Este documento (`PLAN_TRABAJO.md`) servirá como fuente de verdad persistente entre compactaciones.

---

## 2. Arquitectura de Modos y Sistema de Roles Aditivos

### 2.1 Dos Modos de Experiencia

| Dimensión | Modo Estándar (Actual + Gancho) | Modo Premium (Estudio Pro) |
|---|---|---|
| **Quién accede** | `guest` (visita) y `subscriber` (registrado gratis) | `premium` y `admin` (inicialmente solo el dueño) |
| **Semillas (Seeds)** | `guest`: 1 semilla base + 2 seeds rápidas.<br>`subscriber`: hasta **6–8 seeds** en `HeroSeed` + **combinador básico de 2 seeds** (Puente simple y 60-30-10 básico) como gancho hacia Premium. | Hasta **10+ seeds** en panel + **Compositor Multi-Semilla completo (2, 3 o más colores)** con Armonización Cruzada y ajuste fino. |
| **Motor de Color** | HSV actual (6–15 variaciones, 12 armonías). | **Motor perceptual OKLCH** + HSV, hasta **20 variaciones**, **Neutrales Tintados (50–950)** y **Colores Semánticos** (Success/Warning/Danger/Info). |
| **Vistas de Paleta** | Columnas actuales + **Tiras Verticales con Lock y Reordenar** (frontend). | Todas las vistas: **Rueda Cromática SVG interactiva**, **Live UI Mockup (Claro/Oscuro)**, **Matriz WCAG $N \times N$** y **Simulador de Daltonismo**. |
| **Paleta desde Imagen** | Vista previa / extracción básica (1 semilla). | Extracción completa (perfiles Vibrante/Editorial/Oscuro, lupa/marcadores arrastrables, envío directo a 2–3 semillas). |
| **Exportación y Extra** | CSS `:root`, Tailwind v3, JSON, URL compartible, `Ctrl+Z`. | **Tailwind v4 (`@theme` OKLCH)**, **SCSS**, **Figma W3C Tokens**, **SVG copiable**, **Tarjeta PNG descargable**, **Gradientes Armónicos**. |
| **Persistencia BD** | `subscriber`: proyectos básicos guardados (límite configurable). | Proyectos **multi-semilla ilimitados**, etiquetas/carpetas, historial guardado y galería curada. |

> **Nota sobre bloqueo en Frontend vs Seguridad en Backend:**
> - El **bloqueo de swatches/paletas** durante la edición (*Lock*) y el *gating* visual de controles Premium (badges "PRO", estados bloqueados interactivos o teasers) se manejan en frontend de forma instantánea con los módulos JS, leyendo las capacidades inyectadas por el servidor (`data-capabilities` / estado inicial firmado por sesión).
> - Toda operación persistente o endpoint Premium en el backend (guardar proyectos multi-semilla, etiquetas, preferencias avanzadas, endpoints admin) se valida adicionalmente en el servidor mediante `CapabilityMiddleware` / `RoleModels`.

### 2.2 Sistema de Roles Aditivos (Sumativos y Extensibles)

Un usuario puede acumular múltiples roles simultáneamente; sus permisos efectivos son la **unión** de las capacidades de todos sus roles activos:

| Rol (`slug`) | Tipo | Capacidades Base que Aporta (ejemplos) |
|---|---|---|
| `guest` | Implícito (sin sesión) | `palette.generate`, `palette.view.columns`, `palette.view.strips`, `palette.lock`, `palette.export.basic`, `palette.url_share` |
| `subscriber` | Asignado al registrarse | Suma: `project.save.basic`, `seeds.multi.basic` (combinar 2 seeds como gancho), `image.extract.basic`, `preferences.save` |
| `premium` | Activado por plan o asignación manual | Suma: `mode.premium`, `seeds.multi.pro` (3+ seeds y armonización cruzada), `engine.oklch`, `palette.neutrals`, `palette.semantics`, `palette.view.wheel`, `palette.view.mockup`, `palette.view.matrix`, `palette.vision_sim`, `image.extract.pro`, `palette.gradients`, `palette.export.pro`, `project.save.unlimited`, `project.tags` |
| `admin` | Superusuario / Dueño | Suma: `admin.access`, `admin.roles.manage`, `admin.curated.manage`, `admin.plans.manage` |

- **Configuración inicial del dueño:** Tendrá asignados simultáneamente `admin` + `subscriber` + `premium` vía Seeder (`AdminOwnerSeeder`).
- **Extensibilidad futura:** Para agregar un nuevo rol (ej. `agency`, `educator`, `beta`), bastará insertar el rol y sus `capabilities` en BD sin tocar la lógica de autorización.
- **Integración con el Framework:** Un `RoleServiceProvider` en `App/Providers/` (registrado en `providers.json`) configurará `Session::setRoleResolver(...)` consultando `RoleModels` (vía `Builder`), retornando `role_id`, `role_name` (priorizando `admin` para compatibilidad con `Session::admin()`), `roles[]` y `capabilities[]`.

---

## 3. Diseño de Base de Datos (Migraciones con `Base\Database\Migrator`)

En lugar de seguir creciendo `SQLiteSetup.php` manualmente, se formaliza el uso de **Migraciones y Seeders nativos del framework** (`App/Database/Migrations/` y `App/Database/Seeders/`, ejecutables con `frame migrate` y `frame db:seed`), manteniendo compatibilidad con SQLite (y portable a MySQL/PostgreSQL).

### 3.1 Nuevas Tablas para Roles Aditivos y Capacidades

1. **`roles`**
   - `id` (PK), `slug` (UNIQUE: `guest`, `subscriber`, `premium`, `admin`, ...), `name`, `description`, `priority` (orden visual/jerarquía de display), `is_system` (booleano), `created_at`, `updated_at`.
2. **`capabilities`**
   - `id` (PK), `slug` (UNIQUE, ej. `mode.premium`, `engine.oklch`), `module` (ej. `palette`, `export`, `project`, `admin`), `description`, `created_at`.
3. **`role_capabilities`** (pivote N:M)
   - `role_id` (FK → `roles.id`), `capability_id` (FK → `capabilities.id`), PK compuesta `(role_id, capability_id)`.
4. **`user_roles`** (pivote N:M aditivo)
   - `id` (PK), `user_id` (FK → `users.id`), `role_id` (FK → `roles.id`), `source` (`system`, `manual`, `subscription`, `promo`), `expires_at` (NULL = permanente, o fecha límite si proviene de suscripción/trial), `granted_by` (FK nullable → `users.id`), `created_at`.
   - Índice único `(user_id, role_id)`.

### 3.2 Tablas Preparadas para Futura Pasarela de Pagos (Transición Limpia)

5. **`plans`**
   - `id` (PK), `slug` (UNIQUE: `free`, `premium_monthly`, `premium_yearly`), `name`, `description`, `role_id` (FK → `roles.id`, el rol que otorga al activarse), `price_cents` (entero), `currency` (ej. `USD`, `CLP`), `billing_interval` (`month`, `year`, `lifetime`, `free`), `features_json` (resumen comercial), `is_active`, `created_at`, `updated_at`.
6. **`subscriptions`**
   - `id` (PK), `user_id` (FK → `users.id`), `plan_id` (FK → `plans.id`), `provider` (`manual`, `stripe`, `mercadopago`, `flow`, `webpay`), `provider_customer_id`, `provider_subscription_id`, `status` (`active`, `trialing`, `past_due`, `canceled`, `expired`, `incomplete`), `current_period_start`, `current_period_end`, `cancel_at_period_end`, `canceled_at`, `metadata_json`, `created_at`, `updated_at`.
7. **`payment_transactions`**
   - `id` (PK), `user_id` (FK → `users.id`), `subscription_id` (FK nullable → `subscriptions.id`), `provider`, `provider_payment_id` (UNIQUE por proveedor), `amount_cents`, `currency`, `status` (`pending`, `succeeded`, `failed`, `refunded`), `payload_json` (auditoría de webhook), `created_at`.

> **Beneficio clave:** Cuando se integre la pasarela de pago en el futuro, el webhook (con `Route::withoutCsrf()` + verificación HMAC) solo registrará la transacción en `payment_transactions`, actualizará `subscriptions` y activará/renovará la fila en `user_roles` con `source = 'subscription'` y `expires_at = current_period_end`. Toda la app ya reaccionará automáticamente sin reescribir permisos ni vistas.

### 3.3 Evolución de Tablas Existentes y Biblioteca

8. **Extensión de `users`** (migración aditiva con `ALTER TABLE` seguro):
   - `preferred_mode` (`standard` | `premium`, por defecto `standard`), `preferred_engine` (`hsv` | `oklch`, por defecto `hsv`), `preferred_view` (`columns` | `strips` | `wheel` | `mockup` | `matrix`).
9. **Extensión de `projects`** (retrocompatible con proyectos existentes de 1 color):
   - `seeds_json` (TEXT/JSON con array de 1 a N semillas y sus roles 60/30/10; fallback a `hex_color` si es NULL), `harmony_key` (ej. `triad`), `combine_mode` (`single` | `bridge` | `roles` | `cross`), `color_engine` (`hsv` | `oklch`), `variations` (entero), `folder` (carpeta opcional), `tags_json` (etiquetas), `notes` (notas breves), `is_favorite` (booleano).
10. **`curated_palettes`** (Galería de Inspiración):
    - `id` (PK), `title`, `category` (ej. `saas`, `editorial`, `neon`, `nature`, `minimal`), `seeds_json`, `harmony_key`, `combine_mode`, `is_premium` (booleano), `sort_order`, `created_at`.

---

## 4. Organización Modular del Código (Sin Modificar el Framework)

### 4.1 Backend (`App/`)
- **Migraciones (`App/Database/Migrations/`):**
  - `001_create_roles_and_capabilities.php`
  - `002_create_plans_and_billing_tables.php`
  - `003_extend_users_and_projects_tables.php`
  - `004_create_curated_palettes_table.php`
- **Seeders (`App/Database/Seeders/`):**
  - `RolesAndCapabilitiesSeeder.php` (siembra `guest`, `subscriber`, `premium`, `admin` + mapa de capacidades).
  - `PlansSeeder.php` (siembra planes base desactivados para checkout público hasta conectar pasarela).
  - `CuratedPalettesSeeder.php` (colección inicial de paletas curadas).
  - `OwnerRolesSeeder.php` (asigna `admin` + `subscriber` + `premium` al usuario dueño por correo/username configurado en `.env` o CLI).
- **Providers (`App/Providers/`):**
  - `RoleServiceProvider.php` (registra `Session::setRoleResolver()` usando `RoleModels`).
- **Modelos (`App/Models/` — todos extienden `Base\Builder\Builder`):**
  - `RoleModels.php` (roles del usuario, unión de capacidades activas filtrando `expires_at`, asignación/revocación usando `Builder` y `rawQuery()` para joins).
  - `SubscriptionModels.php` (consulta de plan/suscripción activa y base para futuros webhooks).
  - `CuratedPaletteModels.php` (listado y filtrado de galería curada).
  - Actualización de `UserModels.php` (preferencias de modo/motor/vista y asignación automática del rol `subscriber` al registrar).
  - Actualización de `ProjectModels.php` (soporte `seeds_json`, etiquetas, carpetas, favoritos y conteo para límites de plan).
- **Middlewares (`App/Middleware/`):**
  - `CapabilityMiddleware.php` (verifica si el usuario autenticado posee una capacidad específica, ej. `mode.premium` o `admin.access`, respondiendo 403 JSON en API o redirigiendo en web).
- **FormRequests (`App/Requests/`):**
  - Actualizar `SaveProjectRequest.php`, `UpdateColorSystemRequest.php` y añadir `UpdatePreferencesRequest.php`, `AssignRoleRequest.php`.
- **Controladores (`App/Controllers/`):**
  - Actualizar `HomeControllers.php` (inyecta roles, capacidades efectivas, modo activo y si tiene acceso Premium a la vista).
  - Actualizar `AuthControllers.php` (asigna rol `subscriber` en `register()`, devuelve `roles` y `capabilities` en JSON y JWT, nuevo método `updatePreferences()`).
  - Actualizar `ProjectControllers.php` (soporte de proyectos multi-semilla, etiquetas, carpetas, favoritos y verificación de límites según capacidades).
  - Nuevo `CuratedControllers.php` (sirve la galería de paletas curadas filtrable).
  - Nuevo `AdminRoleControllers.php` (endpoint/panel ligero exclusivo `admin` para gestionar roles aditivos del dueño o testers mientras no hay pasarela).

### 4.2 Vistas Modulares (`App/Views/Home/`)
Siguiendo estrictamente el patrón Orquestador + Partes (`_part()`):
- `home.php` (orquestador: pasa atributos `data-mode`, `data-roles`, `data-capabilities` y orquesta partes con `_part()` e `_if()`).
- `NavBar/navBar.php` (añade conmutador **Estándar / Premium** con badge para usuarios con rol `premium`/`admin`, o botón teaser informativo para `guest`/`subscriber`, más indicador de rol).
- `ControlsBar/controlsBar.php` (añade selector de motor `HSV / OKLCH`, botón de **Extraer de Imagen**, controles de **Deshacer / Rehacer**, botón **Compartir URL** y acceso a **Galería Curada**).
- `HeroSeed/heroSeed.php` (evolucionado para **más seeds**, rol visual de cada semilla — Primario/Secundario/Acento —, botón `+ Agregar Seed`, selector de modo de combinación 2–3 colores y **Picker 2D + OKLCH**).
- `Harmonies/harmonies.php` (barra con **Conmutador de Vistas**: Columnas, Tiras con Lock, Rueda SVG, UI Mockup, Matriz WCAG/Daltonismo; acceso a Neutrales Tintados, Semánticos y Gradientes).
- **Nuevas Partes desacopladas (`_part()`):**
  - `ImageExtractor/imageExtractor.php` (modal/drawer con `fileDropzone.js`, canvas interactivo, perfiles y gotero).
  - `ViewModes/viewModes.php` (contenedores de Tiras, Rueda SVG, Live UI Mockup y Matriz WCAG + Daltonismo).
  - `ExtendedPalettes/extendedPalettes.php` (acordeón/sección de Neutrales Tintados 50–950, Colores Semánticos y Gradientes Armónicos).
  - `CuratedGallery/curatedGallery.php` (modal/drawer de paletas inspiradoras).
- `Modals/modals.php` (ampliar Modal de Exportación con pestañas Tailwind v4, SCSS, Figma Tokens, SVG y PNG; ampliar Mis Paletas con filtros por carpeta/etiqueta, búsqueda y multi-swatch preview; modal teaser de Modo Premium).

### 4.3 Frontend Modular (`App/Public/Js/`)
Para evitar que `coloristia.js` (ya con ~3.000 líneas) crezca sin control, se divide en ES Modules limpios y coordinados en `App/Public/Js/` (registrados en `jsConfig.json` y compilados con `frame min`):
1. `colorMath.js` — Conversiones HSV/HSL/RGB/CMYK/**OKLCH**, WCAG 2.1, simulación de daltonismo (matrices LMS), nombres aproximados de color, generador de neutrales tintados, colores semánticos y puente perceptual OKLCH.
2. `colorCombiner.js` — Lógica del compositor multi-semilla (2 y 3+ colores: Puente, Sistema 60-30-10, Armonización Cruzada) y estado de bloqueo (*Lock*) por swatch/paleta.
3. `colorViews.js` — Renderizadores de las 5 vistas: Columnas, Tiras con Lock + `sortableContent.js`, Rueda Cromática SVG interactiva, Live UI Mockup (claro/oscuro) y Matriz WCAG $N \times N$.
4. `colorImageExtractor.js` — Integración con `fileDropzone.js` + `Ctrl+V`, cuantización Median Cut / K-Means en `<canvas>`, perfiles de extracción y marcadores arrastrables con lupa.
5. `colorExporters.js` — Generadores de exportación: CSS `:root` (HEX/OKLCH), Tailwind v3 y v4 (`@theme`), SCSS, JSON, Figma Design Tokens (W3C DTCG), SVG copiable, Tarjeta PNG en `<canvas>` y Gradientes CSS.
6. `colorState.js` — Estado reactivo, capacidades del usuario (`can('...')`), historial **Undo/Redo** (`Ctrl+Z` / `Ctrl+Y`), sincronización con **URL compartible** y `localStorage`.
7. `coloristia.js` — Orquestador liviano que conecta eventos, modales, llamadas API vía `http.js` del framework y coordina los módulos anteriores.

---

## 5. Hoja de Ruta por Fases (Con Checkpoints de `/compact`)

Cada fase deja la aplicación estable, probada con `frame test` y compilada con `frame min`.

### Fase 1: Base de Datos, Roles Aditivos y Preparación de Pasarela de Pagos
**Objetivo:** Dejar lista la infraestructura de roles sumativos, capacidades, migraciones y tablas de billing, con acceso Premium exclusivo para el dueño.
- [ ] Crear migraciones `001` a `004` en `App/Database/Migrations/` y ejecutar `frame migrate`.
- [ ] Crear seeders (`RolesAndCapabilitiesSeeder`, `PlansSeeder`, `CuratedPalettesSeeder`, `OwnerRolesSeeder`) y ejecutar `frame db:seed`.
- [ ] Crear `RoleModels`, `SubscriptionModels`, `CuratedPaletteModels` usando `Base\Builder\Builder` (y `rawQuery()` donde aplique).
- [ ] Actualizar `UserModels` y `ProjectModels` (soporte `seeds_json`, etiquetas, carpetas, favoritos, preferencias).
- [ ] Crear `App/Providers/RoleServiceProvider.php`, registrarlo en `providers.json` y conectar `Session::setRoleResolver()`.
- [ ] Crear `App/Middleware/CapabilityMiddleware.php` y actualizar `AuthControllers`, `ProjectControllers` y `HomeControllers`.
- [ ] Crear pruebas de Feature/Unit con `Base\Testing\TestCase` validando roles aditivos (`admin` + `subscriber` + `premium`), capacidades, expiración de rol y protección 403.
- [ ] **Checkpoint de Contexto:** Ejecutar `frame test` y `frame migrate:status`. → **Recomendar `/compact` al usuario antes de pasar a Fase 2.**

### Fase 2: Refactor Frontend-First, Estado Pro (URL + Undo/Redo) y Motor OKLCH
**Objetivo:** Modularizar el JS sin perder funcionalidad actual, acelerar la app y sumar precisión perceptual y más colores.
- [ ] Modularizar `App/Public/Js/coloristia.js` extrayendo `colorMath.js`, `colorState.js` y `colorExporters.js` (registrados en `jsConfig.json`).
- [ ] Implementar motor perceptual **OKLCH** junto a HSV y rango ampliado de variaciones en modo Premium (hasta 20).
- [ ] Implementar generador de **Neutrales Tintados (50–950)**, **Colores Semánticos Automáticos** (*Success, Warning, Danger, Info*) y **Gradientes Armónicos**.
- [ ] Implementar **URL compartible** (`?c=...&m=...&h=...`), persistencia de sesión de trabajo (sin perder colores al recargar) e historial **Deshacer/Rehacer (`Ctrl+Z` / `Ctrl+Y`)**.
- [ ] Mejorar el **Color Picker** (cuadro 2D Saturación/Brillo + sliders OKLCH + pegado directo de `rgb()`, `hsl()`, `oklch()`).
- [ ] Ejecutar `frame min`, `frame cache:clear` y verificar en navegador.
- [ ] **Checkpoint de Contexto:** → **Recomendar `/compact` al usuario antes de pasar a Fase 3.**

### Fase 3: Más Seeds y Compositor Multi-Semilla (2 y 3+ Colores + Gancho Suscriptor)
**Objetivo:** Evolucionar `HeroSeed` para soportar más seeds y combinar paletas en ambos modos.
- [ ] Ampliar `HeroSeed` para gestionar más seeds simultáneos (`guest` / `subscriber` / `premium`) con indicadores de rol (Primario, Secundario, Acento).
- [ ] Implementar `colorCombiner.js`:
  - **Modo Estándar (Suscriptor — Gancho):** Combinación de 2 seeds (Puente básico + 60-30-10 básico) con teaser claro de las capacidades de 3+ seeds en Premium.
  - **Modo Premium:** Combinación de 3+ seeds, Puente Perceptual en OKLCH, Sistema UI 60-30-10 completo y Armonización Cruzada.
- [ ] Integrar el guardado/carga de proyectos multi-semilla con `ProjectControllers` y `ProjectModels` (`seeds_json`, carpetas y etiquetas con `tagsInput.js`).
- [ ] Ejecutar `frame min` y `frame test`.
- [ ] **Checkpoint de Contexto:** → **Recomendar `/compact` al usuario antes de pasar a Fase 4.**

### Fase 4: Nuevas Formas de Mostrar Paletas, Bloqueo (Lock) y Accesibilidad Avanzada
**Objetivo:** Incorporar el conmutador de 5 vistas con máximo rendimiento en frontend.
- [ ] Crear vista modular `App/Views/Home/ViewModes/viewModes.php` y `colorViews.js`.
- [ ] **Vista 1 (Columnas mejoradas)** y **Vista 2 (Tiras Verticales Full-Height):** Bloqueo individual de swatches/paletas (*Lock*) 100% frontend + reordenamiento drag & drop reutilizando `sortableContent.js` del framework + nombres aproximados de color.
- [ ] **Vista 3 (Rueda Cromática SVG Interactiva — Premium):** Visualización geométrica en vivo de las 12 armonías con nodos arrastrables.
- [ ] **Vista 4 (Live UI Mockup — Premium):** Previsualización en tiempo real de componentes UI reales (navbar, tarjetas, botones, badges, alertas) en modo claro y oscuro.
- [ ] **Vista 5 (Matriz WCAG $N \times N$ + Simulador de Daltonismo — Premium):** Tabla cruzada de contraste AA/AAA + filtros de visión (Protanopia, Deuteranopia, Tritanopia, Acromatopsia).
- [ ] Ejecutar `frame min` y verificar responsive en móvil y escritorio.
- [ ] **Checkpoint de Contexto:** → **Recomendar `/compact` al usuario antes de pasar a Fase 5.**

### Fase 5: Extractor de Paletas desde Imagen (100% Client-Side)
**Objetivo:** Generar paletas desde cualquier foto o captura sin sobrecargar el servidor.
- [ ] Crear parte modular `App/Views/Home/ImageExtractor/imageExtractor.php` reutilizando `fileDropzone.js` y `modal.js` / `drawer.js` del framework.
- [ ] Implementar `colorImageExtractor.js`: carga por Drag & Drop, selector de archivo o pegado `Ctrl+V`; cuantización Median Cut / K-Means sobre `<canvas>`.
- [ ] Implementar perfiles de extracción (*Equilibrado*, *Vibrante*, *Editorial/Suave*, *Oscuro*) y marcadores circulares arrastrables tipo cuentagotas sobre la imagen.
- [ ] Conectar botón directo **"Enviar a Coloristia"** (1 seed en modo estándar; 2–3 seeds simultáneas al Compositor en modo suscriptor/premium).
- [ ] Ejecutar `frame min` y pruebas de flujo.
- [ ] **Checkpoint de Contexto:** → **Recomendar `/compact` al usuario antes de pasar a Fase 6.**

### Fase 6: Exportación Pro, Galería Curada, Conmutador de Modos e Internacionalización
**Objetivo:** Cerrar el ecosistema profesional, pulir el cambio entre Modo Estándar y Modo Premium, y completar i18n/auditoría.
- [ ] Ampliar `colorExporters.js` y el modal de exportación: **Tailwind v4 (`@theme` OKLCH)**, **SCSS**, **Figma Design Tokens (W3C DTCG)**, **SVG copiable** y **Tarjeta PNG descargable** (generada en `<canvas>`).
- [ ] Implementar `CuratedGallery` (`CuratedControllers` + `CuratedPaletteModels` + vista parcial) para explorar y cargar paletas curadas con 1 clic.
- [ ] Implementar conmutador visual **Modo Estándar / Modo Premium** en `NavBar` (activo para `premium`/`admin`, modal explicativo de beneficios para `guest`/`subscriber`) y micro-panel de gestión de roles para `admin`.
- [ ] Completar traducciones en `App/Lang/es/` y `App/Lang/en/`, validar con `frame lang:check` y `frame lang:scan`.
- [ ] Compilar producción local (`frame min`, `frame cache:clear`), ejecutar suite completa (`frame test`) y auditoría de seguridad (`frame security:audit`).

---

## 6. Matriz de Verificación Final (Criterios de Aceptación)

| Área | Criterio de Aceptación | Comando / Validación |
|---|---|---|
| **Arquitectura** | 0 ediciones en `vendor/eber/framework/`, 0 SQL en controladores, todas las consultas vía `Builder.php` (o `Builder::rawQuery`). | Revisión de diff + `frame security:audit` |
| **Roles Aditivos** | El dueño posee `admin` + `subscriber` + `premium`; las capacidades se suman y `Session::admin()` responde `true`. | `frame test` (Feature/Unit) |
| **Billing Ready** | Tablas `plans`, `subscriptions` y `payment_transactions` migradas y listas para conectar pasarela sin alterar tablas existentes. | `frame migrate:status` |
| **Rendimiento** | Bloqueo (*Lock*), OKLCH, vistas, combinador e imagen corren sin peticiones bloqueantes al servidor; assets minificados. | `frame min` + prueba de red en navegador |
| **i18n & Seguridad** | Sin claves huérfanas ni textos sin traducir; salidas escapadas (`e()`, `eUrl()`, `safeCssColor()`); CSRF en todo `POST`. | `frame lang:check`, `frame lang:scan`, `frame security:audit` |
