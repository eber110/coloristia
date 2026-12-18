<?php
/**
 * Panel lateral de selección de armonía y lista vertical de tonos activos
 * (Estudio de Paletas).
 */
?>
<section id="sidebarPaletteDock" class="sidebar-palette-dock back1 border4 br12 p16 flex-column gap12" aria-label="<?= e(__('coloristia.active_palette_title')) ?>">
  <div class="sidebar-palette-header flex-column gap8 pb12 border-b-4">
    <div class="flex-row center-between gap8">
      <label for="activeHarmonySelect" class="x14 semibold texto m0"><?= e(__('coloristia.active_palette_title')) ?></label>
      <span id="sidebarPaletteCountBadge" class="x12 textc font-mono tabular-nums">15 tonos</span>
    </div>

    <div id="palettesActiveHarmonyWrap" class="w100">
      <select id="activeHarmonySelect" class="select-control back3 border4 texto br8 x14 w100 focus-ring6" aria-label="<?= e(__('coloristia.active_harmony_label')) ?>">
        <option value="monochromatic"><?= e(__('coloristia.harmony_monochromatic')) ?></option>
        <option value="complementary"><?= e(__('coloristia.harmony_complementary')) ?></option>
        <option value="analogousStandard"><?= e(__('coloristia.harmony_analogousStandard')) ?></option>
        <option value="triad"><?= e(__('coloristia.harmony_triad')) ?></option>
        <option value="splitComplementary"><?= e(__('coloristia.harmony_splitComplementary')) ?></option>
        <option value="analogousExtended"><?= e(__('coloristia.harmony_analogousExtended')) ?></option>
        <option value="analogousAccented"><?= e(__('coloristia.harmony_analogousAccented')) ?></option>
        <option value="tetradRectangular"><?= e(__('coloristia.harmony_tetradRectangular')) ?></option>
        <option value="tetradSquare"><?= e(__('coloristia.harmony_tetradSquare')) ?></option>
        <option value="pentagon"><?= e(__('coloristia.harmony_pentagon')) ?></option>
        <option value="hexagon"><?= e(__('coloristia.harmony_hexagon')) ?></option>
        <option value="goldenRatio"><?= e(__('coloristia.harmony_goldenRatio')) ?></option>
      </select>
    </div>
  </div>

  <!-- Lista dinámica de muestras de la armonía seleccionada -->
  <div id="harmoniesGrid" class="harmonies-grid sidebar-active-palette-grid"></div>
</section>
