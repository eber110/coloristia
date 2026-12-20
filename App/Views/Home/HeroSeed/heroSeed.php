<?php
/**
 * Esfera(s) de semilla cromática activa y selector 2D + HSV + OKLCH.
 */
?>
<section class="hero-seed-container back1 border4 br12 flex-column center-center relative p16">
  <div id="heroSeedsTrack" class="hero-seeds-track">
    <!-- Semilla base inicial con fallback visual inmediato -->
    <div id="heroDefaultSeedItem" class="hero-seed-item">
      <button
        type="button"
        id="heroColorSwatch"
        class="hero-color-circle border-none pointer focus-ring6"
        aria-label="<?= e(__('coloristia.picker_open_tooltip')) ?>"
        style="background-color: #C42127;"
      ></button>
      <div class="hero-seed-label-wrap">
        <button
          type="button"
          id="heroColorLabel"
          class="hero-seed-hex-btn font-mono tabular-nums texto pointer focus-ring6"
          aria-label="<?= e(__('coloristia.picker_open_tooltip')) ?>"
        >#C42127</button>
        <div class="hero-seed-underline back5"></div>
      </div>
    </div>
  </div>

  <!-- Acción puente contextual entre Paletas y Multi-Semilla -->
  <div id="workspaceBridgeActionBar" class="workspace-bridge-bar mt12 w100 flex-row center-center">
    <button
      type="button"
      id="workspaceBridgeBtn"
      class="workspace-bridge-btn back2 border4 texto br8 pl12 pr12 pt8 pb8 x13 medium flex-row center-center gap6 pointer w100 focus-ring6"
    >
      <span id="workspaceBridgeBtnLabel"><?= e(__('coloristia.bridge_to_multiseed')) ?></span>
    </button>
  </div>

  <!-- Popover Selector de Color Coloristia (2D S/V + HSV + OKLCH + Pegado Directo) -->
  <div
    id="coloristiaPickerPopover"
    class="custom-picker-popover back1 border4 br16"
    style="display: none;"
    role="dialog"
    aria-modal="false"
    aria-hidden="true"
    aria-label="<?= e(__('coloristia.picker_dialog_label')) ?>"
  >
    <div
      class="custom-picker-2d-box br8"
      id="customPicker2DBox"
      role="application"
      aria-label="<?= e(__('coloristia.picker_2d_label')) ?>"
      tabindex="0"
    >
      <div class="custom-picker-2d-sat"></div>
      <div class="custom-picker-2d-val"></div>
      <div class="custom-picker-2d-cursor" id="customPicker2DCursor"></div>
    </div>

    <div class="custom-picker-slider-group">
      <span id="customPickerHueLabel" class="custom-picker-label x13 textc"><?= e(__('coloristia.picker_hue')) ?></span>
      <div class="custom-picker-slider-track custom-picker-hue-track focus-ring6" id="customPickerHueTrack" role="slider" aria-labelledby="customPickerHueLabel" aria-valuenow="0" aria-valuemin="0" aria-valuemax="360" tabindex="0">
        <div class="custom-picker-slider-handle" id="customPickerHueHandle"></div>
      </div>
    </div>

    <div class="custom-picker-slider-group">
      <span id="customPickerSatLabel" class="custom-picker-label x13 textc"><?= e(__('coloristia.picker_sat')) ?></span>
      <div class="custom-picker-slider-track custom-picker-sat-track focus-ring6" id="customPickerSatTrack" role="slider" aria-labelledby="customPickerSatLabel" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100" tabindex="0">
        <div class="custom-picker-slider-handle" id="customPickerSatHandle"></div>
      </div>
    </div>

    <div class="custom-picker-slider-group">
      <span id="customPickerValLabel" class="custom-picker-label x13 textc"><?= e(__('coloristia.picker_val')) ?></span>
      <div class="custom-picker-slider-track custom-picker-val-track focus-ring6" id="customPickerValTrack" role="slider" aria-labelledby="customPickerValLabel" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100" tabindex="0">
        <div class="custom-picker-slider-handle" id="customPickerValHandle"></div>
      </div>
    </div>

    <div id="customPickerOklchGroup" class="custom-picker-oklch-group" style="display: none;">
      <div class="custom-picker-slider-group">
        <span id="customPickerOklchLLabel" class="custom-picker-label x13 textc"><?= e(__('coloristia.picker_oklch_l')) ?></span>
        <div class="custom-picker-slider-track custom-picker-oklch-l-track focus-ring6" id="customPickerOklchLTrack" role="slider" aria-labelledby="customPickerOklchLLabel" aria-valuenow="55" aria-valuemin="0" aria-valuemax="100" tabindex="0">
          <div class="custom-picker-slider-handle" id="customPickerOklchLHandle"></div>
        </div>
      </div>
      <div class="custom-picker-slider-group">
        <span id="customPickerOklchCLabel" class="custom-picker-label x13 textc"><?= e(__('coloristia.picker_oklch_c')) ?></span>
        <div class="custom-picker-slider-track custom-picker-oklch-c-track focus-ring6" id="customPickerOklchCTrack" role="slider" aria-labelledby="customPickerOklchCLabel" aria-valuenow="50" aria-valuemin="0" aria-valuemax="100" tabindex="0">
          <div class="custom-picker-slider-handle" id="customPickerOklchCHandle"></div>
        </div>
      </div>
    </div>

    <div class="custom-picker-footer">
      <div class="custom-picker-preview-circle" id="customPickerPreviewCircle"></div>
      <div class="custom-picker-hex-badge back3 border4 br8">
        <input
          type="text"
          id="customPickerHexInput"
          class="custom-picker-hex-input texto font-mono tabular-nums x14 focus-ring6"
          maxlength="48"
          spellcheck="false"
          autocomplete="off"
          value="#C42127"
          placeholder="#HEX / rgb() / oklch()"
          aria-label="<?= e(__('coloristia.picker_dialog_label')) ?>"
        >
      </div>
      <button type="button" id="customPickerAcceptBtn" class="custom-picker-accept-btn back6 textw medium br8 border-none pointer focus-ring6">
        <?= e(__('coloristia.picker_accept')) ?>
      </button>
    </div>
  </div>
</section>
