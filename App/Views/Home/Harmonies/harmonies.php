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
<section class="harmonies-section">
  <div class="harmonies-header">
    <!-- Section title -->
    <div class="harmonies-title-group flex-wrap">
      <h2 class="harmonies-title bold800">
        Combinaciones <span id="baseColorLabel" class="base-color-pill font-mono bold600">#C42127</span>
      </h2>
    </div>

    <!-- Save Project Bar -->
    <div class="save-project-bar flex-wrap">
      <input
        type="text"
        id="projectNameInput"
        class="input-control"
        placeholder="Nombre del proyecto"
        data-auto="true"
        aria-label="Nombre del proyecto"
      >
      <?php if ($isProActive): ?>
        <input
          type="text"
          id="projectFolderInput"
          class="input-control"
          placeholder="Carpeta (opcional)"
          style="max-width: 145px;"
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
      <button type="button" id="saveProjectBtn" class="btn-primary bold600">
        Guardar
      </button>
    </div>
  </div>

  <!-- Compositor Multi-Semilla (visible al combinar 2+ semillas) -->
  <div id="multiSeedComposerPanel" class="multi-seed-composer-panel flex-column gap12 mb16" style="display: none;">
    <div class="flex-row justify-between items-center flex-wrap gap8">
      <div>
        <h3 id="multiSeedResultTitle" class="composer-panel-title bold800 text-white" style="margin: 0;">Sistema UI 60–30–10</h3>
        <p id="multiSeedResultDesc" class="composer-panel-desc text-muted" style="margin: 4px 0 0 0;"></p>
      </div>
    </div>
    <div id="multiSeedResultGrid" class="multi-seed-result-grid"></div>
  </div>

  <!-- Card de Colores de Texto Armónicos (Acordeón colapsado por defecto) -->
  <div id="paletteTextColorsCard" class="palette-text-card is-collapsed">
    <button
      type="button"
      id="paletteTextAccordionToggle"
      class="palette-text-accordion-trigger"
      aria-expanded="false"
      aria-controls="paletteTextAccordionCollapse"
      title="Mostrar / Ocultar colores de texto y fondo armónicos"
    >
      <div class="palette-text-card-title-group">
        <span class="palette-text-badge-icon">
          <?= svg("font", "icon-sm textw") ?>
        </span>
        <div class="palette-text-title-wrapper">
          <h3 class="palette-text-card-title bold600">Colores de Texto y Fondo Armónicos</h3>
          <p class="palette-text-card-subtitle">
            El tono más claro y más oscuro de la paleta elegida aplicados como fondo y texto de alto contraste.
          </p>
        </div>
      </div>

      <div class="palette-text-chevron-wrapper">
        <span class="palette-text-chevron-icon" id="paletteTextChevron">
          <?= svg("angle-d", "palette-text-chevron-svg") ?>
        </span>
      </div>
    </button>

    <!-- Contenido colapsable (inicia siempre oculto) -->
    <div id="paletteTextAccordionCollapse" class="palette-text-accordion-collapse" style="display: none;">
      <div class="palette-text-toolbar">
        <div class="palette-text-harmony-picker">
          <label for="textColorHarmonySelect" class="palette-text-picker-label">Armonía:</label>
          <select id="textColorHarmonySelect" class="select-control" aria-label="Elegir armonía para texto">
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
        <div class="palette-text-sample-block is-dark-sample" id="darkTextSampleBlock">
          <div class="palette-text-sample-header">
            <div class="palette-text-role">
              <span class="palette-text-dot" id="darkTextDot"></span>
              <span class="palette-text-role-name">Texto Oscuro</span>
              <span class="palette-text-role-badge">Sobre fondo claro de paleta</span>
            </div>
            <button type="button" class="palette-text-copy-btn" id="copyDarkTextBtn" title="Copiar código de color">
              <span class="palette-text-color-value font-mono" id="darkTextColorValue">#000000</span>
              <span class="palette-text-copy-hint">Copiar</span>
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
        <div class="palette-text-sample-block is-light-sample" id="lightTextSampleBlock">
          <div class="palette-text-sample-header">
            <div class="palette-text-role">
              <span class="palette-text-dot" id="lightTextDot"></span>
              <span class="palette-text-role-name">Texto Claro</span>
              <span class="palette-text-role-badge">Sobre fondo oscuro de paleta</span>
            </div>
            <button type="button" class="palette-text-copy-btn" id="copyLightTextBtn" title="Copiar código de color">
              <span class="palette-text-color-value font-mono" id="lightTextColorValue">#FFFFFF</span>
              <span class="palette-text-copy-hint">Copiar</span>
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
  <div class="palette-views-toolbar">
    <div id="viewModesSwitcher" class="view-modes-switcher flex-row items-center gap8 flex-wrap" role="tablist" aria-label="Modos de visualización">
      <button type="button" class="view-mode-tab is-active" data-view-mode="columns" role="tab"><?= e(__('coloristia.view_columns')) ?></button>
      <button type="button" class="view-mode-tab" data-view-mode="strips" role="tab"><?= e(__('coloristia.view_strips')) ?></button>
      <?php if ($showAdvancedViews): ?>
        <button type="button" class="view-mode-tab" data-view-mode="wheel" role="tab">
          <?= e(__('coloristia.view_wheel')) ?> <?php if (!$isProActive): ?><span class="pro-badge-pill">PRO</span><?php endif; ?>
        </button>
        <button type="button" class="view-mode-tab" data-view-mode="mockup" role="tab">
          <?= e(__('coloristia.view_mockup')) ?> <?php if (!$isProActive): ?><span class="pro-badge-pill">PRO</span><?php endif; ?>
        </button>
        <button type="button" class="view-mode-tab" data-view-mode="matrix" role="tab">
          <?= e(__('coloristia.view_matrix')) ?> <?php if (!$isProActive): ?><span class="pro-badge-pill">PRO</span><?php endif; ?>
        </button>
      <?php endif; ?>
    </div>

    <!-- Controles de filtrado pertenecientes directamente a las paletas (solo vista Columnas) -->
    <div id="paletteFilterGroup" class="palette-filter-group no-phone">
      <label for="harmoniesFilterSelect" class="palette-filter-label">Armonías:</label>
      <select id="harmoniesFilterSelect" class="select-control palette-filter-select" aria-label="Filtrar tipo de armonías">
        <option value="primary">5 Armonías Principales</option>
        <option value="all">Todas las 12 Armonías</option>
        <option value="extra">Armonías Extendidas y Áurea</option>
      </select>
    </div>

    <div id="mobileHarmonyBar" class="mobile-harmony-bar no-desk no-tablet w100 flex-column gap6">
      <label for="mobileHarmonySelect" class="control-label">Armonía cromática:</label>
      <select id="mobileHarmonySelect" class="select-control w100" aria-label="Elegir armonía">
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
