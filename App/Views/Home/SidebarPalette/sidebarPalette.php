<?php
/**
 * Panel lateral de selección de armonía y paleta activa siempre visible
 * (exclusivo del Estudio de Paletas).
 */
?>
<section id="sidebarPaletteDock" class="sidebar-palette-dock back1 border4 br14 p18 p-sml-14 flex-column gap14" aria-label="Selector y paleta activa">
  <div class="sidebar-palette-header flex-column gap8 pb12 border-b-4">
    <div class="sidebar-palette-title-row no-tablet-css flex-row center-between gap8">
      <div class="controls-top-intro flex-row center-start gap8">
        <span class="studio-kicker-dot back6" aria-hidden="true"></span>
        <label for="activeHarmonySelect" class="x16 bold800 texto m0">Paleta activa</label>
      </div>
      <span id="sidebarPaletteCountBadge" class="sidebar-count-pill back2 border4 br8 pl8 pr8 pt4 pb4 x12 textc font-mono">15 tonos</span>
    </div>

    <div id="palettesActiveHarmonyWrap" class="w100">
      <select id="activeHarmonySelect" class="select-control back3 border4 texto br8 x16 w100" aria-label="Armonía activa del estudio">
        <option value="monochromatic">Monocromática</option>
        <option value="complementary">Complementaria</option>
        <option value="analogousStandard">Análoga</option>
        <option value="triad">Tríada</option>
        <option value="splitComplementary">Complementaria Dividida</option>
        <option value="analogousExtended">Análoga Extendida</option>
        <option value="analogousAccented">Análoga Acentuada</option>
        <option value="tetradRectangular">Tétrada Rectangular</option>
        <option value="tetradSquare">Tétrada Cuadrada</option>
        <option value="pentagon">Pentágono</option>
        <option value="hexagon">Hexágono</option>
        <option value="goldenRatio">Proporción Áurea</option>
      </select>
    </div>
  </div>

  <!-- Contenedor dinámico de la paleta seleccionada (siempre visible en Estudio de Paletas) -->
  <div id="harmoniesGrid" class="harmonies-grid sidebar-active-palette-grid">
    <!-- Renderizado dinámicamente vía coloristia.js -->
  </div>
</section>
