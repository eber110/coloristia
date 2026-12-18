<?php
/**
 * Orquestador principal de la vista Home de Coloristia.
 *
 * @var array|null $user
 * @var bool $isLoggedIn
 * @var string $colorSystem
 * @var array<int, string>|null $roles
 * @var array<int, string>|null $capabilities
 * @var string|null $roleName
 * @var bool|null $isPremium
 * @var bool|null $isAdmin
 * @var string|null $activeMode
 * @var string|null $preferredEngine
 * @var string|null $preferredView
 */
$rolesList = isset($roles) && is_array($roles) ? $roles : ["guest"];
$capsList = isset($capabilities) && is_array($capabilities) ? $capabilities : [];
$modeAttr = $activeMode ?? "standard";
$engineAttr = $preferredEngine ?? "hsv";
$viewAttr = $preferredView ?? "strips";
$isPremiumFlag = !empty($isPremium);
$isAdminFlag = !empty($isAdmin);
$premiumEnabledFlag = !empty($premiumEnabled);
$showPremiumUiFlag = isset($showPremiumUi) ? (bool)$showPremiumUi : $premiumEnabledFlag;
$hasFullStudioFlag = isset($hasFullStudio) ? (bool)$hasFullStudio : ($isPremiumFlag && $modeAttr === "premium");
$showStudioFeaturesFlag = isset($showStudioFeatures) ? (bool)$showStudioFeatures : ($hasFullStudioFlag || $showPremiumUiFlag);
$isProModeFlag = $hasFullStudioFlag;
?>
<div
  class="coloristia-wrapper body-back flex-column relative overflowX"
  id="coloristiaWrapper"
  data-logged-in="<?= $isLoggedIn ? '1' : '0' ?>"
  data-color-system="<?= e($colorSystem) ?>"
  data-mode="<?= e($modeAttr) ?>"
  data-engine="<?= e($engineAttr) ?>"
  data-view="<?= e($viewAttr) ?>"
  data-workspace="palettes"
  data-is-premium="<?= $isPremiumFlag ? '1' : '0' ?>"
  data-is-admin="<?= $isAdminFlag ? '1' : '0' ?>"
  data-premium-enabled="<?= $premiumEnabledFlag ? '1' : '0' ?>"
  data-role-name="<?= e((string)($roleName ?? 'guest')) ?>"
  data-roles="<?= e(json_encode($rolesList)) ?>"
  data-capabilities="<?= e(json_encode($capsList)) ?>"
