<?php
/**
 * Modales de Coloristia: Mis Paletas, Iniciar Sesión, Registro, Exportar, Pro y Admin Roles.
 *
 * @var array|null $user
 * @var bool $isLoggedIn
 * @var bool|null $isPremium
 * @var bool|null $isAdmin
 * @var bool|null $premiumEnabled
 * @var bool|null $showPremiumUi
 * @var bool|null $showStudioFeatures
 * @var bool|null $hasFullStudio
 * @var string|null $activeMode
 */
$isProModal = isset($hasFullStudio) ? (bool)$hasFullStudio : (!empty($isPremium) && (($activeMode ?? "standard") === "premium"));
$isAdminModal = !empty($isAdmin);
$showProModalUi = !empty($showPremiumUi);
$showAdvancedExport = isset($showStudioFeatures) ? (bool)$showStudioFeatures : ($isProModal || $showProModalUi);
$showProBadges = $showProModalUi && !$isProModal;
$isPremiumDormant = empty($premiumEnabled);
?>

<!-- MODAL: MIS PALETAS -->
<div id="projectsModal" class="modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="projectsModalTitle">
  <div class="modal-backdrop" data-close-modal="projectsModal"></div>
  <div class="modal-card back1 border4 br16">
    <div class="modal-card-head border-b-4 flex-row center-between pt16 pb16 pl20 pr20">
      <h3 id="projectsModalTitle" class="modal-card-title x18 semibold texto m0"><?= e(__('coloristia.projects_modal_title')) ?></h3>
      <button type="button" class="modal-close-btn textc back-none border-none pointer br8 touch-target flex-row center-center focus-ring6" data-close-modal="projectsModal" aria-label="<?= e(__('coloristia.close_label')) ?>">
        <?= svg("xmark", "ico") ?>
      </button>
    </div>
    <div class="modal-card-body floating-scroll" data-fs-width="6" data-fs-color="color5">
      <?php if (!$isLoggedIn): ?>
        <div class="text-center pt16 pb16 flex-column gap12 center-center">
          <p class="modal-helper-text x14 textc m0"><?= e(__('coloristia.projects_login_prompt')) ?></p>
          <button type="button" id="projectsLoginCtaBtn" class="btn-primary back6 textw medium br8 border-none pointer focus-ring6" data-close-modal="projectsModal">
            <?= e(__('coloristia.login_modal_title')) ?>
          </button>
        </div>
      <?php else: ?>
        <div class="mb12">
          <input
            type="search"
            id="projectSearchInput"
            class="input-control back3 border4 texto br8 w100 x14 focus-ring6"
            placeholder="<?= e(__('coloristia.project_search_placeholder')) ?>"
            aria-label="<?= e(__('coloristia.project_search_placeholder')) ?>"
          >
        </div>
        <div id="projectsListContainer" class="flex-column gap8"></div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- MODAL: INICIAR SESIÓN -->
<div id="loginModal" class="modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="loginModalTitle">
  <div class="modal-backdrop" data-close-modal="loginModal"></div>
  <div class="modal-card back1 border4 br16">
    <div class="modal-card-head border-b-4 flex-row center-between pt16 pb16 pl20 pr20">
      <h3 id="loginModalTitle" class="modal-card-title x18 semibold texto m0"><?= e(__('coloristia.login_modal_title')) ?></h3>
      <button type="button" class="modal-close-btn textc back-none border-none pointer br8 touch-target flex-row center-center focus-ring6" data-close-modal="loginModal" aria-label="<?= e(__('coloristia.close_label')) ?>">
        <?= svg("xmark", "ico") ?>
      </button>
    </div>
    <div class="modal-card-body floating-scroll" data-fs-width="6" data-fs-color="color5">
      <form id="loginForm" class="flex-column gap14">
        <?= csrf_field() ?>

        <div class="flex-column gap6">
          <label for="loginIdentifier" class="control-label x13 textc"><?= e(__('coloristia.login_identifier_label')) ?></label>
          <input type="text" id="loginIdentifier" name="identifier" class="input-control back3 border4 texto br8 w100 x15 focus-ring6" required placeholder="<?= e(__('coloristia.login_identifier_placeholder')) ?>" autocomplete="username">
        </div>

        <div class="flex-column gap6">
          <label for="loginPassword" class="control-label x13 textc"><?= e(__('coloristia.login_password_label')) ?></label>
          <input type="password" id="loginPassword" name="password" class="password-input w100" required placeholder="••••••••" autocomplete="current-password">
        </div>

        <button type="submit" class="btn-primary back6 textw w100 medium br8 border-none pointer focus-ring6">
          <?= e(__('coloristia.login_submit_btn')) ?>
        </button>

        <p class="modal-helper-text text-center x13 textc mt4 m0">
          <?= e(__('coloristia.login_no_account')) ?>
          <button type="button" id="switchToRegisterBtn" class="back-none border-none pointer underline color7 medium focus-ring6">
            <?= e(__('coloristia.login_register_link')) ?>
          </button>
        </p>
      </form>
    </div>
  </div>
