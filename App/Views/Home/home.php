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
$showPremiumUiFlag = isset($showPremiumUi) ? (bool)$showPremiumUi : ($premiumEnabledFlag || $isAdminFlag);
// Herramientas Pro (Imagen y Curadas): solo con plan premium y modo premium activo.
$isProModeFlag = $isPremiumFlag && $modeAttr === "premium";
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
    <div class="studio-shell mt16" id="studioShell">
      <!-- Menú lateral sticky en escritorio (sidebar.js) y menú vertical colapsable en tablet (verticalMenu.js) -->
      <aside
        class="studio-sidebar vertical-menu open-all flex-column gap16"
        id="studioSidebar"
        data-sticky="true"
        data-top-gap="16"
        data-bottom-gap="20"
        data-mobile-width="992"
        active-principal="is-vmenu-active"
        aria-label="Panel lateral de controles y paleta activa"
      >
        <?php
          _part("Home.workspaceSwitcher", [
            "isPremium"  => $isPremiumFlag,
            "activeMode" => $modeAttr,
          ]);
        ?>

        <!-- Grupo 1 del menú vertical (Tablet: colapsable vía verticalMenu.js | Desktop: visible | Teléfono: oculto) -->
        <div id="tabletVMenuControlsItem" class="vertical-menu-item studio-vmenu-item studio-vmenu-controls flex-column no-phone-css">
          <div class="vertical-menu-header studio-vmenu-header no-desk-css no-phone-css back1 border4 br12 p14 flex-row center-between gap10">
            <div class="flex-row center-start gap8 min-w0">
              <span class="studio-kicker-dot back6" aria-hidden="true"></span>
              <span class="x16 bold700 texto"><?= e(__('coloristia.vmenu_global_controls')) ?></span>
            </div>
            <div class="flex-row center-end gap8">
              <span id="tabletVMenuControlsSummary" class="sidebar-count-pill back2 border4 br8 pl8 pr8 pt4 pb4 x12 textc font-mono">HEX · 15</span>
              <span class="studio-accordion-chevron studio-vmenu-chevron back3 textc br8 flex-row center-center">
                <?= svg("angle-d", "palette-text-chevron-svg") ?>
              </span>
            </div>
          </div>
          <div class="vertical-menu-content studio-vmenu-content hidden">
            <?php
              _part("Home.seedControls", [
                "colorSystem"     => $colorSystem,
                "preferredEngine" => $engineAttr,
                "isPremium"       => $isPremiumFlag,
                "showPremiumUi"   => $showPremiumUiFlag,
                "activeMode"      => $modeAttr,
              ]);
            ?>
          </div>
        </div>

        <!-- Grupo 2 del menú vertical (Tablet: colapsable abierto vía verticalMenu.js | Desktop/Teléfono: paleta activa visible en Paletas) -->
        <div id="tabletVMenuPaletteItem" class="vertical-menu-item studio-vmenu-item studio-vmenu-palette flex-column open">
          <div class="vertical-menu-header studio-vmenu-header open no-desk-css no-phone-css back1 border4 br12 p14 flex-row center-between gap10">
            <div class="flex-row center-start gap8 min-w0">
              <span class="studio-kicker-dot back6" aria-hidden="true"></span>
              <span class="x16 bold700 texto"><?= e(__('coloristia.vmenu_active_palette')) ?></span>
            </div>
            <div class="flex-row center-end gap8">
              <span id="tabletVMenuHarmonyBadge" class="sidebar-count-pill back2 border4 br8 pl8 pr8 pt4 pb4 x12 textc font-mono">Monocromática · 15</span>
              <span class="studio-accordion-chevron studio-vmenu-chevron back3 textc br8 flex-row center-center">
                <?= svg("angle-d", "palette-text-chevron-svg") ?>
              </span>
            </div>
          </div>
          <div class="vertical-menu-content studio-vmenu-content">
            <?php _part("Home.sidebarPalette"); ?>
          </div>
        </div>
      </aside>

      <!-- Panel principal de trabajo -->
      <main class="studio-canvas flex-column gap18" id="studioCanvas">
        <?php
          _part("Home.controlsBar", ["showProTools" => $isProModeFlag]);
        ?>
        <section class="studio-hero-wheel-row gap18" aria-label="Semilla de color y rueda cromática">
          <?php
            _part("Home.heroSeed", [
              "showPremiumUi" => $showPremiumUiFlag,
            ]);
            if ($showPremiumUiFlag) {
              _part("Home.wheelPanel", [
                "isPremium"     => $isPremiumFlag,
                "showPremiumUi" => $showPremiumUiFlag,
                "activeMode"    => $modeAttr,
              ]);
            }
          ?>
        </section>
        <?php
          _part("Home.harmonies", [
            "isLoggedIn"    => $isLoggedIn,
            "isPremium"     => $isPremiumFlag,
            "showPremiumUi" => $showPremiumUiFlag,
            "activeMode"    => $modeAttr,
          ]);
          if ($showPremiumUiFlag) {
            _part("Home.extendedPalettes", [
              "isPremium"     => $isPremiumFlag,
              "showPremiumUi" => $showPremiumUiFlag,
              "activeMode"    => $modeAttr,
            ]);
          }
          _part("Home.phoneNotice");
        ?>
      </main>
    </div>
  </div>
  <?php
    _part("Home.modals", [
      "user"          => $user,
      "isLoggedIn"    => $isLoggedIn,
      "isPremium"     => $isPremiumFlag,
      "isAdmin"       => $isAdminFlag,
      "showPremiumUi" => $showPremiumUiFlag,
      "activeMode"    => $modeAttr,
    ]);
    if ($isProModeFlag) {
      _part("Home.imageExtractor", [
        "isPremium"     => $isPremiumFlag,
        "showPremiumUi" => $showPremiumUiFlag,
        "activeMode"    => $modeAttr,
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
