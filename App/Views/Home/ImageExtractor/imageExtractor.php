<?php
/**
 * Modal modular del Extractor de Paletas desde Imagen (100% Client-Side).
 *
 * @var bool|null $isPremium
 * @var bool|null $showPremiumUi
 * @var string|null $activeMode
 */
$isPro = isset($hasFullStudio) ? (bool)$hasFullStudio : (!empty($isPremium) && (($activeMode ?? "standard") === "premium"));
$showProOptions = isset($showStudioFeatures) ? (bool)$showStudioFeatures : ($isPro || !empty($showPremiumUi));
$showProLabels = !empty($showPremiumUi) && !$isPro;
?>
<div id="imageExtractorModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="imageExtractorModalTitle">
  <div class="modal-backdrop" data-close-modal="imageExtractorModal"></div>
  <button type="button" class="modal-overlay-close" data-close-modal="imageExtractorModal" aria-label="Cerrar">&times;</button>
  <div class="modal-card modal-card-export back1 border4 br14">
    <div class="modal-card-head border-b-4 flex-row center-between pt18 pb18 pl22 pr22">
      <h3 id="imageExtractorModalTitle" class="modal-card-title x24 bold800 texto m0">Extraer Paleta desde Imagen</h3>
      <button type="button" class="modal-close-btn textc back-none border-none pointer x24" data-close-modal="imageExtractorModal" aria-label="Cerrar">&times;</button>
    </div>
    <div class="modal-card-body floating-scroll flex-column gap14" data-fs-width="6" data-fs-color="color6" data-fs-autohide="true">
      <div class="flex-row center-between wrap gap10">
        <span class="modal-helper-text textc">Sube una fotografía, arrastra un archivo o pega con <kbd>Ctrl+V</kbd> (100% privado en tu navegador).</span>
        <div class="flex-row center-start gap8">
          <label for="extractProfileSelect" class="control-label x16 textc nowrap">Perfil:</label>
          <select id="extractProfileSelect" class="select-control back3 border4 texto br8">
            <option value="balanced">Equilibrado</option>
            <?php if ($showProOptions): ?>
              <option value="vibrant">Vibrante<?= $showProLabels ? ' (Pro)' : '' ?></option>
              <option value="editorial">Editorial / Suave<?= $showProLabels ? ' (Pro)' : '' ?></option>
              <option value="dark">Oscuro<?= $showProLabels ? ' (Pro)' : '' ?></option>
            <?php endif; ?>
          </select>
        </div>
      </div>

      <input
        type="file"
        id="imageExtractorInput"
        class="file-dropzone"
        accept="image/png,image/jpeg,image/webp,image/gif"
        placeholder="Arrastra una imagen aquí, selecciona archivo o pega con Ctrl+V"
      >

      <div id="imageExtractorStage" class="image-extractor-stage" style="display: none;">
        <div class="image-canvas-wrap border4 br12 overflow-hidden">
          <canvas id="imageExtractorCanvas"></canvas>
          <div id="imageExtractorMarkers" class="image-markers-layer"></div>
        </div>
        <div id="imageExtractedSwatches" class="extracted-swatches-row mt12"></div>
      </div>

      <div id="imageExtractorActions" class="flex-row center-end gap10 wrap" style="display: none;">
        <button type="button" id="applyExtractedSingleBtn" class="btn btn-outline btn-sm border4 border4-hover texto back-none br8 pointer">
          Aplicar 1ª Semilla
        </button>
        <button type="button" id="applyExtractedMultiBtn" class="btn-primary btn-sm back6-hover textw bold600 br8 border-none pointer">
          <?= $isPro ? 'Enviar a Coloristia (2–6 Seeds)' : ($showProOptions ? 'Enviar a Coloristia (2–3 Seeds)' : 'Enviar a Coloristia') ?>
        </button>
      </div>
    </div>
  </div>
</div>