</div>

<!-- MODAL: REGISTRO -->
<div id="registerModal" class="modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="registerModalTitle">
  <div class="modal-backdrop" data-close-modal="registerModal"></div>
  <div class="modal-card back1 border4 br16">
    <div class="modal-card-head border-b-4 flex-row center-between pt16 pb16 pl20 pr20">
      <h3 id="registerModalTitle" class="modal-card-title x18 semibold texto m0"><?= e(__('coloristia.register_modal_title')) ?></h3>
      <button type="button" class="modal-close-btn textc back-none border-none pointer br8 touch-target flex-row center-center focus-ring6" data-close-modal="registerModal" aria-label="<?= e(__('coloristia.close_label')) ?>">
        <?= svg("xmark", "ico") ?>
      </button>
    </div>
    <div class="modal-card-body floating-scroll" data-fs-width="6" data-fs-color="color5">
      <form id="registerForm" class="flex-column gap14">
        <?= csrf_field() ?>

        <?php if ($isPremiumDormant): ?>
          <p class="modal-helper-text x13 textc back2 border4 br8 p12 m0">
            <?= e(__('coloristia.register_free_studio_hint')) ?>
          </p>
        <?php endif; ?>

        <div class="flex-column gap6">
          <label for="registerUsername" class="control-label x13 textc"><?= e(__('coloristia.register_username_label')) ?></label>
          <input type="text" id="registerUsername" name="username" class="input-control back3 border4 texto br8 w100 x15 focus-ring6" required placeholder="<?= e(__('coloristia.register_username_placeholder')) ?>" minlength="3" autocomplete="username">
        </div>

        <div class="flex-column gap6">
          <label for="registerEmail" class="control-label x13 textc"><?= e(__('coloristia.register_email_label')) ?></label>
          <input type="email" id="registerEmail" name="email" class="input-control back3 border4 texto br8 w100 x15 focus-ring6" required placeholder="<?= e(__('coloristia.register_email_placeholder')) ?>" autocomplete="email">
        </div>

        <div class="flex-column gap6">
          <label for="registerPassword" class="control-label x13 textc"><?= e(__('coloristia.login_password_label')) ?></label>
          <input type="password" id="registerPassword" name="password" class="password-input w100" data-strength="true" required placeholder="<?= e(__('coloristia.register_password_placeholder')) ?>" minlength="6" autocomplete="new-password">
        </div>

        <div class="flex-column gap6">
          <label for="registerColorSystem" class="control-label x13 textc"><?= e(__('coloristia.register_system_label')) ?></label>
          <select id="registerColorSystem" name="color_system" class="select-control back3 border4 texto br8 w100 x14 focus-ring6">
            <option value="hex">HEX (#RRGGBB)</option>
            <option value="rgb">RGB (r, g, b)</option>
            <option value="hsl">HSL (h, s%, l%)</option>
            <option value="hsv">HSV (h, s%, v%)</option>
            <option value="cmyk">CMYK (c%, m%, y%, k%)</option>
            <option value="oklch">OKLCH (l c h)</option>
          </select>
        </div>

        <button type="submit" class="btn-primary back6 textw w100 medium br8 border-none pointer focus-ring6">
          <?= e(__('coloristia.register_submit_btn')) ?>
        </button>

        <p class="modal-helper-text text-center x13 textc mt4 m0">
          <?= e(__('coloristia.register_has_account')) ?>
          <button type="button" id="switchToLoginBtn" class="back-none border-none pointer underline color7 medium focus-ring6">
            <?= e(__('coloristia.register_login_link')) ?>
          </button>
        </p>
      </form>
    </div>
  </div>
</div>

<!-- MODAL: EXPORTAR CÓDIGO -->
<div id="exportModal" class="modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="exportModalTitle">
  <div class="modal-backdrop" data-close-modal="exportModal"></div>
  <div class="modal-card modal-card-export back1 border4 br16">
    <div class="modal-card-head border-b-4 flex-row center-between pt16 pb16 pl20 pr20">
      <div class="flex-row center-start wrap gap8">
        <h3 id="exportModalTitle" class="modal-card-title x18 semibold texto m0"><?= e(__('coloristia.export_modal_title')) ?></h3>
        <span id="exportWorkspaceBadge" class="back2 border4 br6 pl8 pr8 pt4 pb4 textc x12 font-mono"><?= e(__('coloristia.studio_palettes')) ?></span>
      </div>
      <button type="button" class="modal-close-btn textc back-none border-none pointer br8 touch-target flex-row center-center focus-ring6" data-close-modal="exportModal" aria-label="<?= e(__('coloristia.close_label')) ?>">
        <?= svg("xmark", "ico") ?>
      </button>
    </div>
    <div class="modal-card-body floating-scroll" data-fs-width="6" data-fs-color="color5">
      <div class="export-controls-bar border-b-4 pb12 mb12 flex-row center-between wrap gap10">
        <div class="export-tabs flex-row center-start wrap gap6">
          <button type="button" class="export-tab-btn is-active back6 textw medium br6 x13 pointer focus-ring6" data-export-format="css">CSS Variables</button>
          <button type="button" class="export-tab-btn textc br6 x13 medium pointer focus-ring6" data-export-format="tailwind">Tailwind v3</button>
          <?php if ($showAdvancedExport): ?>
            <button type="button" class="export-tab-btn textc br6 x13 medium pointer focus-ring6" data-export-format="tailwind4">
              Tailwind v4<?php if ($showProBadges): ?> <span class="pro-badge-pill">Pro</span><?php endif; ?>
            </button>
            <button type="button" class="export-tab-btn textc br6 x13 medium pointer focus-ring6" data-export-format="scss">
              SCSS<?php if ($showProBadges): ?> <span class="pro-badge-pill">Pro</span><?php endif; ?>
            </button>
          <?php endif; ?>
          <button type="button" class="export-tab-btn textc br6 x13 medium pointer focus-ring6" data-export-format="json">JSON Tokens</button>
          <?php if ($showAdvancedExport): ?>
            <button type="button" class="export-tab-btn textc br6 x13 medium pointer focus-ring6" data-export-format="figma">
              Figma DTCG<?php if ($showProBadges): ?> <span class="pro-badge-pill">Pro</span><?php endif; ?>
            </button>
            <button type="button" class="export-tab-btn textc br6 x13 medium pointer focus-ring6" data-export-format="svg">
              SVG<?php if ($showProBadges): ?> <span class="pro-badge-pill">Pro</span><?php endif; ?>
            </button>
          <?php endif; ?>
        </div>

        <div class="flex-row center-start gap8">
          <label for="exportScopeSelect" class="control-label x13 textc nowrap"><?= e(__('coloristia.export_scope_label')) ?></label>
          <select id="exportScopeSelect" class="select-control back3 border4 texto br8 x14 focus-ring6">
            <option value="all"><?= e(__('coloristia.export_scope_all')) ?></option>
            <optgroup label="<?= e(__('coloristia.export_scope_group')) ?>">
              <option value="monochromatic"><?= e(__('coloristia.harmony_monochromatic')) ?></option>
              <option value="complementary"><?= e(__('coloristia.harmony_complementary')) ?></option>
              <option value="analogousStandard"><?= e(__('coloristia.harmony_analogousStandard')) ?></option>
              <option value="triad"><?= e(__('coloristia.harmony_triad')) ?></option>
              <option value="splitComplementary"><?= e(__('coloristia.harmony_splitComplementary')) ?></option>
              <option value="analogousExtended"><?= e(__('coloristia.harmony_analogousExtended')) ?></option>
              <option value="analogousAccented"><?= e(__('coloristia.harmony_analogousAccented')) ?></option>
              <option value="tetradRectangular"><?= e(__('coloristia.harmony_tetradRectangular')) ?></option>
              <option value="tetradSquare"><?= e(__('coloristia.harmony_tetradSquare')) ?></option>
              <option value="pentagon"><?= e(__('coloristia.harmony_pentagon')) ?></option>
              <option value="hexagon"><?= e(__('coloristia.harmony_hexagon')) ?></option>
              <option value="goldenRatio"><?= e(__('coloristia.harmony_goldenRatio')) ?></option>
            </optgroup>
          </select>
        </div>
      </div>

      <div id="exportAdvancedOptionsAccordion" class="accordion studio-native-accordion mb12 hidden">
        <div class="accordion-item back2 border4 br8 overflow-hidden">
          <div class="accordion-header p12 flex-row center-between gap10 pointer">
            <span class="medium texto x13"><?= e(__('coloristia.export_advanced_options')) ?></span>
            <span class="studio-accordion-chevron back3 textc br6 flex-row center-center">
              <?= svg("angle-d", "palette-text-chevron-svg") ?>
            </span>
          </div>
          <div class="accordion-content hidden p12 border-t-4 flex-column gap8">
            <label class="flex-row center-start gap8 pointer texto x13">
              <input type="checkbox" id="exportIncludeRoleScales" class="pointer accent6">
              <span><?= e(__('coloristia.export_include_roles')) ?></span>
            </label>
            <label class="flex-row center-start gap8 pointer texto x13">
              <input type="checkbox" id="exportIncludeNeutrals" class="pointer accent6">
              <span><?= e(__('coloristia.export_include_neutrals')) ?></span>
            </label>
          </div>
        </div>
      </div>

      <div class="code-preview-container back8 border4 br8 overflow-hidden">
        <pre class="code-preview-pre floating-scroll texto font-mono tabular-nums x13 p16 m0" data-fs-width="6" data-fs-color="color5"><code id="exportCodePreview"><?= e(__('coloristia.export_generating')) ?></code></pre>
      </div>

      <div class="flex-row center-between mt12 wrap gap10">
        <span id="exportFormatLabel" class="modal-helper-text x12 textc font-mono"><?= e(__('coloristia.export_format_css')) ?></span>
        <div class="flex-row center-end gap8 wrap">
          <button type="button" id="downloadExportPngBtn" class="btn-nav back2 border4 texto br8 x13 medium pointer focus-ring6" style="display: <?= $isProModal ? 'inline-flex' : 'none' ?>;">
            <span><?= e(__('coloristia.download_png')) ?></span>
          </button>
          <button type="button" id="copyExportCodeBtn" class="btn-primary copy-code-btn copy-btn back6 textw medium br8 border-none pointer focus-ring6" data-copy-target="#exportCodePreview">
            <?= svg("code-solid", "ico") ?>
            <span id="copyExportCodeBtnText"><?= e(__('coloristia.copy_code_btn')) ?></span>
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<?php if ($showProModalUi): ?>
<!-- MODAL: PRO TEASER -->
<div id="premiumTeaserModal" class="modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="premiumTeaserTitle">
  <div class="modal-backdrop" data-close-modal="premiumTeaserModal"></div>
  <div class="modal-card back1 border4 br16">
    <div class="modal-card-head border-b-4 flex-row center-between pt16 pb16 pl20 pr20">
      <h3 id="premiumTeaserTitle" class="modal-card-title x18 semibold texto m0"><?= e(__('coloristia.premium_teaser_title')) ?></h3>
      <button type="button" class="modal-close-btn textc back-none border-none pointer br8 touch-target flex-row center-center focus-ring6" data-close-modal="premiumTeaserModal" aria-label="<?= e(__('coloristia.close_label')) ?>">
        <?= svg("xmark", "ico") ?>
      </button>
    </div>
    <div class="modal-card-body floating-scroll flex-column gap12" data-fs-width="6" data-fs-color="color5">
      <div class="pro-teaser-banner border4 border-dashed br8 p12 flex-column gap4">
        <span class="pro-badge-pill">Coloristia Pro</span>
        <strong id="premiumTeaserFeatureName" class="texto semibold x15"><?= e(__('coloristia.premium_teaser_title')) ?></strong>
      </div>
      <p class="x14 textc m0"><?= e(__('coloristia.register_free_studio_hint')) ?></p>
      <div class="flex-row center-end gap8">
        <button type="button" class="btn-nav back2 border4 texto br8 x13 medium pointer focus-ring6" data-close-modal="premiumTeaserModal">
          <?= e(__('coloristia.keep_standard_btn')) ?>
        </button>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if ($isAdminModal): ?>
<!-- MODAL: ADMIN ROLES ADITIVOS -->
<div id="adminRolesModal" class="modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="adminRolesTitle">
  <div class="modal-backdrop" data-close-modal="adminRolesModal"></div>
  <div class="modal-card modal-card-export back1 border4 br16">
    <div class="modal-card-head border-b-4 flex-row center-between pt16 pb16 pl20 pr20">
      <h3 id="adminRolesTitle" class="modal-card-title x18 semibold texto m0"><?= e(__('coloristia.admin_roles_title')) ?></h3>
      <button type="button" class="modal-close-btn textc back-none border-none pointer br8 touch-target flex-row center-center focus-ring6" data-close-modal="adminRolesModal" aria-label="<?= e(__('coloristia.close_label')) ?>">
        <?= svg("xmark", "ico") ?>
      </button>
    </div>
    <div class="modal-card-body floating-scroll flex-column gap12" data-fs-width="6" data-fs-color="color5">
      <p class="modal-helper-text x13 textc m0"><?= e(__('coloristia.admin_roles_desc')) ?></p>
      <div id="adminRolesListContainer" class="flex-column gap8"></div>
    </div>
  </div>
</div>
<?php endif; ?>
