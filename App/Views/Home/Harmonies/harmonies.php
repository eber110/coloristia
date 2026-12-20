<?php
/**
 * Panel principal del lienzo cromático: cabecera compacta con guardar proyecto,
 * conmutador de vistas (Tiras y texto, Vista previa UI, Matriz WCAG / Compositor)
 * y cuerpo de vistas.
 *
 * @var bool $isLoggedIn
 * @var bool|null $isPremium
 * @var bool|null $showPremiumUi
 * @var bool|null $showStudioFeatures
 * @var bool|null $hasFullStudio
 * @var string|null $activeMode
 */
$isProActive = isset($hasFullStudio) ? (bool)$hasFullStudio : (!empty($isPremium) && (($activeMode ?? "standard") === "premium"));
$showAdvancedViews = isset($showStudioFeatures) ? (bool)$showStudioFeatures : ($isProActive || !empty($showPremiumUi));
$showProBadges = !empty($showPremiumUi) && !$isProActive;
?>
<section id="harmoniesSection" class="harmonies-section back1 border4 br12 p20 p-sml-12 w100 flex-column gap16">
  <!-- Cabecera compacta: título + semilla + selector de estrategia (Multi) + Guardar proyecto -->
  <div class="harmonies-header w100 flex-row center-between wrap gap12 pb12 border-b-4">
    <div class="harmonies-title-group flex-row center-start wrap gap10">
      <h2 class="harmonies-title x18 semibold texto m0 flex-row center-start gap8">
        <span id="harmoniesSectionTitleText"><?= e(__('coloristia.studio_palettes_full')) ?></span>
        <span id="baseColorLabel" class="base-color-pill back2 border4 br6 font-mono tabular-nums x13 medium textc">#C42127</span>
      </h2>

      <!-- Selector de armonía rápido exclusivo en Móvil (Paletas) para cambiar sin abrir drawer -->
      <div id="mobileQuickHarmonyWrap" class="mobile-quick-harmony no-desk-css no-tablet-css w100 flex-row center-between gap8">
        <button
          type="button"
          id="mobileQuickSeedBtn"
          class="mobile-seed-chip back2 border4 br8 pl8 pr12 flex-row center-center gap8 pointer touch-target focus-ring6"
          aria-label="<?= e(__('coloristia.picker_open_tooltip')) ?>"
        >
          <span id="mobileQuickSeedDot" class="mobile-seed-chip-dot" aria-hidden="true"></span>
          <span id="mobileQuickSeedHex" class="font-mono tabular-nums x13 medium texto">#C42127</span>
        </button>
        <select id="mobileHarmonySelect" class="select-control back3 border4 texto br8 x14 flex-1 focus-ring6" aria-label="<?= e(__('coloristia.active_harmony_label')) ?>">
          <option value="monochromatic"><?= e(__('coloristia.harmony_monochromatic')) ?></option>
          <option value="complementary"><?= e(__('coloristia.harmony_complementary')) ?></option>
          <option value="analogousStandard"><?= e(__('coloristia.harmony_analogousStandard')) ?></option>
          <option value="triad"><?= e(__('coloristia.harmony_triad')) ?></option>
          <option value="splitComplementary"><?= e(__('coloristia.harmony_splitComplementary')) ?></option>
          <option value="analogousExtended"><?= e(__('coloristia.harmony_analogousExtended')) ?></option>
          <option value="analogousAccented"><?= e(__('coloristia.harmony_analogousAccented')) ?></option>
          <option value="tetradRectangular"><?= e(__('coloristia.harmony_tetradRectangular')) ?></option>
          <option value="tetradSquare"><?= e(__('coloristia.harmony_tetradSquare')) ?></option>
          <option value="pentagon"><?= e(__('coloristia.harmony_pentagon')) ?></option>
          <option value="hexagon"><?= e(__('coloristia.harmony_hexagon')) ?></option>
          <option value="goldenRatio"><?= e(__('coloristia.harmony_goldenRatio')) ?></option>
        </select>
      </div>

      <!-- Selector de estrategia visible en Estudio Multi-Semilla -->
      <div id="multiSeedActiveStrategyWrap" class="flex-row center-start gap8 hidden">
        <label for="activeMultiStrategySelect" class="control-label x13 textc nowrap"><?= e(__('coloristia.active_strategy_label')) ?></label>
        <select id="activeMultiStrategySelect" class="select-control back3 border4 texto br8 x14 focus-ring6" aria-label="<?= e(__('coloristia.active_strategy_label')) ?>">
          <option value="roles"><?= e(__('coloristia.combine_roles')) ?></option>
          <option value="bridge"><?= e(__('coloristia.combine_bridge')) ?></option>
          <?php if ($isProActive): ?>
            <option value="cross"><?= e(__('coloristia.combine_cross_free')) ?></option>
          <?php elseif ($showProBadges): ?>
            <option value="cross"><?= e(__('coloristia.combine_cross')) ?></option>
          <?php endif; ?>
        </select>
      </div>
    </div>

    <!-- Guardar proyecto (visible en todos los viewports) -->
    <div class="save-project-bar flex-row center-end wrap gap8">
      <input
        type="text"
        id="projectNameInput"
        class="input-control back3 border4 texto br8 x14 focus-ring6"
        placeholder="<?= e(__('coloristia.project_name_placeholder')) ?>"
        data-auto="true"
        aria-label="<?= e(__('coloristia.project_name_placeholder')) ?>"
      >
      <?php if ($isProActive): ?>
        <input
          type="text"
          id="projectFolderInput"
          class="input-control back3 border4 texto br8 x14 wpx-max140 no-phone-css focus-ring6"
          placeholder="<?= e(__('coloristia.project_folder_placeholder')) ?>"
          aria-label="<?= e(__('coloristia.project_folder_placeholder')) ?>"
        >
        <input
          type="text"
          id="projectTagsInput"
          class="input-control tags-input no-phone-css"
          placeholder="<?= e(__('coloristia.project_tags_placeholder')) ?>"
          data-max-tags="6"
          aria-label="<?= e(__('coloristia.project_tags_placeholder')) ?>"
        >
      <?php endif; ?>
      <button type="button" id="saveProjectBtn" class="btn-primary back6 textw medium br8 border-none pointer focus-ring6">
        <?= e(__('coloristia.project_save_btn')) ?>
      </button>
    </div>
  </div>

  <!-- Toolbar de vistas (siempre visible en Desktop, Tablet y Móvil) -->
  <div class="palette-views-toolbar flex-row center-between wrap gap10">
    <div
      id="viewModesSwitcher"
      class="view-modes-switcher back2 border4 br8 p4 flex-row center-start gap4"
      role="tablist"
      aria-label="<?= e(__('coloristia.view_strips')) ?>"
    >
      <button type="button" id="tabViewComposer" class="view-mode-tab textc br6 x13 medium pointer focus-ring6 hidden" data-view-mode="composer" data-studio-scope="multi" role="tab" aria-selected="false" aria-controls="multiSeedComposerPanel" tabindex="-1" hidden>
        <?= e(__('coloristia.view_composer')) ?>
      </button>
      <button type="button" id="tabViewStrips" class="view-mode-tab is-active back6 textw medium br6 x13 pointer focus-ring6" data-view-mode="strips" data-studio-scope="both" role="tab" aria-selected="true" aria-controls="viewPanelStrips" tabindex="0">
        <?= e(__('coloristia.view_strips')) ?>
      </button>
      <?php if ($showAdvancedViews): ?>
        <button type="button" id="tabViewMockup" class="view-mode-tab textc br6 x13 medium pointer focus-ring6" data-view-mode="mockup" data-studio-scope="both" role="tab" aria-selected="false" aria-controls="viewPanelMockup" tabindex="-1">
          <?= e(__('coloristia.view_mockup')) ?><?php if ($showProBadges): ?> <span class="pro-badge-pill">Pro</span><?php endif; ?>
        </button>
        <button type="button" id="tabViewMatrix" class="view-mode-tab textc br6 x13 medium pointer focus-ring6" data-view-mode="matrix" data-studio-scope="both" role="tab" aria-selected="false" aria-controls="viewPanelMatrix" tabindex="-1">
          <?= e(__('coloristia.view_matrix')) ?><?php if ($showProBadges): ?> <span class="pro-badge-pill">Pro</span><?php endif; ?>
        </button>
      <?php endif; ?>
    </div>
    <span id="workspaceContextBadge" class="x12 textc font-mono tabular-nums no-phone-css"></span>
  </div>

  <!-- Compositor Multi-Semilla -->
  <div id="multiSeedComposerPanel" class="multi-seed-composer-panel back2 border4 br12 p16 flex-column gap16" role="tabpanel" aria-labelledby="tabViewComposer" style="display: none;">
    <div id="multiSeedPrimaryBlock" class="flex-column gap10">
      <div>
        <h3 id="multiSeedResultTitle" class="composer-panel-title x16 semibold texto m0"><?= e(__('coloristia.combine_roles')) ?></h3>
        <p id="multiSeedResultDesc" class="composer-panel-desc x13 textc mt4 mb0"></p>
      </div>
      <div id="multiSeedResultGrid" class="multi-seed-result-grid"></div>
    </div>
    <div id="multiSeedExtraSections" class="flex-column gap16"></div>

    <!-- Acordeón nativo del framework para escalas 50-950 por rol -->
    <div id="multiSeedRoleScalesAccordion" class="accordion studio-native-accordion">
      <div class="accordion-item back1 border4 br8 overflow-hidden">
        <div class="accordion-header p12 flex-row center-between gap12 pointer">
          <div class="flex-column gap2">
            <span class="medium texto x14"><?= e(__('coloristia.role_scales_accordion')) ?></span>
            <span class="textc x12"><?= e(__('coloristia.role_scales_hint')) ?></span>
          </div>
          <span class="studio-accordion-chevron back2 textc br6 flex-row center-center">
            <?= svg("angle-d", "palette-text-chevron-svg") ?>
          </span>
        </div>
        <div class="accordion-content hidden p12 border-t-4">
          <div id="multiSeedRoleScalesBody" class="flex-column gap16"></div>
        </div>
      </div>
    </div>
  </div>

  <?php _part("Home.viewModes", [
    "isPremium" => $isPremium ?? false,
    "activeMode" => $activeMode ?? "standard",
    "showAdvancedViews" => $showAdvancedViews
  ]); ?>
</section>
