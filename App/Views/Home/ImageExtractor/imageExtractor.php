<?php
/**
 * Modal modular del Extractor de Paletas desde Imagen (100% Client-Side).
 *
 * @var bool|null $isPremium
 * @var bool|null $showPremiumUi
 * @var string|null $activeMode
 */
$isPro = !empty($isPremium) && (($activeMode ?? "standard") === "premium");
$showProOptions = !empty($showPremiumUi);
?>
<div id="imageExtractorModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="imageExtractorModalTitle">
  <div class="modal-backdrop" data-close-modal="imageExtractorModal"></div>
  <button type="button" class="modal-overlay-close" data-close-modal="imageExtractorModal" aria-label="Cerrar">&times;</button>
  <div class="modal-card modal-card-export">
    <div class="modal-card-head">
      <h3 id="imageExtractorModalTitle" class="modal-card-title bold600">Extraer Paleta desde Imagen</h3>
      <button type="button" class="modal-close-btn" data-close-modal="imageExtractorModal" aria-label="Cerrar">&times;</button>
    </div>
    <div class="modal-card-body flex-column gap14">
      <div class="flex-row justify-between items-center flex-wrap gap10">
        <span class="text-xs text-muted">Sube una fotografía, arrastra un archivo o pega con <kbd>Ctrl+V</kbd> (100% privado en tu navegador).</span>
        <div class="flex-row items-center gap8">
          <label for="extractProfileSelect" class="text-xs text-muted">Perfil:</label>
          <select id="extractProfileSelect" class="select-control" style="height: 32px; padding: 0 10px; font-size: 0.78rem;">
            <option value="balanced">Equilibrado</option>
            <?php if ($showProOptions): ?>
              <option value="vibrant">Vibrante<?= !$isPro ? ' (Pro)' : '' ?></option>
              <option value="editorial">Editorial / Suave<?= !$isPro ? ' (Pro)' : '' ?></option>
              <option value="dark">Oscuro<?= !$isPro ? ' (Pro)' : '' ?></option>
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
        <div class="image-canvas-wrap">
          <canvas id="imageExtractorCanvas"></canvas>
          <div id="imageExtractorMarkers" class="image-markers-layer"></div>
        </div>
        <div id="imageExtractedSwatches" class="extracted-swatches-row mt12"></div>
      </div>

      <div id="imageExtractorActions" class="flex-row justify-end items-center gap10 flex-wrap" style="display: none;">
        <button type="button" id="applyExtractedSingleBtn" class="btn btn-outline btn-sm">
          Aplicar 1ª Semilla
        </button>
        <button type="button" id="applyExtractedMultiBtn" class="btn-primary btn-sm">
          <?= $showProOptions ? 'Enviar a Coloristia (2–3 Seeds)' : 'Enviar a Coloristia' ?>
        </button>
      </div>
    </div>
  </div>
</div>
