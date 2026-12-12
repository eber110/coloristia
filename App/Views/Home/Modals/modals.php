<?php
/**
 * Application modal dialogs: My Palettes, Login, Registration, Pro Export, Premium Teaser, and Admin Roles.
 *
 * @var array|null $user
 * @var bool $isLoggedIn
 * @var bool|null $isPremium
 * @var bool|null $isAdmin
 * @var bool|null $showPremiumUi
 * @var string|null $activeMode
 */
$isProModal = isset($hasFullStudio) ? (bool)$hasFullStudio : (!empty($isPremium) && (($activeMode ?? "standard") === "premium"));
$isAdminModal = !empty($isAdmin);
$showProModalUi = !empty($showPremiumUi);
$showAdvancedExport = isset($showStudioFeatures) ? (bool)$showStudioFeatures : ($isProModal || $showProModalUi);
$showProBadges = $showProModalUi && !$isProModal;
$isPremiumDormant = empty($premiumEnabled);
?>

<!-- MODAL: MY PALETTES -->
<div id="projectsModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="projectsModalTitle">
  <div class="modal-backdrop" data-close-modal="projectsModal"></div>
  <button type="button" class="modal-overlay-close" data-close-modal="projectsModal" aria-label="Cerrar">&times;</button>
  <div class="modal-card back1 border4 br14">
    <div class="modal-card-head border-b-4 flex-row center-between pt18 pb18 pl22 pr22">
      <h3 id="projectsModalTitle" class="modal-card-title x24 bold800 texto m0">Mis Paletas Guardadas</h3>
      <button type="button" class="modal-close-btn textc back-none border-none pointer x24" data-close-modal="projectsModal" aria-label="Cerrar">&times;</button>
    </div>
    <div class="modal-card-body floating-scroll" data-fs-width="6" data-fs-color="color6" data-fs-autohide="true">
      <?php if (!$isLoggedIn): ?>
        <div class="text-center pt20 pb20 flex-column gap12 center-center">
          <p class="modal-helper-text textc m0">Inicia sesión para sincronizar y gestionar tus paletas en cualquier dispositivo.</p>
          <button type="button" class="btn-primary back6-hover textw bold600 br8 border-none pointer" data-close-modal="projectsModal" onclick="document.getElementById('openLoginModalBtn')?.click()">
            Iniciar Sesión
          </button>
        </div>
      <?php else: ?>
        <div class="mb12">
          <input type="search" id="projectSearchInput" class="input-control back3 border4 texto br8 w100" placeholder="Buscar por nombre, carpeta o etiqueta..." aria-label="Buscar proyectos guardados">
        </div>
        <div id="projectsListContainer" class="flex-column gap10">
          <!-- Rendered via JS -->
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- MODAL: LOGIN -->
<div id="loginModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="loginModalTitle">
  <div class="modal-backdrop" data-close-modal="loginModal"></div>
  <div class="modal-card back1 border4 br14">
    <div class="modal-card-head border-b-4 flex-row center-between pt18 pb18 pl22 pr22">
      <h3 id="loginModalTitle" class="modal-card-title x24 bold800 texto m0">Iniciar Sesión</h3>
      <button type="button" class="modal-close-btn textc back-none border-none pointer x24" data-close-modal="loginModal" aria-label="Cerrar">&times;</button>
    </div>
    <div class="modal-card-body floating-scroll" data-fs-width="6" data-fs-color="color6" data-fs-autohide="true">
      <form id="loginForm" class="flex-column gap16">
        <?= csrf_field() ?>

        <div class="flex-column gap6">
          <label for="loginIdentifier" class="control-label x16 textc">Usuario o Correo Electrónico</label>
          <input type="text" id="loginIdentifier" name="identifier" class="input-control back3 border4 texto br8 w100" required placeholder="tu_usuario o correo@ejemplo.com" autocomplete="username">
        </div>

        <div class="flex-column gap6">
          <label for="loginPassword" class="control-label x16 textc">Contraseña</label>
          <input type="password" id="loginPassword" name="password" class="password-input w100" required placeholder="••••••••" autocomplete="current-password">
        </div>

        <button type="submit" class="btn-primary back6-hover textw w100 bold600 br8 border-none pointer">Entrar a Coloristia</button>

        <p class="modal-helper-text text-center textc mt8 m0">
          ¿No tienes una cuenta aún?
          <button type="button" id="switchToRegisterBtn" class="back-none border-none pointer underline color7 bold600">
            Regístrate gratis
          </button>
        </p>
      </form>
    </div>
  </div>
