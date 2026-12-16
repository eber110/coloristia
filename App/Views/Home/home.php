<?php
/**
 * Main orchestrator view for Coloristia.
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
$viewAttr = $preferredView ?? "columns";
$isPremiumFlag = !empty($isPremium);
$isAdminFlag = !empty($isAdmin);
$premiumEnabledFlag = !empty($premiumEnabled);
$showPremiumUiFlag = isset($showPremiumUi) ? (bool)$showPremiumUi : $premiumEnabledFlag;
$hasFullStudioFlag = isset($hasFullStudio) ? (bool)$hasFullStudio : ($isPremiumFlag && $modeAttr === "premium");
$showStudioFeaturesFlag = isset($showStudioFeatures) ? (bool)$showStudioFeatures : ($hasFullStudioFlag || $showPremiumUiFlag);
// Herramientas avanzadas del estudio (Imagen, Curadas, etc.): habilitadas con acceso completo al estudio.
$isProModeFlag = $hasFullStudioFlag;
?>
<style>
  html.js-loading .coloristia-wrapper {
    opacity: 0;
    visibility: hidden;
  }
  .coloristia-wrapper {
    transition: opacity 0.16s ease, background-color 0.35s ease;
  }
</style>
<script>
  if (document.body && !document.body.id) {
    document.body.id = 'body';
  }
</script>
<div
  class="coloristia-wrapper body-back flex-column relative"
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
  <div class="ambient-glow ambient-glow-primary" id="ambientGlow1" aria-hidden="true"></div>
  <div class="ambient-glow ambient-glow-secondary" id="ambientGlow2" aria-hidden="true"></div>
  <div class="ambient-glow ambient-glow-tertiary" id="ambientGlow3" aria-hidden="true"></div>
  <div class="container-xl relative z1 pl24 pr24 pl-mid-16 pr-mid-16 pl-sml-12 pr-sml-12">
    <?php
      _part("Home.navBar", [
        "user"          => $user,
        "isLoggedIn"    => $isLoggedIn,
        "isPremium"     => $isPremiumFlag,
        "isAdmin"       => $isAdminFlag,
        "showPremiumUi" => $showPremiumUiFlag,
        "activeMode"    => $modeAttr,
        "roleName"      => $roleName ?? "guest",
      ]);
    ?>
    <!-- Pestaña fija superior-izquierda con círculo de semilla activa (solo Tablet en Estudio de Paletas) -->
    <button
      type="button"
      id="tabletStudioMenuToggle"
      class="hamburger-toggle tablet-seed-tab no-desk-css no-phone-css back2 border4 border4-hover texto flex-row center-center gap6 pointer"
      data-target="#studioSidebar"
      aria-controls="studioSidebar"
      aria-expanded="false"
      aria-label="<?= e(__('coloristia.tablet_menu_open')) ?>"
      title="<?= e(__('coloristia.tablet_menu_open')) ?>"
    >
      <span id="tabletSeedTabSwatch" class="tablet-seed-tab-swatch" aria-hidden="true"></span>
      <span class="tablet-seed-tab-cue textc flex-row center-center" aria-hidden="true">
        <?= svg("angle-r", "wpx12 hpx12") ?>
      </span>
    </button>

    <div class="studio-shell mt16" id="studioShell">
      <!-- Menú lateral sticky en escritorio (sidebar.js) y drawer hamburguesa en tablet (hamburgerMenu.js) exclusivo de Estudio de Paletas -->
      <aside
        class="studio-sidebar hamburger-menu from-left with-overlay hidden flex-column gap16"
        id="studioSidebar"
        data-sticky="true"
        data-top-gap="16"
        data-bottom-gap="20"
        data-mobile-width="992"
        aria-label="Panel lateral de semilla, rueda cromática y paleta activa"
      >
        <div
          id="studioSidebarInner"
          class="studio-sidebar-inner floating-scroll flex-column gap16"
          data-fs-width="6"
          data-fs-color="color6"
          data-fs-responsive="no-desk-css no-phone-css"
          data-fs-autohide="true"
        >
          <!-- Cabecera de cierre exclusiva del drawer hamburguesa en Tablet (Estudio de Paletas) -->
          <div class="studio-drawer-header no-desk-css no-phone-css flex-row center-between gap10 pb12 border-b-4">
            <div class="flex-row center-start gap8">
              <span class="studio-kicker-dot back6" aria-hidden="true"></span>
              <span class="x17 bold800 texto"><?= e(__('coloristia.tablet_menu_title')) ?></span>
            </div>
            <button
              type="button"
              class="closed-hamburger studio-drawer-close back2 border4 border4-hover texto br8 flex-row center-center pointer"
              aria-label="<?= e(__('coloristia.tablet_menu_close')) ?>"
              title="<?= e(__('coloristia.tablet_menu_close')) ?>"
            >
              <?= svg("xmark", "wpx16 hpx16") ?>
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

      <!-- Panel principal de trabajo: conmutador de estudio, laboratorio, controles globales, vistas y sistema extendido -->
      <main class="studio-canvas flex-column gap18" id="studioCanvas">
        <?php
          _part("Home.workspaceSwitcher", [
            "isPremium"     => $isPremiumFlag,
            "hasFullStudio" => $hasFullStudioFlag,
            "activeMode"    => $modeAttr,
          ]);
          _part("Home.controlsBar", ["showProTools" => $isProModeFlag]);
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
          _part("Home.phoneNotice");
        ?>
      </main>
    </div>
  </div>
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
<script>
  setTimeout(function () {
    document.documentElement.classList.remove("js-loading");
  }, 2200);
</script>
