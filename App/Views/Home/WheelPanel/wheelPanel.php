<?php
/**
 * Panel siempre visible de Rueda Cromática SVG Interactiva
 * (exclusivo del Estudio de Paletas).
 *
 * @var bool|null $isPremium
 * @var bool|null $showPremiumUi
 * @var string|null $activeMode
 */
$isPro = !empty($isPremium) && (($activeMode ?? "standard") === "premium");
$canShowWheel = !empty($showPremiumUi);
if (!$canShowWheel) {
  return;
}
?>
<section id="palettesWheelCard" class="palettes-wheel-card no-phone-css back1 border4 br14 p20 p-sml-16 flex-column center-stretch gap14" aria-label="Rueda cromática SVG en vivo">
  <?php if ($isPro): ?>
    <div id="viewPanelWheel" class="wheel-always-visible-wrap">
      <div class="wheel-studio-layout">
        <div class="wheel-svg-wrap">
          <svg id="colorWheelSvg" viewBox="0 0 320 320" width="236" height="236" class="color-wheel-svg" role="img" aria-label="Rueda cromática interactiva"></svg>
        </div>
        <div class="wheel-angles-panel flex-column gap10 min-w0">
          <div class="flex-row center-between wrap gap8">
            <h3 class="wheel-studio-title x18 bold800 texto m0">Geometría Cromática en Vivo</h3>
            <span class="wheel-live-pill back2 border4 br8 pl10 pr10 pt4 pb4 x12 textc font-mono">SVG interactiva</span>
          </div>
          <p class="view-mode-hint textc x14 m0">
            Arrastra sobre la rueda para rotar el matiz base en tiempo real y observar los ángulos de la armonía activa.
          </p>
          <div id="wheelAnglesInfo" class="wheel-angles-grid"></div>
        </div>
      </div>
    </div>
  <?php else: ?>
    <div class="pro-teaser-banner border7 border-dashed br12 p16 flex-column center-between gap12 h100">
      <div class="flex-column gap6">
        <div class="flex-row center-start gap8">
          <strong class="texto bold700 x18">Rueda Cromática SVG en Vivo</strong>
          <span class="pro-badge-pill">PRO</span>
        </div>
        <span class="view-mode-hint textc x14">
          Visualiza y rota los ángulos exactos de las 12 armonías en tiempo real con el Estudio Pro.
        </span>
      </div>
      <div class="flex-row center-start">
        <button type="button" class="btn btn-outline btn-sm border4 border4-hover texto back-none br8 pointer" data-open-pro-teaser="Rueda Cromática SVG en Vivo">
          <?= e(__('coloristia.see_pro_benefits')) ?>
        </button>
      </div>
    </div>
  <?php endif; ?>
</section>
