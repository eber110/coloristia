<?php
/**
 * Sección modular de paletas extendidas: Neutrales Tintados (50-950),
 * Colores Semánticos y Gradientes Armónicos.
 *
 * @var bool|null $isPremium
 * @var bool|null $showPremiumUi
 * @var string|null $activeMode
 */
$isPro = !empty($isPremium) && (($activeMode ?? "standard") === "premium");
$canShowExtended = !empty($showPremiumUi);
if (!$canShowExtended) {
  return;
}
?>
<section id="extendedPalettesSection" class="extended-palettes-section">
  <div class="extended-palettes-header">
    <div class="extended-title-wrap">
      <h2 class="harmonies-title bold800" style="margin: 0;"><?= e(__('coloristia.extended_title')) ?></h2>
      <?php if (!$isPro): ?>
        <span class="pro-badge-pill">PRO</span>
      <?php endif; ?>
    </div>
    <p class="extended-subtitle text-muted" style="margin: 0;">
      <?= e(__('coloristia.extended_subtitle')) ?>
    </p>
  </div>

  <?php if (!$isPro): ?>
    <div id="extendedPalettesTeaser" class="pro-teaser-banner mt16">
      <div class="flex-column gap4">
        <strong class="text-white bold600"><?= e(__('coloristia.extended_teaser_title')) ?></strong>
        <span class="extended-subtitle text-muted"><?= e(__('coloristia.extended_teaser_desc')) ?></span>
      </div>
      <button type="button" id="unlockExtendedPalettesBtn" class="btn btn-outline btn-sm" data-open-pro-teaser="<?= e(__('coloristia.extended_title')) ?>">
        <?= e(__('coloristia.see_pro_benefits')) ?>
      </button>
    </div>
  <?php else: ?>
    <div id="extendedPalettesBody" class="extended-palettes-body">
      <!-- 1. Neutrales Tintados 50-950 -->
      <div class="extended-block">
        <div class="extended-block-header">
          <h3 class="extended-block-title bold600"><?= e(__('coloristia.neutrals_title')) ?></h3>
          <span class="extended-block-hint">Grises sutilmente armonizados con el matiz semilla</span>
        </div>
        <div id="tintedNeutralsGrid" class="neutral-scale-row"></div>
      </div>

      <!-- 2. Colores Semánticos -->
      <div class="extended-block">
        <div class="extended-block-header">
          <h3 class="extended-block-title bold600"><?= e(__('coloristia.semantics_title')) ?></h3>
          <span class="extended-block-hint">Éxito, Alerta, Peligro e Información adaptados a tu marca</span>
        </div>
        <div id="semanticColorsGrid" class="semantic-cards-grid"></div>
      </div>

      <!-- 3. Gradientes Armónicos -->
      <div class="extended-block">
        <div class="extended-block-header">
          <h3 class="extended-block-title bold600"><?= e(__('coloristia.gradients_title')) ?></h3>
          <span class="extended-block-hint">Haz clic en cualquier tarjeta para copiar el CSS</span>
        </div>
        <div id="harmonicGradientsGrid" class="gradient-cards-grid"></div>
      </div>
    </div>
  <?php endif; ?>
</section>
