<?php
/**
 * Workspace top utility bar (image extractor, curated gallery, export modal, saved projects).
 */
?>
<section class="controls-panel controls-utility-strip">
  <!-- Top bar: Studio badge and workspace modal actions -->
  <div class="controls-top-bar">
    <div class="controls-top-intro no-phone">
      <span class="studio-kicker-dot" aria-hidden="true"></span>
      <span class="controls-top-subtitle bold600">Laboratorio cromático</span>
    </div>
    <div class="controls-top-actions flex-row gap10 items-center flex-wrap">
      <button type="button" id="openImageExtractorBtn" class="btn btn-outline btn-sm" title="Extraer paleta desde una imagen">
        <?= svg("images", "icon-xs") ?>
        <span><?= e(__('coloristia.image_btn')) ?></span>
      </button>
      <button type="button" id="openCuratedGalleryBtn" class="btn btn-outline btn-sm" title="Explorar galería de paletas curadas">
        <?= svg("palette", "icon-xs") ?>
        <span><?= e(__('coloristia.curated_btn')) ?></span>
      </button>
      <button type="button" id="openExportModalBtn" class="btn btn-outline btn-export" title="Exportar paleta en CSS, Tailwind o JSON">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <polyline points="16 18 22 12 16 6"></polyline>
          <polyline points="8 6 2 12 8 18"></polyline>
        </svg>
        <span><?= e(__('coloristia.export_btn')) ?></span>
      </button>
      <button type="button" id="openProjectsModalBtn" class="btn btn-outline btn-my-palettes">
        <?= e(__('coloristia.my_palettes_btn')) ?>
      </button>
    </div>
  </div>
</section>