</div>

<!-- MODAL: REGISTER -->
<div id="registerModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="registerModalTitle">
  <div class="modal-backdrop" data-close-modal="registerModal"></div>
  <div class="modal-card back1 border4 br14">
    <div class="modal-card-head border-b-4 flex-row center-between pt18 pb18 pl22 pr22">
      <h3 id="registerModalTitle" class="modal-card-title x24 bold800 texto m0">Crear Cuenta</h3>
      <button type="button" class="modal-close-btn textc back-none border-none pointer x24" data-close-modal="registerModal" aria-label="Cerrar">&times;</button>
    </div>
    <div class="modal-card-body floating-scroll" data-fs-width="6" data-fs-color="color6" data-fs-autohide="true">
      <form id="registerForm" class="flex-column gap16">
        <?= csrf_field() ?>

        <?php if ($isPremiumDormant): ?>
          <p class="modal-helper-text textc back2 border4 br10 p12 m0">
            <?= e(__('coloristia.register_free_studio_hint')) ?>
          </p>
        <?php endif; ?>

        <div class="flex-column gap6">
          <label for="registerUsername" class="control-label x16 textc">Nombre de Usuario</label>
          <input type="text" id="registerUsername" name="username" class="input-control back3 border4 texto br8 w100" required placeholder="ej: eber_color" minlength="3" autocomplete="username">
        </div>

        <div class="flex-column gap6">
          <label for="registerEmail" class="control-label x16 textc">Correo Electrónico</label>
          <input type="email" id="registerEmail" name="email" class="input-control back3 border4 texto br8 w100" required placeholder="tu_correo@ejemplo.com" autocomplete="email">
        </div>

        <div class="flex-column gap6">
          <label for="registerPassword" class="control-label x16 textc">Contraseña</label>
          <input type="password" id="registerPassword" name="password" class="password-input w100" data-strength="true" required placeholder="Mínimo 6 caracteres" minlength="6" autocomplete="new-password">
        </div>

        <div class="flex-column gap6">
          <label for="registerColorSystem" class="control-label x16 textc">Sistema de Color Preferido</label>
          <select id="registerColorSystem" name="color_system" class="select-control back3 border4 texto br8 w100">
            <option value="hex">HEX (#RRGGBB)</option>
            <option value="rgb">RGB (r, g, b)</option>
            <option value="hsl">HSL (h, s%, l%)</option>
            <option value="hsv">HSV (h, s%, v%)</option>
            <option value="cmyk">CMYK (c%, m%, y%, k%)</option>
          </select>
        </div>

        <button type="submit" class="btn-primary back6-hover textw w100 bold600 br8 border-none pointer">Completar Registro</button>

        <p class="modal-helper-text text-center textc mt8 m0">
          ¿Ya tienes cuenta?
          <button type="button" id="switchToLoginBtn" class="back-none border-none pointer underline color7 bold600">
            Inicia sesión aquí
          </button>
        </p>
      </form>
    </div>
  </div>
</div>

<!-- MODAL: EXPORT CODE -->
<div id="exportModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="exportModalTitle">
  <div class="modal-backdrop" data-close-modal="exportModal"></div>
  <button type="button" class="modal-overlay-close" data-close-modal="exportModal" aria-label="Cerrar">&times;</button>
  <div class="modal-card modal-card-export back1 border4 br14">
    <div class="modal-card-head border-b-4 flex-row center-between pt18 pb18 pl22 pr22">
      <div class="flex-row center-start wrap gap10">
        <h3 id="exportModalTitle" class="modal-card-title x24 bold800 texto m0">Exportar Paleta de Color</h3>
        <span id="exportWorkspaceBadge" class="workspace-context-badge back2 border4 br8 pl10 pr10 pt4 pb4 textc x14 font-mono"><?= e(__('coloristia.studio_palettes')) ?></span>
      </div>
      <button type="button" class="modal-close-btn textc back-none border-none pointer x24" data-close-modal="exportModal" aria-label="Cerrar">&times;</button>
    </div>
    <div class="modal-card-body floating-scroll" data-fs-width="6" data-fs-color="color6" data-fs-autohide="true">
      <div class="export-controls-bar border-b-4 pb12 mb14 flex-row center-between wrap gap12">
        <div class="export-tabs flex-row center-start wrap gap6">
          <button type="button" class="export-tab-btn is-active back6 textw bold600 br8 pointer" data-export-format="css">CSS Variables</button>
          <button type="button" class="export-tab-btn textc br8 pointer" data-export-format="tailwind">Tailwind v3</button>
          <?php if ($showAdvancedExport): ?>
            <button type="button" class="export-tab-btn textc br8 pointer" data-export-format="tailwind4">
              Tailwind v4 <?php if ($showProBadges): ?><span class="pro-badge-pill">PRO</span><?php endif; ?>
            </button>
            <button type="button" class="export-tab-btn textc br8 pointer" data-export-format="scss">
              SCSS <?php if ($showProBadges): ?><span class="pro-badge-pill">PRO</span><?php endif; ?>
            </button>
          <?php endif; ?>
          <button type="button" class="export-tab-btn textc br8 pointer" data-export-format="json">JSON Tokens</button>
          <?php if ($showAdvancedExport): ?>
            <button type="button" class="export-tab-btn textc br8 pointer" data-export-format="figma">
              Figma DTCG <?php if ($showProBadges): ?><span class="pro-badge-pill">PRO</span><?php endif; ?>
            </button>
            <button type="button" class="export-tab-btn textc br8 pointer" data-export-format="svg">
              SVG <?php if ($showProBadges): ?><span class="pro-badge-pill">PRO</span><?php endif; ?>
            </button>
          <?php endif; ?>
        </div>

        <div class="flex-row center-start gap8">
          <label for="exportScopeSelect" class="control-label x16 textc nowrap">Alcance:</label>
          <select id="exportScopeSelect" class="select-control back3 border4 texto br8">
            <option value="all">Todas las Armonías (12)</option>
            <optgroup label="Armonías Individuales">
              <option value="monochromatic">Monocromática</option>
              <option value="complementary">Complementaria</option>
              <option value="analogousStandard">Análoga</option>
              <option value="triad">Tríada</option>
              <option value="splitComplementary">Complementaria Dividida</option>
              <option value="analogousExtended">Análoga Extendida</option>
              <option value="analogousAccented">Análoga Acentuada</option>
              <option value="tetradRectangular">Tétrada Rectangular</option>
              <option value="tetradSquare">Tétrada Cuadrada</option>
              <option value="pentagon">Pentágono</option>
              <option value="hexagon">Hexágono</option>
              <option value="goldenRatio">Proporción Áurea</option>
            </optgroup>
          </select>
        </div>
      </div>

      <!-- Acordeón nativo del framework (colapsado por defecto) para opciones opcionales Multi-Semilla -->
      <div id="exportAdvancedOptionsAccordion" class="accordion studio-native-accordion mb14 hidden">
        <div class="accordion-item back2 border4 br10 overflow-hidden">
          <div class="accordion-header p12 flex-row center-between gap10">
            <span class="bold600 texto x14"><?= e(__('coloristia.export_advanced_options')) ?></span>
            <span class="studio-accordion-chevron back3 textc br8 flex-row center-center">
              <?= svg("angle-d", "palette-text-chevron-svg") ?>
            </span>
          </div>
          <div class="accordion-content hidden p12 border-t-4 flex-column gap10">
            <label class="flex-row center-start gap10 pointer texto x14">
              <input type="checkbox" id="exportIncludeRoleScales" class="pointer">
              <span><?= e(__('coloristia.export_include_roles')) ?></span>
            </label>
            <label class="flex-row center-start gap10 pointer texto x14">
              <input type="checkbox" id="exportIncludeNeutrals" class="pointer">
              <span><?= e(__('coloristia.export_include_neutrals')) ?></span>
            </label>
          </div>
        </div>
      </div>

      <div class="code-preview-container back8 border4 br8 overflow-hidden">
        <pre class="code-preview-pre floating-scroll texto font-mono x16 p16 m0" data-fs-width="6" data-fs-color="color6" data-fs-autohide="true"><code id="exportCodePreview">/* Generando código... */</code></pre>
      </div>

      <div class="flex-row center-between mt16 wrap gap10">
        <span id="exportFormatLabel" class="modal-helper-text textc font-mono">Formato: CSS Custom Properties (:root)</span>
        <div class="flex-row center-end gap8 wrap">
          <button type="button" id="downloadExportPngBtn" class="btn btn-outline btn-sm border4 border4-hover texto back-none br8 pointer" style="display: <?= $isProModal ? 'inline-flex' : 'none' ?>;">
            <span>Descargar PNG</span>
          </button>
          <button type="button" id="copyExportCodeBtn" class="btn-primary copy-code-btn copy-btn back6-hover textw bold600 br8 border-none pointer" data-copy-target="#exportCodePreview">
            <svg class="ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
              <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
            </svg>
            <span id="copyExportCodeBtnText">Copiar Código</span>
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<?php if ($showProModalUi): ?>
<!-- MODAL: PREMIUM TEASER -->
<div id="premiumTeaserModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="premiumTeaserTitle">
  <div class="modal-backdrop" data-close-modal="premiumTeaserModal"></div>
  <button type="button" class="modal-overlay-close" data-close-modal="premiumTeaserModal" aria-label="Cerrar">&times;</button>
  <div class="modal-card back1 border4 br14">
    <div class="modal-card-head border-b-4 flex-row center-between pt18 pb18 pl22 pr22">
      <h3 id="premiumTeaserTitle" class="modal-card-title x24 bold800 texto m0">Estudio Cromático Pro</h3>
      <button type="button" class="modal-close-btn textc back-none border-none pointer x24" data-close-modal="premiumTeaserModal" aria-label="Cerrar">&times;</button>
    </div>
    <div class="modal-card-body floating-scroll flex-column gap14" data-fs-width="6" data-fs-color="color6" data-fs-autohide="true">
      <div class="pro-teaser-banner border7 border-dashed br12 p16">
        <div class="flex-column gap4">
          <span class="pro-badge-pill bold600 ml0">Coloristia Pro</span>
          <strong id="premiumTeaserFeatureName" class="texto bold600">Estudio Cromático Completo</strong>
        </div>
      </div>
      <ul class="pro-benefits-list textc x18 flex-column gap8 m0 pl20">
        <li><strong class="bold600 texto">Motor perceptual OKLCH</strong> y escalas de hasta 20 variaciones uniformes.</li>
        <li><strong class="bold600 texto">Compositor Multi-Semilla (3+ colores)</strong> con Armonización Cruzada.</li>
        <li><strong class="bold600 texto">Vistas Pro:</strong> Rueda Cromática SVG interactiva, Live UI Mockup y Matriz WCAG + Daltonismo.</li>
        <li><strong class="bold600 texto">Sistema de Diseño:</strong> Neutrales Tintados (50–950), Semánticos y Gradientes.</li>
        <li><strong class="bold600 texto">Exportación avanzada:</strong> Tailwind v4 (@theme), SCSS, Figma W3C Tokens, SVG y Tarjeta PNG.</li>
      </ul>
      <div class="flex-row center-end gap10">
        <button type="button" class="btn btn-outline btn-sm border4 border4-hover texto back-none br8 pointer" data-close-modal="premiumTeaserModal">Seguir en Estándar</button>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if ($isAdminModal): ?>
<!-- MODAL: ADMIN ROLES ADITIVOS -->
<div id="adminRolesModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="adminRolesTitle">
  <div class="modal-backdrop" data-close-modal="adminRolesModal"></div>
  <button type="button" class="modal-overlay-close" data-close-modal="adminRolesModal" aria-label="Cerrar">&times;</button>
  <div class="modal-card modal-card-export back1 border4 br14">
    <div class="modal-card-head border-b-4 flex-row center-between pt18 pb18 pl22 pr22">
      <h3 id="adminRolesTitle" class="modal-card-title x24 bold800 texto m0">Gestión de Roles Aditivos (Admin)</h3>
      <button type="button" class="modal-close-btn textc back-none border-none pointer x24" data-close-modal="adminRolesModal" aria-label="Cerrar">&times;</button>
    </div>
    <div class="modal-card-body floating-scroll flex-column gap12" data-fs-width="6" data-fs-color="color6" data-fs-autohide="true">
      <p class="modal-helper-text textc m0">
        Activa o revoca roles aditivos por usuario (las capacidades se suman automáticamente).
      </p>
      <div id="adminRolesListContainer" class="flex-column gap10"></div>
    </div>
  </div>
</div>
<?php endif; ?>
