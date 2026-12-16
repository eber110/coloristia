<?php
/**
 * Sección modular de paletas extendidas: Neutrales Tintados (50-950),
 * Colores Semánticos y Gradientes Armónicos.
 *
 * @var bool|null $isPremium
 * @var bool|null $showPremiumUi
 * @var string|null $activeMode
 */
$isPro = isset($hasFullStudio) ? (bool)$hasFullStudio : (!empty($isPremium) && (($activeMode ?? "standard") === "premium"));
$canShowExtended = isset($showStudioFeatures) ? (bool)$showStudioFeatures : ($isPro || !empty($showPremiumUi));
$showProBadges = !empty($showPremiumUi) && !$isPro;
if (!$canShowExtended) {
  return;
}
?>
<section id="extendedPalettesSection" class="extended-palettes-section no-phone-css back1 border4 br14 p22 p-sml-16 w100">
  <div class="extended-palettes-header flex-row center-between wrap gap10 pb16 border-b-4">
    <div class="extended-title-wrap flex-row center-start gap10">
      <h2 class="harmonies-title x24 bold800 texto m0"><?= e(__('coloristia.extended_title')) ?></h2>
      <?php if ($showProBadges): ?>
        <span class="pro-badge-pill">PRO</span>
      <?php endif; ?>
    </div>
    <p class="extended-subtitle textc m0">
      <?= e(__('coloristia.extended_subtitle')) ?>
    </p>
  </div>

  <?php if (!$isPro): ?>
    <div id="extendedPalettesTeaser" class="pro-teaser-banner border7 border-dashed br12 p16 flex-row center-between wrap gap14 mt16">
      <div class="flex-column gap4">
        <strong class="texto bold600"><?= e(__('coloristia.extended_teaser_title')) ?></strong>
        <span class="extended-subtitle textc"><?= e(__('coloristia.extended_teaser_desc')) ?></span>
      </div>
      <button type="button" id="unlockExtendedPalettesBtn" class="btn btn-outline btn-sm border4 border4-hover texto back-none br8 pointer" data-open-pro-teaser="<?= e(__('coloristia.extended_title')) ?>">
        <?= e(__('coloristia.see_pro_benefits')) ?>
      </button>
    </div>
  <?php else: ?>
    <div id="extendedPalettesBody" class="extended-palettes-body">
      <!-- 1. Neutrales Tintados 50-950 -->
      <div class="extended-block">
        <div class="extended-block-header flex-row baseline-between wrap gap10 pb6 border-b-4">
          <h3 class="extended-block-title texto bold600 x18 m0"><?= e(__('coloristia.neutrals_title')) ?></h3>
          <span id="extendedNeutralsHint" class="extended-block-hint textc x16">Grises sutilmente armonizados con el matiz semilla</span>
        </div>
        <div id="tintedNeutralsGrid" class="neutral-scale-row"></div>
      </div>

      <!-- 2. Colores Semánticos -->
      <div class="extended-block">
        <div class="extended-block-header flex-row baseline-between wrap gap10 pb6 border-b-4">
          <h3 class="extended-block-title texto bold600 x18 m0"><?= e(__('coloristia.semantics_title')) ?></h3>
          <span class="extended-block-hint textc x16">Éxito, Alerta, Peligro e Información adaptados a tu marca</span>
        </div>
        <div id="semanticColorsGrid" class="semantic-cards-grid"></div>
      </div>

      <!-- 3. Gradientes Armónicos -->
      <div class="extended-block">
        <div class="extended-block-header flex-row baseline-between wrap gap10 pb6 border-b-4">
          <h3 id="extendedGradientsTitle" class="extended-block-title texto bold600 x18 m0"><?= e(__('coloristia.gradients_title')) ?></h3>
          <span class="extended-block-hint textc x16">Haz clic en cualquier tarjeta para copiar el CSS</span>
        </div>
        <div id="harmonicGradientsGrid" class="gradient-cards-grid grid gap16 w100"></div>
      </div>
    </div>
  <?php endif; ?>
</section>
