<?php
/**
 * Global color seed controls dock displayed directly alongside the active seed swatches.
 *
 * @var string $colorSystem
 * @var string|null $preferredEngine
 * @var bool|null $isPremium
 * @var bool|null $showPremiumUi
 * @var string|null $activeMode
 */
$engineVal = $preferredEngine ?? "hsv";
$isProActive = isset($hasFullStudio) ? (bool)$hasFullStudio : (!empty($isPremium) && (($activeMode ?? "standard") === "premium"));
$showEngineControl = isset($showStudioFeatures) ? (bool)$showStudioFeatures : ($isProActive || !empty($showPremiumUi));
$showProBadges = !empty($showPremiumUi) && !$isProActive;
$maxVar = $isProActive ? 20 : 15;
?>
<section class="seed-controls-dock no-phone-css back1 border4 br14 p18 p-sml-16 flex-column between-stretch gap14" aria-label="Controles globales de color">
  <div class="seed-dock-header flex-row center-between gap8 pb12 border-b-4">
    <div class="controls-top-intro flex-row center-start gap8">
      <span class="studio-kicker-dot back6" aria-hidden="true"></span>
      <span class="seed-dock-title x18 bold800 texto">Controles globales</span>
    </div>
    <!-- Hidden quick trigger for script compatibility -->
    <button type="button" id="quickColorTrigger" class="color-circle-btn hidden" title="Seleccionar color base" aria-label="Seleccionar color base"></button>
  </div>

  <div class="seed-controls-fields grid col2 col-sml-1 gap14">
    <!-- Color System Selector -->
    <div class="control-group-vertical">
      <label for="colorSystemSelect" class="control-label x16 textc nowrap">Sistema de color:</label>
      <select id="colorSystemSelect" class="select-control back3 border4 texto br8 x18 w100">
        <option value="hex" <?= $colorSystem === 'hex' ? 'selected' : '' ?>>HEX</option>
        <option value="rgb" <?= $colorSystem === 'rgb' ? 'selected' : '' ?>>RGB</option>
        <option value="hsl" <?= $colorSystem === 'hsl' ? 'selected' : '' ?>>HSL</option>
        <option value="hsv" <?= $colorSystem === 'hsv' ? 'selected' : '' ?>>HSV</option>
        <option value="cmyk" <?= $colorSystem === 'cmyk' ? 'selected' : '' ?>>CMYK</option>
        <option value="oklch" <?= $colorSystem === 'oklch' ? 'selected' : '' ?>>OKLCH</option>
      </select>
    </div>

    <?php if ($showEngineControl): ?>
    <!-- Chromatic Engine Selector (HSV / OKLCH) -->
    <div class="control-group-vertical">
      <label for="colorEngineSelect" class="control-label x16 textc nowrap">
        Motor:
        <?php if ($showProBadges): ?>
          <span class="pro-badge-pill">PRO</span>
        <?php endif; ?>
      </label>
      <select id="colorEngineSelect" class="select-control back3 border4 texto br8 x18 w100" aria-label="Motor cromático">
        <option value="hsv" <?= $engineVal === 'hsv' ? 'selected' : '' ?>>HSV Clásico</option>
        <option value="oklch" <?= $engineVal === 'oklch' ? 'selected' : '' ?>>OKLCH Perceptual<?= $showProBadges ? ' (Pro)' : '' ?></option>
      </select>
    </div>
    <?php endif; ?>

    <!-- Variations Stepper (6 to 15 / 20 in Premium) -->
    <div class="control-group-vertical<?= $showEngineControl ? ' span2 span-sml-1' : '' ?>">
      <label for="variationCountInput" id="variationsLabel" class="control-label x16 textc nowrap">Variaciones (6-<?= $maxVar ?>):</label>
      <input
        type="number"
        id="variationCountInput"
        class="stepper-input font-mono"
        value="15"
        min="6"
        max="<?= $maxVar ?>"
        step="1"
        aria-labelledby="variationsLabel"
        ui-trigger="br8"
      >
    </div>
  </div>

  <!-- Quick Action Buttons anchored inside Seed Controls -->
  <div class="seed-dock-actions flex-row center-between wrap gap10 pt12 border-t-4">
    <div class="control-buttons-group flex-row center-start gap8">
      <button type="button" id="undoColorBtn" class="icon-btn back3 border4-hover texto wpx44 hpx44 br8 flex-row center-center pointer" title="Deshacer (Ctrl+Z)" aria-label="Deshacer" disabled>
        <?= svg("angle-l", "ico") ?>
      </button>

      <button type="button" id="redoColorBtn" class="icon-btn back3 border4-hover texto wpx44 hpx44 br8 flex-row center-center pointer" title="Rehacer (Ctrl+Y)" aria-label="Rehacer" disabled>
        <?= svg("angle-r", "ico") ?>
      </button>

      <button type="button" id="shareUrlBtn" class="icon-btn back3 border4-hover texto wpx44 hpx44 br8 flex-row center-center pointer" title="Copiar enlace compartible de esta paleta" aria-label="Compartir URL">
        <?= svg("link", "ico") ?>
      </button>

      <button type="button" id="randomColorBtn" class="icon-btn back3 border4-hover texto wpx44 hpx44 br8 flex-row center-center pointer" title="Generar color aleatorio (Espacio)" aria-label="Aleatorio">
        <svg class="ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
          <polyline points="23 4 23 10 17 10"></polyline>
          <polyline points="1 20 1 14 7 14"></polyline>
          <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>
        </svg>
      </button>
    </div>

    <button type="button" id="clearPinnedBtn" class="btn-clear-colors br8 flex-row center-center gap6 pointer hidden" title="Borrar colores de referencia" aria-label="Borrar colores">
      <?= svg("trash", "ico") ?>
      <span>Borrar colores</span>
    </button>
  </div>
</section>
