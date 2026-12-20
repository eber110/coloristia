<?php
/**
 * Modal modular de Galería Curada de Paletas de Inspiración.
 */
?>
<div id="curatedGalleryModal" class="modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="curatedGalleryModalTitle">
  <div class="modal-backdrop" data-close-modal="curatedGalleryModal"></div>
  <div class="modal-card modal-card-export back1 border4 br16">
    <div class="modal-card-head border-b-4 flex-row center-between pt16 pb16 pl20 pr20">
      <h3 id="curatedGalleryModalTitle" class="modal-card-title x18 semibold texto m0"><?= e(__('coloristia.curated_gallery_title')) ?></h3>
      <button type="button" class="modal-close-btn textc back-none border-none pointer br8 touch-target flex-row center-center focus-ring6" data-close-modal="curatedGalleryModal" aria-label="<?= e(__('coloristia.close_label')) ?>">
        <?= svg("xmark", "ico") ?>
      </button>
    </div>
    <div class="modal-card-body floating-scroll flex-column gap12" data-fs-width="6" data-fs-color="color5">
      <div class="flex-row center-start wrap gap6">
        <button type="button" class="view-mode-tab is-active back6 textw medium br6 x13 pointer focus-ring6" data-curated-cat="all"><?= e(__('coloristia.curated_cat_all')) ?></button>
        <button type="button" class="view-mode-tab textc br6 x13 medium pointer focus-ring6" data-curated-cat="saas"><?= e(__('coloristia.curated_cat_saas')) ?></button>
        <button type="button" class="view-mode-tab textc br6 x13 medium pointer focus-ring6" data-curated-cat="editorial"><?= e(__('coloristia.curated_cat_editorial')) ?></button>
        <button type="button" class="view-mode-tab textc br6 x13 medium pointer focus-ring6" data-curated-cat="neon"><?= e(__('coloristia.curated_cat_neon')) ?></button>
        <button type="button" class="view-mode-tab textc br6 x13 medium pointer focus-ring6" data-curated-cat="nature"><?= e(__('coloristia.curated_cat_nature')) ?></button>
        <button type="button" class="view-mode-tab textc br6 x13 medium pointer focus-ring6" data-curated-cat="minimal"><?= e(__('coloristia.curated_cat_minimal')) ?></button>
      </div>
      <div id="curatedGalleryGrid" class="curated-gallery-grid floating-scroll" data-fs-width="6" data-fs-color="color5"></div>
    </div>
  </div>
</div>
