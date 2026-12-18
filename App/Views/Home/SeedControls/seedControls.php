<?php
/**
 * Barra compacta de controles globales (inline en Escritorio/Tablet y bottom-sheet drawer.js en Móvil).
 *
 * @var string $colorSystem
 * @var string|null $preferredEngine
 * @var bool|null $isPremium
 * @var bool|null $showPremiumUi
 * @var bool|null $showStudioFeatures
 * @var bool|null $hasFullStudio
 * @var string|null $activeMode
 */
$engineVal = $preferredEngine ?? "hsv";
$isProActive = isset($hasFullStudio) ? (bool)$hasFullStudio : (!empty($isPremium) && (($activeMode ?? "standard") === "premium"));
$showEngineControl = isset($showStudioFeatures) ? (bool)$showStudioFeatures : ($isProActive || !empty($showPremiumUi));
$showProBadges = !empty($showPremiumUi) && !$isProActive;
$maxVar = $isProActive ? 20 : 15;
?>
<section
  id="seedControlsDock"
  class="seed-controls-dock fme-drawer floating-scroll hidden back1 border4 br12 p12 pl16 pr16 flex-row center-between wrap gap12"
  data-drawer
  data-position="bottom"
  data-fs-width="6"
  data-fs-color="color5"
  aria-label="<?= e(__('coloristia.controls_drawer_title')) ?>"
