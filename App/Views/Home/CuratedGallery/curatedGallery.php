<?php
/**
 * Modal modular de Galería Curada de Paletas de Inspiración.
 */
?>
<div id="curatedGalleryModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="curatedGalleryModalTitle">
  <div class="modal-backdrop" data-close-modal="curatedGalleryModal"></div>
  <button type="button" class="modal-overlay-close" data-close-modal="curatedGalleryModal" aria-label="Cerrar">&times;</button>
  <div class="modal-card modal-card-export back1 border4 br14">
    <div class="modal-card-head border-b-4 flex-row center-between pt18 pb18 pl22 pr22">
      <h3 id="curatedGalleryModalTitle" class="modal-card-title x24 bold800 texto m0">Galería Curada de Inspiración</h3>
      <button type="button" class="modal-close-btn textc back-none border-none pointer x24" data-close-modal="curatedGalleryModal" aria-label="Cerrar">&times;</button>
    </div>
    <div class="modal-card-body floating-scroll flex-column gap14" data-fs-width="6" data-fs-color="color6" data-fs-autohide="true">
      <div class="flex-row center-start wrap gap8">
        <button type="button" class="view-mode-tab is-active back6 textw bold600 br8 pointer" data-curated-cat="all">Todas</button>
        <button type="button" class="view-mode-tab textc br8 pointer" data-curated-cat="saas">SaaS</button>
        <button type="button" class="view-mode-tab textc br8 pointer" data-curated-cat="editorial">Editorial</button>
        <button type="button" class="view-mode-tab textc br8 pointer" data-curated-cat="neon">Neón</button>
        <button type="button" class="view-mode-tab textc br8 pointer" data-curated-cat="nature">Naturaleza</button>
        <button type="button" class="view-mode-tab textc br8 pointer" data-curated-cat="minimal">Minimal</button>
      </div>
      <div id="curatedGalleryGrid" class="curated-gallery-grid floating-scroll" data-fs-width="6" data-fs-color="color6" data-fs-autohide="true"></div>
    </div>
  </div>
</div>
