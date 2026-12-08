<?php
/**
 * Official footer component for Coloristia.
 */
?>
<footer class="coloristia-footer back2 border-t-4 w100 mt48 pt40 pb40">
  <div class="container container-xl-mid container-sml p20">
    <div class="flex-row flex-column-sml top-around gap20">
      <!-- Column 1: Brand & description -->
      <div class="flex-column center-start gap12 w-fit">
        <div class="flex-row center-center gap10">
          <figure class="hpx30">
            <img src="<?= LOGOPAG?>" alt="Coloristia Logo" class="cover" width="30" height="30">
          </figure>
          <span class="brand-title x24 bold800 texto">Coloristia</span>
        </div>
        <p class="footer-desc textc m0 wpx-max420 line-h16">
          Generador inteligente de paletas cromáticas basado en armonía matemática y percepción visual. Diseñado para optimizar el flujo de trabajo de desarrolladores y diseñadores UI/UX.
        </p>
        <p class="footer-copy textc m0"><?= svg("registered", "ico")?> - Coloristia 2026.</p>
      </div>

      <!-- Column 2: Quick Links -->
      <div class="flex-column gap10 w-fit">
        <div class="flex-row center-start gap10">
          <figure class="hpx30">
            <img src="<?= DIR_SHOW_MEDIA_CUSTOM."logo-esc.png"?>" alt="Eber Sánchez Cornejo" class="cover" width="30" height="30">
          </figure>
          <span class="brand-title x24 bold800 texto">Eber Sánchez Cornejo</span>
        </div>
        <div class="footer-links flex-column gap8 textc">
          <a href="https://ebersanchez.cl" target="_blank" rel="noopener noreferrer" class="texto shine-hover">Sitio Web Oficial</a>
          <a href="https://clikhub.app/eber" target="_blank" rel="noopener noreferrer" class="texto shine-hover flex-row center-start gap5">
            <figure class="hpx15 wpx15">
              <img src="<?= DIR_SHOW_MEDIA_CUSTOM."logo-cursor.webp"?>" alt="Clikhub Icono" class="cover" width="15" height="15">
            </figure>
            Clikhub/@eber
          </a>
          <a href="https://github.com/eber110/coloristia" target="_blank" rel="noopener noreferrer" class="texto shine-hover">Github coloristia</a>
          <!-- <a href="https://github.com/eber110" target="_blank" rel="noopener noreferrer" class="texto shine-hover">GitHub (eber110)</a> -->
        </div>
        <p class="footer-copy textc m0"><?= svg("registered", "ico")?> - Eber Sánchez Cornejo 2026.</p>
      </div>
    </div>
  </div>
</footer>
