<?php
/**
 * Pie de página oficial de Coloristia.
 */
?>
<footer class="coloristia-footer back1 border-t-4 w100 mt32 pt24 pb32">
  <div class="studio-window-frame w100 m-auto pl24 pr24 pl-mid-16 pr-mid-16 pl-sml-12 pr-sml-12">
    <div class="flex-row flex-column-sml top-between gap24">
      <div class="flex-column gap8 wpx-max420">
        <div class="flex-row center-start gap8">
          <figure class="hpx26 brand-logo-wrap m0">
            <img src="<?= LOGOPAG ?>" alt="Coloristia" class="brand-logo-img" width="26" height="26">
          </figure>
          <span class="x16 semibold texto">Coloristia</span>
        </div>
        <p class="footer-desc x13 textc m0 line-h15"><?= e(__('coloristia.footer_desc')) ?></p>
        <p class="footer-copy x12 textc m0 flex-row center-start gap6">
          <?= svg("registered", "ico") ?>
          <span>Coloristia 2026</span>
        </p>
      </div>

      <div class="flex-column gap8">
        <div class="flex-row center-start gap8">
          <figure class="hpx24 wpx24 m0">
            <img src="<?= DIR_SHOW_MEDIA_CUSTOM . 'logo-esc.png' ?>" alt="Eber Sánchez Cornejo" class="cover" width="24" height="24">
          </figure>
          <span class="x15 semibold texto">Eber Sánchez Cornejo</span>
        </div>
        <div class="footer-links flex-row wrap gap16 x13 textc">
          <a href="https://ebersanchez.cl" target="_blank" rel="noopener noreferrer" class="texto no-decor focus-ring6"><?= e(__('coloristia.footer_official_site')) ?></a>
          <a href="https://clikhub.app/eber" target="_blank" rel="noopener noreferrer" class="texto no-decor flex-row center-start gap6 focus-ring6">
            <figure class="hpx14 wpx14 m0">
              <img src="<?= DIR_SHOW_MEDIA_CUSTOM . 'logo-cursor.webp' ?>" alt="Clikhub" class="cover" width="14" height="14">
            </figure>
            <span>Clikhub/@eber</span>
          </a>
          <a href="https://github.com/eber110/coloristia" target="_blank" rel="noopener noreferrer" class="texto no-decor focus-ring6"><?= e(__('coloristia.footer_github')) ?></a>
        </div>
      </div>
    </div>
  </div>
</footer>
