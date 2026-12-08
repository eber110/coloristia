<?php
/**
 * Conmutador de primer nivel entre Estudio de Paletas (1 semilla)
 * y Estudio Multi-Semilla (2–6 semillas).
 *
 * @var bool|null $isPremium
 * @var string|null $activeMode
 */
$isProWorkspace = !empty($isPremium) && (($activeMode ?? "standard") === "premium");
$maxSeedsLabel = $isProWorkspace ? "2–6 semillas" : "2–3 semillas";
?>
<nav class="workspace-switcher-bar back1 border4 br14 p10 mt14 flex-row center-between wrap gap12" id="workspaceSwitcherBar" aria-label="Selector de estudio de color">
  <div class="workspace-switcher-tabs flex-row center-start wrap gap8" role="tablist" aria-label="Estudios de color">
    <button
      type="button"
      id="workspaceTabPalettes"
      class="workspace-tab-btn is-active br10 p10 pl16 pr16 flex-column gap2 pointer"
      data-switch-workspace="palettes"
      role="tab"
      aria-selected="true"
    >
      <span class="workspace-tab-title bold700 x18"><?= e(__('coloristia.studio_palettes')) ?></span>
      <span class="workspace-tab-sub x14"><?= e(__('coloristia.studio_palettes_desc')) ?></span>
    </button>

    <button
      type="button"
      id="workspaceTabMultiSeed"
      class="workspace-tab-btn br10 p10 pl16 pr16 flex-column gap2 pointer"
      data-switch-workspace="multi-seed"
      role="tab"
      aria-selected="false"
    >
      <span class="workspace-tab-title bold700 x18"><?= e(__('coloristia.studio_multiseed')) ?></span>
      <span class="workspace-tab-sub x14"><?= e($maxSeedsLabel) ?> · Sistema UI 60–30–10, puente OKLCH y roles</span>
    </button>
  </div>

  <div class="workspace-switcher-meta flex-row center-end gap8">
    <span id="workspaceContextBadge" class="workspace-context-badge back2 border4 br8 pl12 pr12 pt6 pb6 textc x14 font-mono">
      1 semilla · 12 armonías
    </span>
  </div>
</nav>
