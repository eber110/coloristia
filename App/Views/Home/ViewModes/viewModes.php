<?php
/**
 * Contenedores modulares para las vistas avanzadas de paleta:
 * Tiras Verticales (Lock + Reordenar), Rueda Cromática SVG, Live UI Mockup y Matriz WCAG + Daltonismo.
 *
 * @var bool|null $isPremium
 * @var string|null $activeMode
 */
$isPro = !empty($isPremium) && (($activeMode ?? "standard") === "premium");
?>
<div id="viewModesContainer" class="no-phone-css" style="display: none;">
  <!-- Vista: Tiras Verticales Full-Height (Estándar + Premium) -->
  <div id="viewPanelStrips" style="display: none;">
    <div class="flex-row center-between wrap gap10 mb14">
      <span class="view-mode-hint textc">Arrastra para reordenar las tiras o usa el pin para fijar tonos al regenerar.</span>
    </div>
    <div id="stripsViewContainer"></div>
  </div>

  <!-- Vista: Live UI Mockup Claro/Oscuro (Premium) -->
  <div id="viewPanelMockup" style="display: none;">
    <div class="flex-row center-between wrap gap10 mb14">
      <span class="view-mode-hint textc">Simulación en vivo de interfaz SaaS con jerarquía de marca, neutrales y semánticos.</span>
      <button type="button" id="mockupThemeToggleBtn" class="btn btn-outline btn-sm border4 border4-hover texto back-none br8 pointer">Cambiar a Tema Oscuro</button>
    </div>
    <div id="uiMockupCanvas" class="ui-mockup-canvas" data-mockup-theme="light"></div>
  </div>

  <!-- Vista: Matriz WCAG N×N + Simulador de Daltonismo (Premium) -->
  <div id="viewPanelMatrix" style="display: none;">
    <div class="flex-row center-between wrap gap12 mb14">
      <div>
        <h3 class="matrix-section-title bold800 texto m0">Matriz Cruzada de Contraste WCAG 2.1</h3>
        <span class="view-mode-hint textc">Verifica cada combinación fondo × texto para AA (4.5:1) y AAA (7.0:1).</span>
      </div>
      <div class="vision-filter-group flex-row center-start gap8">
        <label for="visionFilterSelect" class="control-label x16 textc nowrap">Visión:</label>
        <select id="visionFilterSelect" class="select-control back3 border4 texto br8">
          <option value="none">Visión Normal (Tricromática)</option>
          <option value="protanopia">Protanopia (Sin rojo)</option>
          <option value="deuteranopia">Deuteranopia (Sin verde)</option>
          <option value="tritanopia">Tritanopia (Sin azul)</option>
          <option value="achromatopsia">Acromatopsia (Escala grises)</option>
        </select>
      </div>
    </div>
    <div id="wcagMatrixWrapper" class="wcag-matrix-wrapper"></div>
    <h4 class="vision-sim-heading bold600 textc upper tracking-wider mt16 mb10">Simulador de Daltonismo</h4>
    <div id="visionSimGrid" class="vision-sim-grid"></div>
  </div>
</div>
