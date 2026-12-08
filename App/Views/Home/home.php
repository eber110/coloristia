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
  <div class="ambient-glow ambient-glow-primary" id="ambientGlow1" aria-hidden="true"></div>
  <div class="ambient-glow ambient-glow-secondary" id="ambientGlow2" aria-hidden="true"></div>
  <div class="ambient-glow ambient-glow-tertiary" id="ambientGlow3" aria-hidden="true"></div>
  <div class="container container-xl-mid container-sml relative z1 pl-mid-20 pr-mid-20 pl-sml-12 pr-sml-12">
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
      _part("Home.workspaceSwitcher", [
        "isPremium"  => $isPremiumFlag,
        "activeMode" => $modeAttr,
      ]);
      _part("Home.controlsBar", ["showProTools" => $isProModeFlag]);
    ?>
    <section class="seed-workspace-grid mt18 gap24" aria-label="Controles globales y semillas de color">
      <?php
        _part("Home.seedControls", [
          "colorSystem"     => $colorSystem,
          "preferredEngine" => $engineAttr,
          "isPremium"       => $isPremiumFlag,
          "showPremiumUi"   => $showPremiumUiFlag,
          "activeMode"      => $modeAttr,
        ]);
        _part("Home.heroSeed", [
          "showPremiumUi" => $showPremiumUiFlag,
        ]);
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
    ?>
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
