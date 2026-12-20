<?php
/**
 * Contenedores modulares para las vistas de paleta:
 * 1. Tiras Verticales + Colores de Texto y Fondo del Sistema integrados
 * 2. Vista Previa UI Claro/Oscuro
 * 3. Matriz WCAG N×N + Simulador de Daltonismo
 *
 * @var bool|null $isPremium
 * @var string|null $activeMode
 * @var bool|null $showAdvancedViews
 */
$isPro = !empty($isPremium) && (($activeMode ?? "standard") === "premium");
$hasAdvancedTabs = !empty($showAdvancedViews);
?>
<div id="viewModesContainer" style="display: none;">
  <!-- Vista 1: Tiras Interactivas + Colores de Texto y Fondo integrados -->
  <div id="viewPanelStrips" class="flex-column gap20" role="tabpanel" aria-labelledby="tabViewStrips" style="display: none;">
    <div class="flex-column gap10">
      <div id="stripsViewContainer"></div>
      <p class="view-mode-hint x12 textc m0"><?= e(__('coloristia.strips_hint')) ?></p>
    </div>

    <!-- Colores de Texto y Fondo del Sistema integrados dentro de Tiras -->
    <div id="paletteTextColorsCard" class="palette-text-card pt16 border-t-4 flex-column gap12">
      <div class="flex-row center-between wrap gap8">
        <div class="flex-column gap2">
          <h3 id="paletteTextCardTitle" class="x15 semibold texto m0"><?= e(__('coloristia.text_surface_title')) ?></h3>
          <p id="paletteTextCardSubtitle" class="x13 textc m0"><?= e(__('coloristia.text_surface_subtitle')) ?></p>
        </div>
      </div>

      <div id="paletteTextAccordionCollapse" class="palette-text-accordion-collapse">
        <div class="palette-text-card-body grid col2 col-sml-1 gap12 w100">
          <!-- Superficie Clara -->
          <div class="palette-text-sample-block back2 border4 br12 p12 flex-column gap10" id="darkTextSampleBlock">
            <div class="flex-row center-between gap8">
              <span class="x13 semibold texto"><?= e(__('coloristia.light_mode_label')) ?></span>
              <span class="palette-text-ratio-badge is-wcag-pass font-mono tabular-nums" id="darkTextWcagBadge">15.2:1 AAA</span>
            </div>

            <div class="surface-tokens-strip grid col3 gap8">
              <button type="button" class="surface-mini-swatch surface-swatch-body br8 pointer focus-ring6" id="copyLightBodyBtn">
                <span class="surface-swatch-code font-mono tabular-nums" id="lightBodyValue">#F8FAFC</span>
                <span class="surface-swatch-label"><?= e(__('coloristia.text_surface_body')) ?></span>
                <span class="copy-hint" aria-hidden="true"><?= e(__('coloristia.copy_label')) ?></span>
              </button>
              <button type="button" class="surface-mini-swatch surface-swatch-primary br8 pointer focus-ring6" id="copyDarkTextBtn">
                <span class="surface-swatch-code font-mono tabular-nums" id="darkTextColorValue">#000000</span>
                <span class="surface-swatch-label"><?= e(__('coloristia.text_surface_primary')) ?></span>
                <span class="copy-hint" aria-hidden="true"><?= e(__('coloristia.copy_label')) ?></span>
              </button>
              <button type="button" class="surface-mini-swatch surface-swatch-secondary br8 pointer focus-ring6" id="copyLightSecondaryTextBtn">
                <span class="surface-swatch-code font-mono tabular-nums" id="lightSecondaryTextValue">#475569</span>
                <span class="surface-swatch-label"><?= e(__('coloristia.text_surface_secondary')) ?></span>
                <span class="copy-hint" aria-hidden="true"><?= e(__('coloristia.copy_label')) ?></span>
              </button>
            </div>

            <div class="palette-text-preview-box is-light-surface br8" id="darkTextPreviewSurface">
              <div class="palette-text-preview-heading" id="darkTextHeading"><?= e(__('coloristia.preview_heading_sample')) ?></div>
              <div class="palette-text-preview-body" id="darkTextBody"><?= e(__('coloristia.preview_body_light')) ?></div>
              <span class="palette-text-ratio-label" id="darkTextRatioLabel"><?= e(__('coloristia.contrast_light_label')) ?></span>
            </div>
          </div>

          <!-- Superficie Oscura -->
          <div class="palette-text-sample-block back2 border4 br12 p12 flex-column gap10" id="lightTextSampleBlock">
            <div class="flex-row center-between gap8">
              <span class="x13 semibold texto"><?= e(__('coloristia.dark_mode_label')) ?></span>
              <span class="palette-text-ratio-badge is-wcag-pass font-mono tabular-nums" id="lightTextWcagBadge">15.2:1 AAA</span>
            </div>

            <div class="surface-tokens-strip grid col3 gap8">
              <button type="button" class="surface-mini-swatch surface-swatch-body br8 pointer focus-ring6" id="copyDarkBodyBtn">
                <span class="surface-swatch-code font-mono tabular-nums" id="darkBodyValue">#0F172A</span>
                <span class="surface-swatch-label"><?= e(__('coloristia.text_surface_body')) ?></span>
                <span class="copy-hint" aria-hidden="true"><?= e(__('coloristia.copy_label')) ?></span>
              </button>
              <button type="button" class="surface-mini-swatch surface-swatch-primary br8 pointer focus-ring6" id="copyLightTextBtn">
                <span class="surface-swatch-code font-mono tabular-nums" id="lightTextColorValue">#FFFFFF</span>
                <span class="surface-swatch-label"><?= e(__('coloristia.text_surface_primary')) ?></span>
                <span class="copy-hint" aria-hidden="true"><?= e(__('coloristia.copy_label')) ?></span>
              </button>
              <button type="button" class="surface-mini-swatch surface-swatch-secondary br8 pointer focus-ring6" id="copyDarkSecondaryTextBtn">
                <span class="surface-swatch-code font-mono tabular-nums" id="darkSecondaryTextValue">#CBD5E1</span>
                <span class="surface-swatch-label"><?= e(__('coloristia.text_surface_secondary')) ?></span>
                <span class="copy-hint" aria-hidden="true"><?= e(__('coloristia.copy_label')) ?></span>
              </button>
            </div>

            <div class="palette-text-preview-box is-dark-surface br8" id="lightTextPreviewSurface">
              <div class="palette-text-preview-heading" id="lightTextHeading"><?= e(__('coloristia.preview_heading_sample')) ?></div>
              <div class="palette-text-preview-body" id="lightTextBody"><?= e(__('coloristia.preview_body_dark')) ?></div>
              <span class="palette-text-ratio-label" id="lightTextRatioLabel"><?= e(__('coloristia.contrast_dark_label')) ?></span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Vista 2: Vista Previa UI Claro/Oscuro -->
  <div id="viewPanelMockup" role="tabpanel" <?= $hasAdvancedTabs ? 'aria-labelledby="tabViewMockup"' : 'aria-label="' . e(__('coloristia.view_mockup')) . '"' ?> style="display: none;">
    <div class="flex-row center-between wrap gap10 mb12">
      <span class="view-mode-hint x13 textc"><?= e(__('coloristia.mockup_hint')) ?></span>
      <button type="button" id="mockupThemeToggleBtn" class="btn-nav back2 border4 texto br8 x13 medium pointer focus-ring6">
        <?= e(__('coloristia.mockup_to_dark')) ?>
      </button>
    </div>
    <div id="uiMockupCanvas" class="ui-mockup-canvas" data-mockup-theme="light"></div>
  </div>

  <!-- Vista 3: Matriz WCAG N×N + Simulador de Daltonismo -->
  <div id="viewPanelMatrix" role="tabpanel" <?= $hasAdvancedTabs ? 'aria-labelledby="tabViewMatrix"' : 'aria-label="' . e(__('coloristia.view_matrix')) . '"' ?> style="display: none;">
    <div class="flex-row center-between wrap gap12 mb12">
      <div class="flex-column gap2">
        <h3 class="matrix-section-title x16 semibold texto m0"><?= e(__('coloristia.matrix_title')) ?></h3>
        <span class="view-mode-hint x13 textc"><?= e(__('coloristia.matrix_hint')) ?></span>
      </div>
      <div class="vision-filter-group flex-row center-start gap8">
        <label for="visionFilterSelect" class="control-label x13 textc nowrap"><?= e(__('coloristia.vision_label')) ?></label>
        <select id="visionFilterSelect" class="select-control back3 border4 texto br8 x14 focus-ring6">
          <option value="none"><?= e(__('coloristia.vision_normal')) ?></option>
          <option value="protanopia"><?= e(__('coloristia.vision_protanopia')) ?></option>
          <option value="deuteranopia"><?= e(__('coloristia.vision_deuteranopia')) ?></option>
          <option value="tritanopia"><?= e(__('coloristia.vision_tritanopia')) ?></option>
          <option value="achromatopsia"><?= e(__('coloristia.vision_achromatopsia')) ?></option>
        </select>
      </div>
    </div>
    <div id="wcagMatrixWrapper" class="wcag-matrix-wrapper"></div>
    <h4 class="vision-sim-heading x14 semibold texto mt16 mb10"><?= e(__('coloristia.vision_sim_title')) ?></h4>
    <div id="visionSimGrid" class="vision-sim-grid"></div>
  </div>
</div>
