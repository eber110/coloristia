<?php
/**
 * Modal modular de Galería Curada de Paletas de Inspiración.
 */
?>
<div id="curatedGalleryModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="curatedGalleryModalTitle">
  <div class="modal-backdrop" data-close-modal="curatedGalleryModal"></div>
  <button type="button" class="modal-overlay-close" data-close-modal="curatedGalleryModal" aria-label="Cerrar">&times;</button>
  <div class="modal-card modal-card-export">
    <div class="modal-card-head">
      <h3 id="curatedGalleryModalTitle" class="modal-card-title bold600">Galería Curada de Inspiración</h3>
      <button type="button" class="modal-close-btn" data-close-modal="curatedGalleryModal" aria-label="Cerrar">&times;</button>
    </div>
    <div class="modal-card-body flex-column gap14">
      <div class="flex-row gap8 flex-wrap">
        <button type="button" class="view-mode-tab is-active" data-curated-cat="all">Todas</button>
        <button type="button" class="view-mode-tab" data-curated-cat="saas">SaaS</button>
        <button type="button" class="view-mode-tab" data-curated-cat="editorial">Editorial</button>
        <button type="button" class="view-mode-tab" data-curated-cat="neon">Neón</button>
        <button type="button" class="view-mode-tab" data-curated-cat="nature">Naturaleza</button>
        <button type="button" class="view-mode-tab" data-curated-cat="minimal">Minimal</button>
      </div>
      <div id="curatedGalleryGrid" class="curated-gallery-grid"></div>
    </div>
  </div>
</div>
