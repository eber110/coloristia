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
<div id="viewModesContainer" class="view-modes-container" style="display: none;">
  <!-- Vista 2: Tiras Verticales Full-Height (Estándar + Premium) -->
  <div id="viewPanelStrips" class="view-mode-panel" style="display: none;">
    <div class="flex-row justify-between items-center flex-wrap gap10 mb14">
      <span class="view-mode-hint text-muted">Arrastra para reordenar las tiras o usa el pin para fijar tonos al regenerar.</span>
    </div>
    <div id="stripsViewContainer"></div>
  </div>

  <!-- Vista 3: Rueda Cromática SVG Interactiva (Premium) -->
  <div id="viewPanelWheel" class="view-mode-panel" style="display: none;">
    <div class="wheel-studio-layout">
      <div class="wheel-svg-wrap">
        <svg id="colorWheelSvg" viewBox="0 0 320 320" width="320" height="320" class="color-wheel-svg" role="img" aria-label="Rueda cromática interactiva"></svg>
      </div>
      <div class="flex-column gap12" style="flex: 1; min-width: 240px;">
        <h3 class="wheel-studio-title bold800 text-white" style="margin: 0;">Geometría Cromática en Vivo</h3>
        <p class="view-mode-hint text-muted" style="margin: 0;">
          Arrastra sobre la rueda para rotar el matiz base en tiempo real y observar los ángulos de la armonía seleccionada.
        </p>
        <div id="wheelAnglesInfo" class="wheel-angles-grid"></div>
      </div>
    </div>
  </div>

  <!-- Vista 4: Live UI Mockup Claro/Oscuro (Premium) -->
  <div id="viewPanelMockup" class="view-mode-panel" style="display: none;">
    <div class="flex-row justify-between items-center flex-wrap gap10 mb14">
      <span class="view-mode-hint text-muted">Simulación en vivo de interfaz SaaS con jerarquía de marca, neutrales y semánticos.</span>
      <button type="button" id="mockupThemeToggleBtn" class="btn btn-outline btn-sm">Cambiar a Tema Oscuro</button>
    </div>
    <div id="uiMockupCanvas" class="ui-mockup-canvas" data-mockup-theme="light"></div>
  </div>

  <!-- Vista 5: Matriz WCAG N×N + Simulador de Daltonismo (Premium) -->
  <div id="viewPanelMatrix" class="view-mode-panel" style="display: none;">
    <div class="flex-row justify-between items-center flex-wrap gap12 mb14">
      <div>
        <h3 class="matrix-section-title bold800 text-white" style="margin: 0;">Matriz Cruzada de Contraste WCAG 2.1</h3>
        <span class="view-mode-hint text-muted">Verifica cada combinación fondo × texto para AA (4.5:1) y AAA (7.0:1).</span>
      </div>
      <div class="flex-row items-center gap8" style="flex-shrink: 0;">
        <label for="visionFilterSelect" class="control-label" style="white-space: nowrap; flex-shrink: 0;">Visión:</label>
        <select id="visionFilterSelect" class="select-control">
          <option value="none">Visión Normal (Tricromática)</option>
          <option value="protanopia">Protanopia (Sin rojo)</option>
          <option value="deuteranopia">Deuteranopia (Sin verde)</option>
          <option value="tritanopia">Tritanopia (Sin azul)</option>
          <option value="achromatopsia">Acromatopsia (Escala grises)</option>
        </select>
      </div>
    </div>
    <div id="wcagMatrixWrapper" class="wcag-matrix-wrapper"></div>
    <h4 class="vision-sim-heading bold600 text-muted mt16 mb10" style="text-transform: uppercase; letter-spacing: 0.05em;">Simulador de Daltonismo</h4>
    <div id="visionSimGrid" class="vision-sim-grid"></div>
  </div>
</div>
