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
<section class="harmonies-section back1 border4 br14 p24 p-sml-16 mt20 w100">
  <div class="harmonies-header w100 flex-row center-between wrap gap16 pb18 mb22 border-b-4">
    <!-- Section title -->
    <div class="harmonies-title-group flex-row center-start wrap gap12">
      <h2 class="harmonies-title x24 bold800 texto m0">
        Combinaciones <span id="baseColorLabel" class="base-color-pill back2 color7 border7 br8 font-mono bold600"></span>
      </h2>
    </div>

    <!-- Save Project Bar -->
    <div class="save-project-bar flex-row center-end wrap gap10">
      <input
        type="text"
        id="projectNameInput"
        class="input-control back3 border4 texto br8 hpx44 x18"
        placeholder="Nombre del proyecto"
        data-auto="true"
        aria-label="Nombre del proyecto"
      >
      <?php if ($isProActive): ?>
        <input
          type="text"
          id="projectFolderInput"
          class="input-control back3 border4 texto br8 hpx44 x18 wpx-max145"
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

  <!-- Compositor Multi-Semilla (automático al combinar 2+ semillas) -->
  <div id="multiSeedComposerPanel" class="multi-seed-composer-panel back2 border4 br12 p18 flex-column gap18 mb16" style="display: none;">
    <div id="multiSeedPrimaryBlock" class="flex-column gap10">
      <div class="flex-row center-between wrap gap8">
        <div>
          <h3 id="multiSeedResultTitle" class="composer-panel-title bold800 texto m0">Puente de Dos Colores</h3>
          <p id="multiSeedResultDesc" class="composer-panel-desc textc mt4 mb0"></p>
        </div>
      </div>
      <div id="multiSeedResultGrid" class="multi-seed-result-grid"></div>
    </div>
    <div id="multiSeedExtraSections" class="flex-column gap16"></div>
  </div>

  <!-- Card de Colores de Texto Armónicos (Acordeón colapsado por defecto) -->
  <div id="paletteTextColorsCard" class="palette-text-card back2 border4 br14 mb24 is-collapsed">
    <button
      type="button"
      id="paletteTextAccordionToggle"
      class="palette-text-accordion-trigger"
      aria-expanded="false"
      aria-controls="paletteTextAccordionCollapse"
      title="Mostrar / Ocultar colores de texto y fondo armónicos"
    >
      <div class="palette-text-card-title-group">
        <span class="palette-text-badge-icon back1 color7 border7">
          <?= svg("font", "wpx18 hpx18") ?>
        </span>
        <div class="palette-text-title-wrapper">
          <h3 class="palette-text-card-title bold600 texto m0">Colores de Texto y Fondo Armónicos</h3>
          <p class="palette-text-card-subtitle textc m0">
            El tono más claro y más oscuro de la paleta elegida aplicados como fondo y texto de alto contraste.
          </p>
        </div>
      </div>

      <div class="palette-text-chevron-wrapper">
        <span class="palette-text-chevron-icon back3 textc" id="paletteTextChevron">
          <?= svg("angle-d", "palette-text-chevron-svg") ?>
        </span>
      </div>
    </button>

    <!-- Contenido colapsable (inicia siempre oculto) -->
    <div id="paletteTextAccordionCollapse" class="palette-text-accordion-collapse" style="display: none;">
      <div class="palette-text-toolbar">
        <div class="palette-text-harmony-picker">
          <label for="textColorHarmonySelect" class="palette-text-picker-label x16 textc">Armonía:</label>
          <select id="textColorHarmonySelect" class="select-control back3 border4 texto br8 x18" aria-label="Elegir armonía para texto">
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

      <div class="palette-text-card-body">
        <!-- Dark Text (para fondos claros) -->
        <div class="palette-text-sample-block back1 border4 br12 p14" id="darkTextSampleBlock">
          <div class="palette-text-sample-header">
            <div class="palette-text-role">
              <span class="palette-text-dot" id="darkTextDot"></span>
              <span class="palette-text-role-name texto">Texto Oscuro</span>
              <span class="palette-text-role-badge textc">Sobre fondo claro de paleta</span>
            </div>
            <button type="button" class="palette-text-copy-btn back3 border4-hover texto br8 pointer" id="copyDarkTextBtn" title="Copiar código de color">
              <span class="palette-text-color-value font-mono" id="darkTextColorValue">#000000</span>
              <span class="palette-text-copy-hint textc">Copiar</span>
            </button>
          </div>

          <div class="palette-text-preview-box is-light-surface" id="darkTextPreviewSurface">
            <div class="palette-text-preview-heading" id="darkTextHeading">
              Aa Tipografía Principal
            </div>
            <div class="palette-text-preview-body" id="darkTextBody">
              Diseñado con el tono más oscuro de la paleta para lectura nítida sobre el fondo más claro de la misma paleta.
            </div>
            <div class="palette-text-preview-footer">
              <span class="palette-text-ratio-badge is-wcag-pass" id="darkTextWcagBadge">15.2:1 AAA</span>
              <span class="palette-text-ratio-label" id="darkTextRatioLabel">Contraste fondo claro vs texto oscuro</span>
            </div>
          </div>
        </div>

        <!-- Light Text (para fondos oscuros) -->
        <div class="palette-text-sample-block back1 border4 br12 p14" id="lightTextSampleBlock">
          <div class="palette-text-sample-header">
            <div class="palette-text-role">
              <span class="palette-text-dot" id="lightTextDot"></span>
              <span class="palette-text-role-name texto">Texto Claro</span>
              <span class="palette-text-role-badge textc">Sobre fondo oscuro de paleta</span>
            </div>
            <button type="button" class="palette-text-copy-btn back3 border4-hover texto br8 pointer" id="copyLightTextBtn" title="Copiar código de color">
              <span class="palette-text-color-value font-mono" id="lightTextColorValue">#FFFFFF</span>
              <span class="palette-text-copy-hint textc">Copiar</span>
            </button>
          </div>

          <div class="palette-text-preview-box is-dark-surface" id="lightTextPreviewSurface">
            <div class="palette-text-preview-heading" id="lightTextHeading">
              Aa Tipografía Principal
            </div>
            <div class="palette-text-preview-body" id="lightTextBody">
              Diseñado con el tono más claro de la paleta para lectura nítida sobre el fondo más oscuro de la misma paleta.
            </div>
            <div class="palette-text-preview-footer">
              <span class="palette-text-ratio-badge is-wcag-pass" id="lightTextWcagBadge">15.2:1 AAA</span>
              <span class="palette-text-ratio-label" id="lightTextRatioLabel">Contraste fondo oscuro vs texto claro</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Toolbar de Paletas: conmutador de vistas + selector de armonías justo encima del grid -->
  <div class="palette-views-toolbar flex-row center-between wrap gap12">
    <div id="viewModesSwitcher" class="view-modes-switcher back8 border4 br10 p4 flex-row center-start wrap gap4" role="tablist" aria-label="Modos de visualización">
      <button type="button" class="view-mode-tab is-active back6 textw bold600 br8 pointer" data-view-mode="columns" role="tab"><?= e(__('coloristia.view_columns')) ?></button>
      <button type="button" class="view-mode-tab textc br8 pointer" data-view-mode="strips" role="tab"><?= e(__('coloristia.view_strips')) ?></button>
      <?php if ($showAdvancedViews): ?>
        <button type="button" class="view-mode-tab textc br8 pointer" data-view-mode="wheel" role="tab">
          <?= e(__('coloristia.view_wheel')) ?> <?php if (!$isProActive): ?><span class="pro-badge-pill">PRO</span><?php endif; ?>
        </button>
        <button type="button" class="view-mode-tab textc br8 pointer" data-view-mode="mockup" role="tab">
          <?= e(__('coloristia.view_mockup')) ?> <?php if (!$isProActive): ?><span class="pro-badge-pill">PRO</span><?php endif; ?>
        </button>
        <button type="button" class="view-mode-tab textc br8 pointer" data-view-mode="matrix" role="tab">
          <?= e(__('coloristia.view_matrix')) ?> <?php if (!$isProActive): ?><span class="pro-badge-pill">PRO</span><?php endif; ?>
        </button>
      <?php endif; ?>
    </div>

    <!-- Controles de filtrado pertenecientes directamente a las paletas (solo vista Columnas) -->
    <div id="paletteFilterGroup" class="palette-filter-group no-phone flex-row center-start gap8">
      <label for="harmoniesFilterSelect" class="palette-filter-label x16 textc nowrap">Armonías:</label>
      <select id="harmoniesFilterSelect" class="select-control palette-filter-select back3 border4 texto br8" aria-label="Filtrar tipo de armonías">
        <option value="primary">5 Armonías Principales</option>
        <option value="all">Todas las 12 Armonías</option>
        <option value="extra">Armonías Extendidas y Áurea</option>
      </select>
    </div>

    <div id="mobileHarmonyBar" class="mobile-harmony-bar no-desk no-tablet w100 flex-column gap6">
      <label for="mobileHarmonySelect" class="control-label x16 textc">Armonía cromática:</label>
      <select id="mobileHarmonySelect" class="select-control back3 border4 texto br8 w100" aria-label="Elegir armonía">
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

  <?php _part("Home.viewModes", ["isPremium" => $isPremium ?? false, "activeMode" => $activeMode ?? "standard"]); ?>

  <!-- Dynamic chromatic harmony columns grid -->
  <div id="harmoniesGrid" class="harmonies-grid">
    <!-- Rendered via coloristiaApp.js -->
  </div>
</section>
