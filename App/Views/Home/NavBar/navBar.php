<?php
/**
 * Barra de navegación superior unificada de Coloristia.
 * Agrupa marca, disparador de drawer en Tablet/Móvil, selector segmentado de estudio,
 * acciones de exportación/proyectos, conmutador de tema claro/oscuro y cuenta.
 *
 * @var array|null $user
 * @var bool $isLoggedIn
 * @var bool|null $isPremium
 * @var bool|null $isAdmin
 * @var bool|null $showPremiumUi
 * @var bool|null $showProTools
 * @var string|null $activeMode
 * @var string|null $roleName
 */
$hasPremiumAccess = !empty($isPremium);
$hasAdminAccess = !empty($isAdmin);
$canShowStudioSwitch = !empty($showPremiumUi);
$showProToolsFlag = !empty($showProTools);
$currentMode = $activeMode ?? "standard";
?>
<header class="coloristia-nav-shell w100 back1 border-b-4 sticky-top">
  <div class="coloristia-nav w100 wpx-max1480 m-auto pl24 pr24 pl-mid-16 pr-mid-16 pl-sml-12 pr-sml-12 flex-row center-between gap12">
    <!-- Izquierda: Drawer trigger (Tablet/Móvil Paletas) + Marca -->
    <div class="nav-brand-group flex-row center-start gap10 min-w0">
      <button
        type="button"
        id="tabletStudioMenuToggle"
        class="studio-drawer-trigger no-desk-css back2 border4 texto br8 flex-row center-center pointer touch-target focus-ring6 tooltip bottom"
        data-drawer-open="studioSidebar"
        data-tooltip="<?= e(__('coloristia.tablet_menu_open')) ?>"
        aria-controls="studioSidebar"
        aria-label="<?= e(__('coloristia.tablet_menu_open')) ?>"
      >
        <span id="tabletSeedTabSwatch" class="tablet-seed-tab-swatch" aria-hidden="true"></span>
      </button>

      <a href="/" class="brand-link flex-row center-start gap8 no-decor focus-ring6 br8">
        <figure class="hpx28 brand-logo-wrap m0">
          <img src="<?= LOGOPAG ?>" alt="Coloristia" class="brand-logo-img" height="28">
        </figure>
        <h1 class="brand-title x18 semibold texto tracking-tight m0 line-h11">Coloristia</h1>
      </a>

      <?php if ($canShowStudioSwitch && $hasPremiumAccess): ?>
        <button
          type="button"
          id="studioModeToggleBtn"
          class="studio-mode-switch no-phone-css back2 border4 texto x12 medium br6 pointer focus-ring6 <?= $currentMode === 'premium' ? 'is-premium' : '' ?>"
        >
          <span><?= $currentMode === 'premium' ? e(__('coloristia.mode_premium')) : e(__('coloristia.mode_standard')) ?></span>
        </button>
      <?php elseif ($canShowStudioSwitch): ?>
        <button
          type="button"
          id="openProBenefitsBtn"
          class="studio-mode-switch no-phone-css back2 border4 texto x12 medium br6 pointer focus-ring6"
        >
          <span><?= e(__('coloristia.standard_short')) ?></span>
          <span class="pro-badge-pill">Pro</span>
        </button>
      <?php endif; ?>
    </div>

    <!-- Centro: Selector segmentado real de Estudio (Paletas | Multi-Semilla) -->
    <nav
      class="workspace-segmented no-phone-css back2 border4 br8 p4 flex-row center-center gap4"
      id="workspaceSwitcherBar"
      role="tablist"
      aria-label="<?= e(__('coloristia.studio_palettes_full')) ?>"
    >
      <button
        type="button"
        id="workspaceTabPalettes"
        class="workspace-seg-btn is-active back1 texto x13 medium br6 pointer focus-ring6"
        data-switch-workspace="palettes"
        role="tab"
        aria-selected="true"
      >
        <?= e(__('coloristia.switch_to_palettes')) ?>
      </button>
      <button
        type="button"
        id="workspaceTabMultiSeed"
        class="workspace-seg-btn textc x13 medium br6 pointer focus-ring6"
        data-switch-workspace="multi-seed"
        role="tab"
        aria-selected="false"
      >
        <?= e(__('coloristia.switch_to_multiseed')) ?>
      </button>
    </nav>

    <!-- Derecha: Herramientas de estudio + Toggle Claro/Oscuro + Cuenta -->
    <div class="nav-actions controls-top-actions flex-row center-end gap8">
      <?php if ($showProToolsFlag): ?>
        <button
          type="button"
          id="openImageExtractorBtn"
          class="btn-nav no-phone-css back2 border4 texto br8 x13 medium flex-row center-center gap6 pointer focus-ring6 hidden"
          data-studio-scope="multi"
        >
          <?= svg("images", "ico") ?>
          <span class="no-tablet-css"><?= e(__('coloristia.image_btn')) ?></span>
        </button>
        <button
          type="button"
          id="openCuratedGalleryBtn"
          class="btn-nav no-phone-css back2 border4 texto br8 x13 medium flex-row center-center gap6 pointer focus-ring6 hidden"
          data-studio-scope="multi"
        >
          <?= svg("palette", "ico") ?>
          <span class="no-tablet-css"><?= e(__('coloristia.curated_btn')) ?></span>
        </button>
      <?php endif; ?>

      <button
        type="button"
        id="openExportModalBtn"
        class="btn-nav no-phone-css back2 border4 texto br8 x13 medium flex-row center-center gap6 pointer focus-ring6 tooltip bottom"
        data-tooltip="<?= e(__('coloristia.export_btn')) ?>"
        aria-label="<?= e(__('coloristia.export_btn')) ?>"
      >
        <?= svg("code-solid", "ico") ?>
        <span class="no-tablet-css"><?= e(__('coloristia.export_btn')) ?></span>
      </button>

      <button
        type="button"
        id="openProjectsModalBtn"
        class="btn-nav no-phone-css back2 border4 texto br8 x13 medium flex-row center-center gap6 pointer focus-ring6 tooltip bottom"
        data-tooltip="<?= e(__('coloristia.my_palettes_btn')) ?>"
        aria-label="<?= e(__('coloristia.my_palettes_btn')) ?>"
      >
        <?= svg("bookmark", "ico") ?>
        <span class="no-tablet-css"><?= e(__('coloristia.my_palettes_btn')) ?></span>
      </button>

      <?php if ($hasAdminAccess): ?>
        <button
          type="button"
          id="openAdminRolesBtn"
          class="btn-nav no-phone-css back2 border4 texto br8 x13 medium flex-row center-center gap6 pointer focus-ring6"
        >
          <?= svg("sliders", "ico") ?>
          <span class="no-tablet-css"><?= e(__('coloristia.roles_btn')) ?></span>
        </button>
      <?php endif; ?>

      <!-- Conmutador de Tema Claro / Oscuro (darkMode.js) -->
      <button
        type="button"
        id="themeModeToggleBtn"
        class="dark-mode-toggle btn-icon-nav back2 border4 texto br8 flex-row center-center pointer touch-target focus-ring6 tooltip bottom"
        data-tooltip="<?= e(__('coloristia.theme_toggle_label')) ?>"
        aria-label="<?= e(__('coloristia.theme_toggle_label')) ?>"
      >
        <span class="dm-icon-light flex-row center-center" aria-hidden="true"><?= svg("moon", "ico") ?></span>
        <span class="dm-icon-dark flex-row center-center" aria-hidden="true"><?= svg("sun", "ico") ?></span>
      </button>

      <?php if ($isLoggedIn && !empty($user)): ?>
        <span class="nav-user-pill no-phone-css back2 border4 br8 pl10 pr10 textc x13 medium truncate">
          <?= e($user['username'] ?? 'Usuario') ?>
        </span>
        <form action="<?= e(route('auth.logout')) ?>" method="POST" class="m0 inline">
          <?= csrf_field() ?>
          <button type="submit" class="btn-nav back2 border4 texto br8 x13 medium pointer touch-target focus-ring6">
            <?= e(__('coloristia.nav_logout')) ?>
          </button>
        </form>
      <?php else: ?>
        <button type="button" id="openLoginModalBtn" class="btn-nav back-none border4 texto br8 x13 medium pointer touch-target focus-ring6">
          <?= e(__('coloristia.nav_login')) ?>
        </button>
        <button type="button" id="openRegisterModalBtn" class="btn-nav-primary back6 textw border-none br8 x13 medium pointer touch-target focus-ring6 no-phone-css">
          <?= e(__('coloristia.nav_register')) ?>
        </button>
      <?php endif; ?>
    </div>
  </div>

  <!-- Sub-barra compacta exclusiva de Móvil: Selector segmentado Paletas | Multi-Semilla -->
  <div class="mobile-workspace-strip no-desk-css no-tablet-css w100 pl12 pr12 pb8">
    <div class="mobile-workspace-segmented back2 border4 br8 p4 grid col2 gap4" role="tablist" aria-label="<?= e(__('coloristia.studio_palettes_full')) ?>">
      <button
        type="button"
        class="workspace-seg-btn is-active back1 texto x13 medium br6 pointer touch-target focus-ring6"
        data-switch-workspace="palettes"
        role="tab"
        aria-selected="true"
      >
        <?= e(__('coloristia.switch_to_palettes')) ?>
      </button>
      <button
        type="button"
        class="workspace-seg-btn textc x13 medium br6 pointer touch-target focus-ring6"
        data-switch-workspace="multi-seed"
        role="tab"
        aria-selected="false"
      >
        <?= e(__('coloristia.switch_to_multiseed')) ?>
      </button>
    </div>
  </div>
</header>
