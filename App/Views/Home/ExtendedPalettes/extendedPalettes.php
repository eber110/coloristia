<?php
/**
 * Sección modular de paletas extendidas: Neutrales Tintados (50-950),
 * Colores Semánticos y Gradientes Armónicos.
 *
 * @var bool|null $isPremium
 * @var bool|null $showPremiumUi
 * @var bool|null $showStudioFeatures
 * @var bool|null $hasFullStudio
 * @var string|null $activeMode
 */
$isPro = isset($hasFullStudio) ? (bool)$hasFullStudio : (!empty($isPremium) && (($activeMode ?? "standard") === "premium"));
$canShowExtended = isset($showStudioFeatures) ? (bool)$showStudioFeatures : ($isPro || !empty($showPremiumUi));
$showProBadges = !empty($showPremiumUi) && !$isPro;
if (!$canShowExtended) {
  return;
}
?>
<section id="extendedPalettesSection" class="extended-palettes-section back1 border4 br12 p20 p-sml-12 w100">
  <div class="extended-palettes-header flex-row center-between wrap gap8 pb12 border-b-4">
    <div class="extended-title-wrap flex-row center-start gap8">
      <h2 class="harmonies-title x18 semibold texto m0"><?= e(__('coloristia.extended_title')) ?></h2>
      <?php if ($showProBadges): ?>
        <span class="pro-badge-pill">Pro</span>
      <?php endif; ?>
    </div>
    <p class="extended-subtitle x13 textc m0"><?= e(__('coloristia.extended_subtitle')) ?></p>
  </div>

  <?php if (!$isPro): ?>
    <div id="extendedPalettesTeaser" class="pro-teaser-banner border4 border-dashed br8 p16 flex-row center-between wrap gap12 mt16">
      <div class="flex-column gap4">
        <strong class="texto semibold x14"><?= e(__('coloristia.extended_teaser_title')) ?></strong>
        <span class="extended-subtitle x13 textc"><?= e(__('coloristia.extended_teaser_desc')) ?></span>
      </div>
      <button type="button" id="unlockExtendedPalettesBtn" class="btn-nav back2 border4 texto br8 x13 medium pointer focus-ring6" data-open-pro-teaser="<?= e(__('coloristia.extended_title')) ?>">
        <?= e(__('coloristia.see_pro_benefits')) ?>
      </button>
    </div>
  <?php else: ?>
    <div id="extendedPalettesBody" class="extended-palettes-body">
      <div class="extended-block">
        <div class="extended-block-header flex-row baseline-between wrap gap8 pb6 border-b-4">
          <h3 class="extended-block-title texto semibold x15 m0"><?= e(__('coloristia.neutrals_title')) ?></h3>
          <span id="extendedNeutralsHint" class="extended-block-hint textc x13"><?= e(__('coloristia.neutrals_hint')) ?></span>
        </div>
        <div id="tintedNeutralsGrid" class="neutral-scale-row"></div>
      </div>

      <div class="extended-block">
        <div class="extended-block-header flex-row baseline-between wrap gap8 pb6 border-b-4">
          <h3 class="extended-block-title texto semibold x15 m0"><?= e(__('coloristia.semantics_title')) ?></h3>
          <span class="extended-block-hint textc x13"><?= e(__('coloristia.semantics_hint')) ?></span>
        </div>
        <div id="semanticColorsGrid" class="semantic-cards-grid"></div>
      </div>

      <div class="extended-block">
        <div class="extended-block-header flex-row baseline-between wrap gap8 pb6 border-b-4">
          <h3 id="extendedGradientsTitle" class="extended-block-title texto semibold x15 m0"><?= e(__('coloristia.gradients_title')) ?></h3>
          <span class="extended-block-hint textc x13"><?= e(__('coloristia.gradients_hint')) ?></span>
        </div>
        <div id="harmonicGradientsGrid" class="gradient-cards-grid grid gap16 w100"></div>
      </div>
    </div>
  <?php endif; ?>
</section>
