<?php
/**
 * Modal modular del Extractor de Paletas desde Imagen (100% Client-Side).
 *
 * @var bool|null $isPremium
 * @var bool|null $showPremiumUi
 * @var bool|null $showStudioFeatures
 * @var bool|null $hasFullStudio
 * @var string|null $activeMode
 */
$isPro = isset($hasFullStudio) ? (bool)$hasFullStudio : (!empty($isPremium) && (($activeMode ?? "standard") === "premium"));
$showProOptions = isset($showStudioFeatures) ? (bool)$showStudioFeatures : ($isPro || !empty($showPremiumUi));
$showProLabels = !empty($showPremiumUi) && !$isPro;
$seedRange = $isPro ? "2–6" : "2–3";
?>
<div id="imageExtractorModal" class="modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="imageExtractorModalTitle">
  <div class="modal-backdrop" data-close-modal="imageExtractorModal"></div>
  <div class="modal-card modal-card-export back1 border4 br16">
    <div class="modal-card-head border-b-4 flex-row center-between pt16 pb16 pl20 pr20">
      <h3 id="imageExtractorModalTitle" class="modal-card-title x18 semibold texto m0"><?= e(__('coloristia.image_extractor_title')) ?></h3>
      <button type="button" class="modal-close-btn textc back-none border-none pointer br8 touch-target flex-row center-center focus-ring6" data-close-modal="imageExtractorModal" aria-label="<?= e(__('coloristia.close_label')) ?>">
        <?= svg("xmark", "ico") ?>
      </button>
    </div>
    <div class="modal-card-body floating-scroll flex-column gap12" data-fs-width="6" data-fs-color="color5">
      <div class="flex-row center-between wrap gap10">
        <span class="modal-helper-text x13 textc"><?= e(__('coloristia.image_extractor_hint')) ?></span>
        <div class="flex-row center-start gap8">
          <label for="extractProfileSelect" class="control-label x13 textc nowrap"><?= e(__('coloristia.image_profile_label')) ?></label>
          <select id="extractProfileSelect" class="select-control back3 border4 texto br8 x14 focus-ring6">
            <option value="balanced"><?= e(__('coloristia.image_profile_balanced')) ?></option>
            <?php if ($showProOptions): ?>
              <option value="vibrant"><?= e(__('coloristia.image_profile_vibrant')) ?><?= $showProLabels ? ' (Pro)' : '' ?></option>
              <option value="editorial"><?= e(__('coloristia.image_profile_editorial')) ?><?= $showProLabels ? ' (Pro)' : '' ?></option>
              <option value="dark"><?= e(__('coloristia.image_profile_dark')) ?><?= $showProLabels ? ' (Pro)' : '' ?></option>
            <?php endif; ?>
          </select>
        </div>
      </div>

      <input
        type="file"
        id="imageExtractorInput"
        class="file-dropzone"
        accept="image/png,image/jpeg,image/webp,image/gif"
        placeholder="<?= e(__('coloristia.image_dropzone_placeholder')) ?>"
      >

      <div id="imageExtractorStage" class="image-extractor-stage" style="display: none;">
        <div class="image-canvas-wrap border4 br12 overflow-hidden">
          <canvas id="imageExtractorCanvas"></canvas>
          <div id="imageExtractorMarkers" class="image-markers-layer"></div>
        </div>
        <div id="imageExtractedSwatches" class="extracted-swatches-row mt12"></div>
      </div>

      <div id="imageExtractorActions" class="flex-row center-end gap8 wrap" style="display: none;">
        <button type="button" id="applyExtractedSingleBtn" class="btn-nav back2 border4 texto br8 x13 medium pointer focus-ring6">
          <?= e(__('coloristia.image_apply_single')) ?>
        </button>
        <button type="button" id="applyExtractedMultiBtn" class="btn-primary back6 textw medium br8 border-none pointer focus-ring6">
          <?= e(__('coloristia.image_apply_multi', ['range' => $seedRange])) ?>
        </button>
      </div>
    </div>
  </div>
</div>