>
  <?php
    _part("Home.navBar", [
      "user"          => $user,
      "isLoggedIn"    => $isLoggedIn,
      "isPremium"     => $isPremiumFlag,
      "isAdmin"       => $isAdminFlag,
      "showPremiumUi" => $showPremiumUiFlag,
      "showProTools"  => $isProModeFlag,
      "activeMode"    => $modeAttr,
      "roleName"      => $roleName ?? "guest",
    ]);
  ?>

  <div class="studio-page-frame w100 wpx-max1480 m-auto pl24 pr24 pl-mid-16 pr-mid-16 pl-sml-12 pr-sml-12 pt16 pb48">
    <div class="studio-shell" id="studioShell">
      <!-- Rail lateral sticky en Escritorio (>= 993px) y drawer.js izquierdo en Tablet/Móvil (<= 992px) -->
      <aside
        class="studio-sidebar fme-drawer floating-scroll hidden flex-column gap12"
        id="studioSidebar"
        data-drawer
        data-position="left"
        data-sticky="true"
        data-top-gap="72"
        data-bottom-gap="20"
        data-mobile-width="992"
        data-fs-width="6"
        data-fs-color="color5"
        aria-label="<?= e(__('coloristia.tablet_menu_title')) ?>"
      >
        <div id="studioSidebarInner" class="studio-sidebar-inner flex-column gap12">
          <!-- Cabecera de cierre exclusiva del drawer en Tablet/Móvil -->
          <div class="studio-drawer-header no-desk-css flex-row center-between gap8 pb12 border-b-4">
            <span class="x16 semibold texto"><?= e(__('coloristia.tablet_menu_title')) ?></span>
            <button
              type="button"
              class="studio-icon-close back2 border4 texto br8 touch-target flex-row center-center pointer focus-ring6"
              data-drawer-close
              aria-label="<?= e(__('coloristia.tablet_menu_close')) ?>"
            >
              <?= svg("xmark", "ico") ?>
            </button>
          </div>

          <?php
            _part("Home.heroSeed", [
              "showPremiumUi" => $showPremiumUiFlag,
              "hasFullStudio" => $hasFullStudioFlag,
            ]);
            if ($showStudioFeaturesFlag) {
              _part("Home.wheelPanel", [
                "isPremium"          => $isPremiumFlag,
                "showPremiumUi"      => $showPremiumUiFlag,
                "showStudioFeatures" => $showStudioFeaturesFlag,
                "hasFullStudio"      => $hasFullStudioFlag,
                "activeMode"         => $modeAttr,
              ]);
            }
            _part("Home.sidebarPalette");
          ?>
        </div>
      </aside>

      <!-- Lienzo principal de trabajo -->
      <main class="studio-canvas flex-column gap16" id="studioCanvas">
        <?php
          _part("Home.seedControls", [
            "colorSystem"        => $colorSystem,
            "preferredEngine"    => $engineAttr,
            "isPremium"          => $isPremiumFlag,
            "showPremiumUi"      => $showPremiumUiFlag,
            "showStudioFeatures" => $showStudioFeaturesFlag,
            "hasFullStudio"      => $hasFullStudioFlag,
            "activeMode"         => $modeAttr,
          ]);
          _part("Home.harmonies", [
            "isLoggedIn"         => $isLoggedIn,
            "isPremium"          => $isPremiumFlag,
            "showPremiumUi"      => $showPremiumUiFlag,
            "showStudioFeatures" => $showStudioFeaturesFlag,
            "hasFullStudio"      => $hasFullStudioFlag,
            "activeMode"         => $modeAttr,
          ]);
          if ($showStudioFeaturesFlag) {
            _part("Home.extendedPalettes", [
              "isPremium"          => $isPremiumFlag,
              "showPremiumUi"      => $showPremiumUiFlag,
              "showStudioFeatures" => $showStudioFeaturesFlag,
              "hasFullStudio"      => $hasFullStudioFlag,
              "activeMode"         => $modeAttr,
            ]);
          }
        ?>
      </main>
    </div>
  </div>

  <!-- Barra inferior táctil fija exclusiva de Móvil (<= 576px) -->
  <nav
    id="mobileBottomDock"
    class="mobile-bottom-dock no-desk-css no-tablet-css back1 border-t-4 flex-row center-around"
    aria-label="<?= e(__('coloristia.controls_drawer_title')) ?>"
  >
    <button type="button" class="mobile-dock-btn texto flex-column center-center gap4 pointer touch-target focus-ring6" data-mobile-trigger="random">
      <?= svg("palette", "ico") ?>
      <span class="x11 medium"><?= e(__('coloristia.mobile_dock_random')) ?></span>
    </button>
    <button type="button" class="mobile-dock-btn texto flex-column center-center gap4 pointer touch-target focus-ring6" data-mobile-trigger="undo">
      <?= svg("angle-l", "ico") ?>
      <span class="x11 medium"><?= e(__('coloristia.mobile_dock_undo')) ?></span>
    </button>
    <button
      type="button"
      class="mobile-dock-btn texto flex-column center-center gap4 pointer touch-target focus-ring6"
      data-drawer-open="seedControlsDock"
      aria-controls="seedControlsDock"
    >
      <?= svg("sliders", "ico") ?>
      <span class="x11 medium"><?= e(__('coloristia.mobile_dock_controls')) ?></span>
    </button>
    <button type="button" class="mobile-dock-btn texto flex-column center-center gap4 pointer touch-target focus-ring6" data-mobile-trigger="export">
      <?= svg("code-solid", "ico") ?>
      <span class="x11 medium"><?= e(__('coloristia.mobile_dock_export')) ?></span>
    </button>
    <button type="button" class="mobile-dock-btn texto flex-column center-center gap4 pointer touch-target focus-ring6" data-mobile-trigger="projects">
      <?= svg("bookmark", "ico") ?>
      <span class="x11 medium"><?= e(__('coloristia.mobile_dock_palettes')) ?></span>
    </button>
  </nav>

  <?php
    _part("Home.modals", [
      "user"               => $user,
      "isLoggedIn"         => $isLoggedIn,
      "isPremium"          => $isPremiumFlag,
      "isAdmin"            => $isAdminFlag,
      "premiumEnabled"     => $premiumEnabledFlag,
      "showPremiumUi"      => $showPremiumUiFlag,
      "showStudioFeatures" => $showStudioFeaturesFlag,
      "hasFullStudio"      => $hasFullStudioFlag,
      "activeMode"         => $modeAttr,
    ]);
    if ($isProModeFlag) {
      _part("Home.imageExtractor", [
        "isPremium"          => $isPremiumFlag,
        "showPremiumUi"      => $showPremiumUiFlag,
        "showStudioFeatures" => $showStudioFeaturesFlag,
        "hasFullStudio"      => $hasFullStudioFlag,
        "activeMode"         => $modeAttr,
      ]);
      _part("Home.curatedGallery");
    }
    _part("Home.footer");
  ?>
</div>
