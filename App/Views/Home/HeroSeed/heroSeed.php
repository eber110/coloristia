<?php
/**
 * Center seed color spheres with interactive inside controls, multi-seed track and custom 2D + OKLCH color picker popover.
 */
?>
<section class="hero-seed-container back1 border4 flex-column center-center relative p24 p-sml-16">
  <div id="heroSeedsTrack" class="hero-seeds-track">
    <!-- Base / Default Working Color Circle (Hydrated before reveal) -->
    <div id="heroDefaultSeedItem" class="hero-seed-item">
      <button type="button" id="heroColorSwatch" class="hero-color-circle border-none pointer" title="Haz clic para abrir el selector de color" aria-label="Abrir selector de color base" style="background-color: transparent;"></button>
      <div class="hero-seed-label-wrap">
        <button type="button" id="heroColorLabel" class="hero-seed-hex-btn font-mono texto pointer" title="Haz clic para abrir el selector de color" aria-label="Modificar color hexadecimal">&nbsp;</button>
        <div class="hero-seed-underline back5"></div>
      </div>
    </div>
  </div>

  <!-- Acción puente contextual entre Estudio de Paletas y Estudio Multi-Semilla -->
  <div id="workspaceBridgeActionBar" class="workspace-bridge-bar no-phone-css mt14 flex-row center-center">
    <button
      type="button"
      id="workspaceBridgeBtn"
      class="workspace-bridge-btn back2 border4 border4-hover texto br8 pl14 pr14 pt8 pb8 x14 bold600 flex-row center-center gap8 pointer"
      title="Transferir color o armonía al otro estudio"
    >
      <span id="workspaceBridgeBtnLabel"><?= e(__('coloristia.bridge_to_multiseed')) ?></span>
      <span aria-hidden="true">→</span>
    </button>
  </div>

  <!-- In-app Custom Coloristia Color Picker Popover (2D S/V Box + HSV + OKLCH + Pegado Directo) -->
  <div id="coloristiaPickerPopover" class="custom-picker-popover back1 border4" style="display: none;" role="dialog" aria-label="Selector de color personalizado">
    <!-- Cuadro 2D Saturación / Brillo -->
    <div class="custom-picker-2d-box" id="customPicker2DBox" role="application" aria-label="Área bidimensional de saturación y brillo" tabindex="0">
      <div class="custom-picker-2d-sat"></div>
      <div class="custom-picker-2d-val"></div>
      <div class="custom-picker-2d-cursor" id="customPicker2DCursor"></div>
    </div>

    <!-- Tono (Hue) -->
    <div class="custom-picker-slider-group">
      <span id="customPickerHueLabel" class="custom-picker-label x16 textc">Tono</span>
      <div class="custom-picker-slider-track custom-picker-hue-track" id="customPickerHueTrack" role="slider" aria-labelledby="customPickerHueLabel" aria-label="Tono" aria-valuenow="0" aria-valuemin="0" aria-valuemax="360" tabindex="0">
        <div class="custom-picker-slider-handle" id="customPickerHueHandle"></div>
      </div>
    </div>

    <!-- Saturación (Saturation) -->
    <div class="custom-picker-slider-group">
      <span id="customPickerSatLabel" class="custom-picker-label x16 textc">Saturación</span>
      <div class="custom-picker-slider-track custom-picker-sat-track" id="customPickerSatTrack" role="slider" aria-labelledby="customPickerSatLabel" aria-label="Saturación" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100" tabindex="0">
        <div class="custom-picker-slider-handle" id="customPickerSatHandle"></div>
      </div>
    </div>

    <!-- Brillo (Value / Brightness) -->
    <div class="custom-picker-slider-group">
      <span id="customPickerValLabel" class="custom-picker-label x16 textc">Brillo</span>
      <div class="custom-picker-slider-track custom-picker-val-track" id="customPickerValTrack" role="slider" aria-labelledby="customPickerValLabel" aria-label="Brillo" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100" tabindex="0">
        <div class="custom-picker-slider-handle" id="customPickerValHandle"></div>
      </div>
    </div>

    <!-- Sliders OKLCH Perceptuales (visibles en modo/motor OKLCH en tablet/escritorio) -->
    <div id="customPickerOklchGroup" class="custom-picker-oklch-group no-phone-css" style="display: none;">
      <div class="custom-picker-slider-group">
        <span id="customPickerOklchLLabel" class="custom-picker-label x16 textc">Luminosidad OKLCH (L)</span>
        <div class="custom-picker-slider-track custom-picker-oklch-l-track" id="customPickerOklchLTrack" role="slider" aria-labelledby="customPickerOklchLLabel" aria-valuenow="55" aria-valuemin="0" aria-valuemax="100" tabindex="0">
          <div class="custom-picker-slider-handle" id="customPickerOklchLHandle"></div>
        </div>
      </div>
      <div class="custom-picker-slider-group">
        <span id="customPickerOklchCLabel" class="custom-picker-label x16 textc">Croma OKLCH (C)</span>
        <div class="custom-picker-slider-track custom-picker-oklch-c-track" id="customPickerOklchCTrack" role="slider" aria-labelledby="customPickerOklchCLabel" aria-valuenow="50" aria-valuemin="0" aria-valuemax="100" tabindex="0">
          <div class="custom-picker-slider-handle" id="customPickerOklchCHandle"></div>
        </div>
      </div>
    </div>

    <!-- Footer: Preview Circle + Color Input (acepta HEX, rgb(), hsl(), oklch()) + Aceptar Button -->
    <div class="custom-picker-footer">
      <div class="custom-picker-preview-circle" id="customPickerPreviewCircle" title="Color actual"></div>
      <div class="custom-picker-hex-badge back3 border4 br10">
        <input type="text" id="customPickerHexInput" class="custom-picker-hex-input texto font-mono x18 upper" maxlength="48" spellcheck="false" autocomplete="off" value="" placeholder="#HEX / rgb() / oklch()" aria-label="Código de color">
      </div>
      <button type="button" id="customPickerAcceptBtn" class="custom-picker-accept-btn textw bold600 br10 border-none pointer" title="Aceptar selección">Aceptar</button>
    </div>
  </div>
</section>
