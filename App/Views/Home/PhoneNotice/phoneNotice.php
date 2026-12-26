<?php
/**
 * Aviso exclusivo para teléfonos (<= 576px) indicando que las opciones avanzadas
 * están disponibles en modo tablet o escritorio.
 */
?>
<aside
  id="phoneDesktopNotice"
  class="phone-desktop-notice no-desk-css no-tablet-css back1 border4 br14 p16 flex-row start-start gap12 w100"
  role="note"
  aria-label="<?= e(__('coloristia.phone_desktop_notice_title')) ?>"
>
  <span class="phone-notice-icon back2 color7 border7 br10 flex-row center-center" aria-hidden="true">
    <?= svg("circle-info", "wpx18 hpx18") ?>
  </span>
  <div class="flex-column gap4 w-min-0">
    <strong class="x15 bold700 texto"><?= e(__('coloristia.phone_desktop_notice_title')) ?></strong>
    <p
      id="phoneDesktopNoticeText"
      class="x13 textc m0"
      data-palettes-msg="<?= e(__('coloristia.phone_desktop_notice_palettes')) ?>"
      data-multiseed-msg="<?= e(__('coloristia.phone_desktop_notice_multiseed')) ?>"
    ><?= e(__('coloristia.phone_desktop_notice_palettes')) ?></p>
  </div>
</aside>
