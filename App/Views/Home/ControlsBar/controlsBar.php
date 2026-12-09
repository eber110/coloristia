<?php
/**
 * Workspace top utility bar (image extractor, curated gallery, export modal, saved projects).
 *
 * @var bool|null $showProTools Muestra Imagen y Curadas (solo modo premium/pro).
 */
$showProTools = !empty($showProTools);
?>
<section class="controls-panel controls-utility-strip no-phone-css back1 border4 br14 pt12 pb12 pl20 pr20 pl-sml-14 pr-sml-14">
  <!-- Top bar: Studio badge and workspace modal actions -->
  <div class="controls-top-bar w100 flex-row center-between wrap gap12">
    <div class="controls-top-intro no-phone flex-row center-start gap8">
      <span class="studio-kicker-dot back6" aria-hidden="true"></span>
      <span class="controls-top-subtitle x16 bold600 upper textc">Laboratorio cromático</span>
    </div>
    <div class="controls-top-actions flex-row center-start wrap gap10">
      <?php if ($showProTools): ?>
      <button type="button" id="openImageExtractorBtn" class="btn btn-outline btn-sm border4 border4-hover texto back-none br8 pointer hidden" data-studio-scope="multi" title="Extraer paleta desde una imagen">
        <?= svg("images", "ico") ?>
        <span><?= e(__('coloristia.image_btn')) ?></span>
      </button>
      <button type="button" id="openCuratedGalleryBtn" class="btn btn-outline btn-sm border4 border4-hover texto back-none br8 pointer hidden" data-studio-scope="multi" title="Explorar galería de paletas curadas">
        <?= svg("palette", "ico") ?>
        <span><?= e(__('coloristia.curated_btn')) ?></span>
      </button>
      <?php endif; ?>
      <button type="button" id="openExportModalBtn" class="btn btn-outline btn-sm border4 border4-hover texto back-none br8 pointer" title="Exportar paleta en CSS, Tailwind o JSON">
        <?= svg("code-solid", "ico") ?>
        <span><?= e(__('coloristia.export_btn')) ?></span>
      </button>
      <button type="button" id="openProjectsModalBtn" class="btn btn-outline btn-sm border4 border4-hover texto back-none br8 pointer">
        <?= e(__('coloristia.my_palettes_btn')) ?>
      </button>
    </div>
  </div>
</section>