>
  <!-- Cabecera de cierre exclusiva del bottom-sheet en Móvil -->
  <div class="mobile-sheet-header no-desk-css no-tablet-css w100 flex-row center-between pb12 border-b-4">
    <span class="x16 semibold texto"><?= e(__('coloristia.controls_drawer_title')) ?></span>
    <button
      type="button"
      class="studio-icon-close back2 border4 texto br8 touch-target flex-row center-center pointer focus-ring6"
      data-drawer-close
      aria-label="<?= e(__('coloristia.close_label')) ?>"
    >
      <?= svg("xmark", "ico") ?>
    </button>
  </div>

  <!-- Disparador oculto por compatibilidad de scripts -->
  <button type="button" id="quickColorTrigger" class="hidden" aria-hidden="true" tabindex="-1"></button>

  <!-- Campos de configuración cromática -->
  <div class="seed-controls-fields flex-row center-start wrap gap12">
    <div class="control-inline-group flex-row center-start gap8">
      <label for="colorSystemSelect" class="control-label x13 textc nowrap"><?= e(__('coloristia.color_system_label')) ?></label>
      <select id="colorSystemSelect" class="select-control back3 border4 texto br8 x14 focus-ring6">
        <option value="hex" <?= $colorSystem === 'hex' ? 'selected' : '' ?>>HEX</option>
        <option value="rgb" <?= $colorSystem === 'rgb' ? 'selected' : '' ?>>RGB</option>
        <option value="hsl" <?= $colorSystem === 'hsl' ? 'selected' : '' ?>>HSL</option>
        <option value="hsv" <?= $colorSystem === 'hsv' ? 'selected' : '' ?>>HSV</option>
        <option value="cmyk" <?= $colorSystem === 'cmyk' ? 'selected' : '' ?>>CMYK</option>
        <option value="oklch" <?= $colorSystem === 'oklch' ? 'selected' : '' ?>>OKLCH</option>
      </select>
    </div>

    <?php if ($showEngineControl): ?>
      <div class="control-inline-group flex-row center-start gap8">
        <label for="colorEngineSelect" class="control-label x13 textc nowrap">
          <?= e(__('coloristia.engine_label')) ?>
          <?php if ($showProBadges): ?>
            <span class="pro-badge-pill">Pro</span>
          <?php endif; ?>
        </label>
        <select id="colorEngineSelect" class="select-control back3 border4 texto br8 x14 focus-ring6" aria-label="<?= e(__('coloristia.engine_label')) ?>">
          <option value="hsv" <?= $engineVal === 'hsv' ? 'selected' : '' ?>><?= e(__('coloristia.engine_hsv')) ?></option>
          <option value="oklch" <?= $engineVal === 'oklch' ? 'selected' : '' ?>><?= e(__('coloristia.engine_oklch')) ?><?= $showProBadges ? ' (Pro)' : '' ?></option>
        </select>
      </div>
    <?php endif; ?>

    <div class="control-inline-group flex-row center-start gap8">
      <label for="variationCountInput" id="variationsLabel" class="control-label x13 textc nowrap"><?= e(__('coloristia.variations_label', ['max' => $maxVar])) ?></label>
      <input
        type="number"
        id="variationCountInput"
        class="stepper-input font-mono tabular-nums back3 border4 texto br8"
        value="15"
        min="6"
        max="<?= $maxVar ?>"
        step="1"
        aria-labelledby="variationsLabel"
        ui-trigger="br8"
      >
    </div>
  </div>

  <!-- Acciones rápidas (Undo, Redo, Share, Random, Clear) -->
  <div class="seed-dock-actions flex-row center-end wrap gap8">
    <div class="control-buttons-group flex-row center-start gap6">
      <button
        type="button"
        id="undoColorBtn"
        class="icon-btn back3 border4 texto br8 flex-row center-center pointer focus-ring6 tooltip bottom"
        data-tooltip="<?= e(__('coloristia.undo_tooltip')) ?>"
        aria-label="<?= e(__('coloristia.undo_tooltip')) ?>"
        disabled
      >
        <?= svg("angle-l", "ico") ?>
      </button>

      <button
        type="button"
        id="redoColorBtn"
        class="icon-btn back3 border4 texto br8 flex-row center-center pointer focus-ring6 tooltip bottom"
        data-tooltip="<?= e(__('coloristia.redo_tooltip')) ?>"
        aria-label="<?= e(__('coloristia.redo_tooltip')) ?>"
        disabled
      >
        <?= svg("angle-r", "ico") ?>
      </button>

      <button
        type="button"
        id="shareUrlBtn"
        class="icon-btn back3 border4 texto br8 flex-row center-center pointer focus-ring6 tooltip bottom"
        data-tooltip="<?= e(__('coloristia.share_tooltip')) ?>"
        aria-label="<?= e(__('coloristia.share_tooltip')) ?>"
      >
        <?= svg("link", "ico") ?>
      </button>

      <button
        type="button"
        id="randomColorBtn"
        class="icon-btn back3 border4 texto br8 flex-row center-center pointer focus-ring6 tooltip bottom"
        data-tooltip="<?= e(__('coloristia.random_tooltip')) ?>"
        aria-label="<?= e(__('coloristia.random_tooltip')) ?>"
      >
        <svg class="ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <polyline points="23 4 23 10 17 10"></polyline>
          <polyline points="1 20 1 14 7 14"></polyline>
          <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>
        </svg>
      </button>
    </div>

    <button
      type="button"
      id="clearPinnedBtn"
      class="btn-clear-colors br8 flex-row center-center gap6 pointer focus-ring6 hidden"
      aria-label="<?= e(__('coloristia.clear_pinned_tooltip')) ?>"
    >
      <?= svg("trash", "ico") ?>
      <span class="x13 medium"><?= e(__('coloristia.clear_pinned_btn')) ?></span>
    </button>

    <!-- Herramientas Multi-Semilla accesibles también en bottom-sheet móvil -->
    <?php if ($isProActive): ?>
      <div class="mobile-sheet-extra no-desk-css no-tablet-css w100 pt12 border-t-4 flex-row gap8">
        <button type="button" class="btn-nav back2 border4 texto br8 x13 medium flex-row center-center gap6 pointer touch-target focus-ring6 w50" data-mobile-trigger="image" data-drawer-close>
          <?= svg("images", "ico") ?>
          <span><?= e(__('coloristia.image_btn')) ?></span>
        </button>
        <button type="button" class="btn-nav back2 border4 texto br8 x13 medium flex-row center-center gap6 pointer touch-target focus-ring6 w50" data-mobile-trigger="curated" data-drawer-close>
          <?= svg("palette", "ico") ?>
          <span><?= e(__('coloristia.curated_btn')) ?></span>
        </button>
      </div>
    <?php endif; ?>
  </div>
</section>
