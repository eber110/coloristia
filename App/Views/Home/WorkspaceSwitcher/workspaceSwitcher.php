<?php
/**
 * Conmutador de primer nivel entre Estudio de Paletas (1 semilla)
 * y Estudio Multi-Semilla (2–6 semillas).
 *
 * @var bool|null $isPremium
 * @var string|null $activeMode
 */
$isProWorkspace = isset($hasFullStudio) ? (bool)$hasFullStudio : (!empty($isPremium) && (($activeMode ?? "standard") === "premium"));
$maxSeedsLabel = $isProWorkspace ? "2–6 semillas" : "2–3 semillas";
?>
<nav class="workspace-switcher-bar back1 border4 br14 p10 flex-row center-between wrap gap10" id="workspaceSwitcherBar" aria-label="Selector de estudio de color">
  <div class="workspace-switcher-tabs flex-row center-start gap8" role="tablist" aria-label="Estudios de color">
    <button
      type="button"
      id="workspaceTabPalettes"
      class="workspace-tab-btn workspace-switch-cta back6-hover br10 p10 pl14 pr14 flex-row center-between gap10 pointer hidden"
      data-switch-workspace="palettes"
      role="tab"
      aria-selected="true"
    >
      <span class="flex-column gap2 w-min-0">
        <span class="workspace-tab-title bold700 x16"><?= e(__('coloristia.switch_to_palettes')) ?></span>
        <span class="workspace-tab-sub x12"><?= e(__('coloristia.studio_palettes_desc')) ?></span>
      </span>
      <span class="workspace-switch-arrow bold700 x16" aria-hidden="true">→</span>
    </button>

    <button
      type="button"
      id="workspaceTabMultiSeed"
      class="workspace-tab-btn workspace-switch-cta back6-hover br10 p10 pl14 pr14 flex-row center-between gap10 pointer"
      data-switch-workspace="multi-seed"
      role="tab"
      aria-selected="false"
    >
      <span class="flex-column gap2 w-min-0">
        <span class="workspace-tab-title bold700 x16"><?= e(__('coloristia.switch_to_multiseed')) ?></span>
        <span class="workspace-tab-sub x12"><?= e($maxSeedsLabel) ?> · UI 60–30–10, puente OKLCH y roles</span>
      </span>
      <span class="workspace-switch-arrow bold700 x16" aria-hidden="true">→</span>
    </button>
  </div>

  <div class="workspace-switcher-meta flex-row center-end gap8">
    <span id="workspaceContextBadge" class="workspace-context-badge back2 border4 br8 pl10 pr10 pt6 pb6 textc x12 font-mono">
      1 semilla · 12 armonías
    </span>
  </div>
</nav>
