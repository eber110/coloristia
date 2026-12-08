<?php
/**
 * Chromatic harmony dashboard and project save panel.
 *
 * @var bool $isLoggedIn
 * @var bool|null $isPremium
 * @var string|null $activeMode
 */
$isProActive = !empty($isPremium) && (($activeMode ?? "standard") === "premium");
$showAdvancedViews = !empty($showPremiumUi);
?>
<section id="harmoniesSection" class="harmonies-section back1 border4 br14 p22 p-sml-16 w100">
  <div class="harmonies-header w100 flex-row center-between wrap gap14 pb16 mb20 border-b-4">
    <!-- Section title + contextual active selector (Multi-Semilla) -->
    <div class="harmonies-title-group flex-row center-start wrap gap12">
      <h2 class="harmonies-title x22 bold800 texto m0">
        <span id="harmoniesSectionTitleText"><?= e(__('coloristia.studio_palettes')) ?></span>
        <span id="baseColorLabel" class="base-color-pill back2 color7 border7 br8 font-mono bold600"></span>
      </h2>

      <!-- Selector de estrategia visible en Estudio Multi-Semilla -->
      <div id="multiSeedActiveStrategyWrap" class="flex-row center-start gap8 hidden">
        <label for="activeMultiStrategySelect" class="control-label x14 textc nowrap"><?= e(__('coloristia.active_strategy_label')) ?></label>
        <select id="activeMultiStrategySelect" class="select-control back3 border4 texto br8 x16" aria-label="Estrategia multi-semilla activa">
          <option value="roles"><?= e(__('coloristia.combine_roles')) ?></option>
          <option value="bridge"><?= e(__('coloristia.combine_bridge')) ?></option>
          <option value="cross"><?= e(__('coloristia.combine_cross')) ?></option>
        </select>
      </div>
    </div>

    <!-- Save Project Bar -->
    <div class="save-project-bar no-phone-css flex-row center-end wrap gap10">
      <input
        type="text"
        id="projectNameInput"
        class="input-control back3 border4 texto br8 hpx44 x16"
        placeholder="Nombre del proyecto"
        data-auto="true"
        aria-label="Nombre del proyecto"
      >
      <?php if ($isProActive): ?>
        <input
          type="text"
          id="projectFolderInput"
          class="input-control back3 border4 texto br8 hpx44 x16 wpx-max145"
          placeholder="Carpeta (opcional)"
          aria-label="Carpeta del proyecto"
        >
        <input
          type="text"
          id="projectTagsInput"
          class="input-control tags-input"
          placeholder="Etiquetas..."
          data-max-tags="6"
          aria-label="Etiquetas del proyecto"
        >
      <?php endif; ?>
      <button type="button" id="saveProjectBtn" class="btn-primary back6-hover textw bold600 br8 border-none pointer">
        Guardar
      </button>
    </div>
  </div>

  <!-- Compositor Multi-Semilla (exclusivo del Estudio Multi-Semilla en vista Compositor) -->
  <div id="multiSeedComposerPanel" class="multi-seed-composer-panel back2 border4 br12 p18 flex-column gap18 mb16" style="display: none;">
    <div id="multiSeedPrimaryBlock" class="flex-column gap10">
      <div class="flex-row center-between wrap gap8">
        <div>
          <h3 id="multiSeedResultTitle" class="composer-panel-title bold800 texto m0">Sistema UI 60–30–10</h3>
          <p id="multiSeedResultDesc" class="composer-panel-desc textc mt4 mb0"></p>
        </div>
      </div>
      <div id="multiSeedResultGrid" class="multi-seed-result-grid"></div>
    </div>
    <div id="multiSeedExtraSections" class="flex-column gap16"></div>

    <!-- Acordeón nativo del framework (colapsado por defecto) para escalas 50-950 por rol -->
    <div id="multiSeedRoleScalesAccordion" class="accordion studio-native-accordion no-phone-css">
      <div class="accordion-item back1 border4 br12 overflow-hidden">
        <div class="accordion-header p14 flex-row center-between gap12">
          <div class="flex-column gap2">
            <span class="bold600 texto x16"><?= e(__('coloristia.role_scales_accordion')) ?></span>
            <span class="textc x14"><?= e(__('coloristia.role_scales_hint')) ?></span>
          </div>
          <span class="studio-accordion-chevron back3 textc br8 flex-row center-center">
            <?= svg("angle-d", "palette-text-chevron-svg") ?>
          </span>
        </div>
        <div class="accordion-content hidden p16 border-t-4">
          <div id="multiSeedRoleScalesBody" class="flex-column gap16"></div>
        </div>
      </div>
    </div>
  </div>

  <!-- Card de Colores de Texto y Fondo del Sistema (siempre visible en Paletas; acordeón en Multi-Semilla) -->
  <div id="paletteTextColorsCard" class="accordion palette-text-card mb22">
    <div class="accordion-item back2 border4 br14 overflow-hidden">
      <div class="accordion-header palette-text-accordion-trigger flex-row center-between gap12 p16">
        <div class="palette-text-card-title-group">
          <span class="palette-text-badge-icon back1 color7 border7">
            <?= svg("font", "wpx18 hpx18") ?>
          </span>
          <div class="palette-text-title-wrapper">
            <h3 id="paletteTextCardTitle" class="palette-text-card-title bold600 texto m0"><?= e(__('coloristia.text_surface_title')) ?></h3>
            <p id="paletteTextCardSubtitle" class="palette-text-card-subtitle textc m0">
              Tokens listos para producción: color de body, texto primario y texto secundario con verificación WCAG.
            </p>
          </div>
        </div>

        <div class="palette-text-chevron-wrapper">
          <span class="studio-accordion-chevron back3 textc br8 flex-row center-center">
            <?= svg("angle-d", "palette-text-chevron-svg") ?>
          </span>
        </div>
      </div>

      <!-- Contenido: siempre abierto en Estudio de Paletas; colapsable vía accordion.js en Multi-Semilla -->
      <div id="paletteTextAccordionCollapse" class="accordion-content hidden palette-text-accordion-collapse">
        <div class="palette-text-card-body">
          <!-- Superficie Clara (Body claro + Texto Primario + Texto Secundario) -->
          <div class="palette-text-sample-block back1 border4 br12 p14" id="darkTextSampleBlock">
            <div class="palette-text-sample-header">
              <div class="palette-text-role">
                <span class="palette-text-dot" id="darkTextDot"></span>
                <span class="palette-text-role-name texto">Modo Claro (Light Surface)</span>
                <span class="palette-text-role-badge textc" id="darkTextRoleBadge">Body + Texto Primario + Secundario</span>
              </div>
              <button type="button" class="palette-text-copy-btn back3 border4-hover texto br8 pointer" id="copyDarkTextBtn" title="Copiar texto primario">
                <span class="palette-text-color-value font-mono" id="darkTextColorValue">#000000</span>
                <span class="palette-text-copy-hint textc">Copiar</span>
              </button>
            </div>

            <div class="surface-tokens-strip flex-row wrap gap8 mb10">
              <button type="button" class="surface-token-pill back2 border4 br8 pl10 pr10 pt6 pb6 flex-row center-start gap6 pointer" id="copyLightBodyBtn" title="Copiar color de Body (modo claro)">
                <span class="surface-token-dot" id="lightBodyDot"></span>
                <span class="x12 textc"><?= e(__('coloristia.text_surface_body')) ?>:</span>
                <span class="font-mono x12 bold600 texto" id="lightBodyValue">#F8FAFC</span>
              </button>
              <button type="button" class="surface-token-pill back2 border4 br8 pl10 pr10 pt6 pb6 flex-row center-start gap6 pointer" id="copyLightSecondaryTextBtn" title="Copiar texto secundario (modo claro)">
                <span class="surface-token-dot" id="lightSecondaryTextDot"></span>
                <span class="x12 textc"><?= e(__('coloristia.text_surface_secondary')) ?>:</span>
                <span class="font-mono x12 bold600 texto" id="lightSecondaryTextValue">#475569</span>
              </button>
            </div>

            <div class="palette-text-preview-box is-light-surface" id="darkTextPreviewSurface">
              <div class="palette-text-preview-heading" id="darkTextHeading">
                Aa Tipografía Principal
              </div>
              <div class="palette-text-preview-body" id="darkTextBody">
                Texto secundario armónico sobre el color de fondo body del sistema con contraste accesible.
              </div>
              <div class="palette-text-preview-footer">
                <span class="palette-text-ratio-badge is-wcag-pass" id="darkTextWcagBadge">15.2:1 AAA</span>
                <span class="palette-text-ratio-label" id="darkTextRatioLabel">Contraste Body vs Texto Primario / Secundario</span>
              </div>
            </div>
          </div>

          <!-- Superficie Oscura (Body oscuro + Texto Primario + Texto Secundario) -->
          <div class="palette-text-sample-block back1 border4 br12 p14" id="lightTextSampleBlock">
            <div class="palette-text-sample-header">
              <div class="palette-text-role">
                <span class="palette-text-dot" id="lightTextDot"></span>
                <span class="palette-text-role-name texto">Modo Oscuro (Dark Surface)</span>
                <span class="palette-text-role-badge textc" id="lightTextRoleBadge">Body + Texto Primario + Secundario</span>
              </div>
              <button type="button" class="palette-text-copy-btn back3 border4-hover texto br8 pointer" id="copyLightTextBtn" title="Copiar texto primario (oscuro)">
                <span class="palette-text-color-value font-mono" id="lightTextColorValue">#FFFFFF</span>
                <span class="palette-text-copy-hint textc">Copiar</span>
              </button>
            </div>

            <div class="surface-tokens-strip flex-row wrap gap8 mb10">
              <button type="button" class="surface-token-pill back2 border4 br8 pl10 pr10 pt6 pb6 flex-row center-start gap6 pointer" id="copyDarkBodyBtn" title="Copiar color de Body (modo oscuro)">
                <span class="surface-token-dot" id="darkBodyDot"></span>
                <span class="x12 textc"><?= e(__('coloristia.text_surface_body')) ?>:</span>
                <span class="font-mono x12 bold600 texto" id="darkBodyValue">#0F172A</span>
              </button>
              <button type="button" class="surface-token-pill back2 border4 br8 pl10 pr10 pt6 pb6 flex-row center-start gap6 pointer" id="copyDarkSecondaryTextBtn" title="Copiar texto secundario (modo oscuro)">
                <span class="surface-token-dot" id="darkSecondaryTextDot"></span>
                <span class="x12 textc"><?= e(__('coloristia.text_surface_secondary')) ?>:</span>
                <span class="font-mono x12 bold600 texto" id="darkSecondaryTextValue">#CBD5E1</span>
              </button>
            </div>

            <div class="palette-text-preview-box is-dark-surface" id="lightTextPreviewSurface">
              <div class="palette-text-preview-heading" id="lightTextHeading">
                Aa Tipografía Principal
              </div>
              <div class="palette-text-preview-body" id="lightTextBody">
                Texto secundario armónico sobre el color de fondo body oscuro con lectura nítida.
              </div>
              <div class="palette-text-preview-footer">
                <span class="palette-text-ratio-badge is-wcag-pass" id="lightTextWcagBadge">15.2:1 AAA</span>
                <span class="palette-text-ratio-label" id="lightTextRatioLabel">Contraste Body Oscuro vs Texto Primario / Secundario</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Toolbar de Vistas: Tiras Interactivas, UI Mockup y WCAG (+ Compositor en Multi-Semilla) -->
  <div class="palette-views-toolbar no-phone-css flex-row center-between wrap gap12 mb18">
    <div id="viewModesSwitcher" class="view-modes-switcher back8 border4 br10 p4 flex-row center-start wrap gap4" role="tablist" aria-label="Modos de visualización">
      <button type="button" class="view-mode-tab textc br8 pointer hidden" data-view-mode="composer" data-studio-scope="multi" role="tab"><?= e(__('coloristia.view_composer')) ?></button>
      <button type="button" class="view-mode-tab is-active back6 textw bold600 br8 pointer" data-view-mode="strips" data-studio-scope="both" role="tab"><?= e(__('coloristia.view_strips')) ?></button>
      <?php if ($showAdvancedViews): ?>
        <button type="button" class="view-mode-tab textc br8 pointer" data-view-mode="mockup" data-studio-scope="both" role="tab">
          <?= e(__('coloristia.view_mockup')) ?> <?php if (!$isProActive): ?><span class="pro-badge-pill">PRO</span><?php endif; ?>
        </button>
        <button type="button" class="view-mode-tab textc br8 pointer" data-view-mode="matrix" data-studio-scope="both" role="tab">
          <?= e(__('coloristia.view_matrix')) ?> <?php if (!$isProActive): ?><span class="pro-badge-pill">PRO</span><?php endif; ?>
        </button>
      <?php endif; ?>
    </div>
  </div>

  <?php _part("Home.viewModes", ["isPremium" => $isPremium ?? false, "activeMode" => $activeMode ?? "standard"]); ?>
</section>
