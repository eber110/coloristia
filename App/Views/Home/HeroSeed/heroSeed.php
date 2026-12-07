<?php
/**
 * Center seed color display with interactive badges, multi-seed track and custom 2D + OKLCH color picker popover.
 *
 * @var bool|null $showPremiumUi
 */
$showCrossOption = !empty($showPremiumUi);
?>
<section class="hero-seed-container">
  <div id="heroSeedsTrack" class="hero-seeds-track">
    <!-- Base / Default Working Color Circle (Always visible, changes on refresh or random) -->
    <div id="heroDefaultSeedItem" class="hero-seed-item">
      <button type="button" id="heroColorSwatch" class="hero-color-circle" title="Haz clic para abrir el selector de color" aria-label="Abrir selector de color base" style="background-color: #C42127; border: none; cursor: pointer;"></button>
      <div class="hero-seed-label-wrap">
        <button type="button" id="heroColorLabel" class="hero-seed-hex-btn font-mono" title="Haz clic para abrir el selector de color" aria-label="Modificar color hexadecimal #C42127">#C42127</button>
        <div class="hero-seed-underline"></div>
      </div>
    </div>
  </div>

  <!-- Barra de Compositor Multi-Semilla -->
  <div class="hero-composer-bar flex-row items-center justify-center gap10 flex-wrap mt12">
    <button type="button" id="toolbarAddSeedBtn" class="btn btn-outline btn-sm" title="Agregar otra semilla de color al compositor">
      <?= svg("add", "icon-xs") ?>
      <span>Agregar Seed</span>
    </button>
    <div class="flex-row items-center gap8">
      <label for="combineModeSelect" class="text-xs text-muted">Modo:</label>
      <select id="combineModeSelect" class="select-control" style="height: 32px; padding: 0 10px; font-size: 0.78rem;" aria-label="Modo de combinación multi-semilla">
        <option value="single">Semilla Única</option>
        <option value="bridge">Puente (2+ colores)</option>
        <option value="roles">Sistema UI 60–30–10</option>
        <?php if ($showCrossOption): ?>
          <option value="cross">Armonización Cruzada (Pro)</option>
        <?php endif; ?>
      </select>
    </div>
  </div>

  <!-- In-app Custom Coloristia Color Picker Popover (2D S/V Box + HSV + OKLCH + Pegado Directo) -->
  <div id="coloristiaPickerPopover" class="custom-picker-popover" style="display: none;" role="dialog" aria-label="Selector de color personalizado">
    <!-- Cuadro 2D Saturación / Brillo -->
    <div class="custom-picker-2d-box" id="customPicker2DBox" role="application" aria-label="Área bidimensional de saturación y brillo" tabindex="0">
      <div class="custom-picker-2d-sat"></div>
      <div class="custom-picker-2d-val"></div>
      <div class="custom-picker-2d-cursor" id="customPicker2DCursor"></div>
    </div>

    <!-- Tono (Hue) -->
    <div class="custom-picker-slider-group">
      <span id="customPickerHueLabel" class="custom-picker-label">Tono</span>
      <div class="custom-picker-slider-track custom-picker-hue-track" id="customPickerHueTrack" role="slider" aria-labelledby="customPickerHueLabel" aria-label="Tono" aria-valuenow="0" aria-valuemin="0" aria-valuemax="360" tabindex="0">
        <div class="custom-picker-slider-handle" id="customPickerHueHandle"></div>
      </div>
    </div>

    <!-- Saturación (Saturation) -->
    <div class="custom-picker-slider-group">
      <span id="customPickerSatLabel" class="custom-picker-label">Saturación</span>
      <div class="custom-picker-slider-track custom-picker-sat-track" id="customPickerSatTrack" role="slider" aria-labelledby="customPickerSatLabel" aria-label="Saturación" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100" tabindex="0">
        <div class="custom-picker-slider-handle" id="customPickerSatHandle"></div>
      </div>
    </div>

    <!-- Brillo (Value / Brightness) -->
    <div class="custom-picker-slider-group">
      <span id="customPickerValLabel" class="custom-picker-label">Brillo</span>
      <div class="custom-picker-slider-track custom-picker-val-track" id="customPickerValTrack" role="slider" aria-labelledby="customPickerValLabel" aria-label="Brillo" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100" tabindex="0">
        <div class="custom-picker-slider-handle" id="customPickerValHandle"></div>
      </div>
    </div>

    <!-- Sliders OKLCH Perceptuales (visibles en modo/motor OKLCH) -->
    <div id="customPickerOklchGroup" class="custom-picker-oklch-group" style="display: none;">
      <div class="custom-picker-slider-group">
        <span id="customPickerOklchLLabel" class="custom-picker-label">Luminosidad OKLCH (L)</span>
        <div class="custom-picker-slider-track custom-picker-oklch-l-track" id="customPickerOklchLTrack" role="slider" aria-labelledby="customPickerOklchLLabel" aria-valuenow="55" aria-valuemin="0" aria-valuemax="100" tabindex="0">
          <div class="custom-picker-slider-handle" id="customPickerOklchLHandle"></div>
        </div>
      </div>
      <div class="custom-picker-slider-group">
        <span id="customPickerOklchCLabel" class="custom-picker-label">Croma OKLCH (C)</span>
        <div class="custom-picker-slider-track custom-picker-oklch-c-track" id="customPickerOklchCTrack" role="slider" aria-labelledby="customPickerOklchCLabel" aria-valuenow="50" aria-valuemin="0" aria-valuemax="100" tabindex="0">
          <div class="custom-picker-slider-handle" id="customPickerOklchCHandle"></div>
        </div>
      </div>
    </div>

    <!-- Footer: Preview Circle + Color Input (acepta HEX, rgb(), hsl(), oklch()) + Aceptar Button -->
    <div class="custom-picker-footer">
      <div class="custom-picker-preview-circle" id="customPickerPreviewCircle" title="Color actual"></div>
      <div class="custom-picker-hex-badge">
        <input type="text" id="customPickerHexInput" class="custom-picker-hex-input" maxlength="48" spellcheck="false" autocomplete="off" value="#C42127" placeholder="#HEX / rgb() / oklch()" aria-label="Código de color">
      </div>
      <button type="button" id="customPickerAcceptBtn" class="custom-picker-accept-btn" title="Aceptar selección">Aceptar</button>
    </div>
  </div>
</section>
