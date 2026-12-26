<?php
/**
 * Panel de Rueda Cromática SVG Interactiva (Estudio de Paletas).
 *
 * @var bool|null $isPremium
 * @var bool|null $showPremiumUi
 * @var bool|null $showStudioFeatures
 * @var bool|null $hasFullStudio
 * @var string|null $activeMode
 */
$isPro = isset($hasFullStudio) ? (bool)$hasFullStudio : (!empty($isPremium) && (($activeMode ?? "standard") === "premium"));
$canShowWheel = isset($showStudioFeatures) ? (bool)$showStudioFeatures : ($isPro || !empty($showPremiumUi));
if (!$canShowWheel) {
  return;
}
?>
<section id="palettesWheelCard" class="palettes-wheel-card back1 border4 br12 p16 flex-column center-stretch gap12" aria-label="<?= e(__('coloristia.wheel_title')) ?>">
  <?php if ($isPro): ?>
    <div id="viewPanelWheel" class="wheel-always-visible-wrap">
      <div class="wheel-studio-layout">
        <div class="wheel-svg-wrap">
          <svg id="colorWheelSvg" viewBox="0 0 320 320" width="204" height="204" class="color-wheel-svg" role="img" aria-label="<?= e(__('coloristia.wheel_title')) ?>"></svg>
        </div>
        <div class="wheel-angles-panel flex-column gap8 w-min-0">
          <h3 class="wheel-studio-title x14 semibold texto m0"><?= e(__('coloristia.wheel_title')) ?></h3>
          <div id="wheelAnglesInfo" class="wheel-angles-grid"></div>
        </div>
      </div>
    </div>
  <?php else: ?>
    <div class="pro-teaser-banner border4 border-dashed br8 p12 flex-column gap10">
      <div class="flex-column gap4">
        <div class="flex-row center-start gap8">
          <strong class="texto semibold x14"><?= e(__('coloristia.wheel_title')) ?></strong>
          <span class="pro-badge-pill">Pro</span>
        </div>
        <span class="view-mode-hint textc x13"><?= e(__('coloristia.wheel_teaser_desc')) ?></span>
      </div>
      <button type="button" class="btn-nav back2 border4 texto br8 x13 medium pointer focus-ring6" data-open-pro-teaser="<?= e(__('coloristia.wheel_title')) ?>">
        <?= e(__('coloristia.see_pro_benefits')) ?>
      </button>
    </div>
  <?php endif; ?>
</section>
