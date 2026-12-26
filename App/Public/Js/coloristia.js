/**
 * @file coloristia.js
 * @module initColoristia
 * @description Orquestador ligero de Coloristia que coordina el renderizado de semillas,
 * armonías, sistema extendido (neutrales, semánticos, gradientes), picker 2D + OKLCH,
 * persistencia de proyectos, historial Undo/Redo y eventos de usuario.
 *
 * Depende en el bundle compilado (`js.min.js`) de:
 * - colorMath.js
 * - colorState.js
 * - colorExporters.js
 */

/**
 * Aplica sombra luminosa y borde dinámico a los círculos semilla según su luminancia.
 *
 * @param {HTMLElement} el Elemento círculo.
 * @param {string} hex Código HEX.
 * @param {boolean} isActive Si es el slot activo.
 */
function applySwatchShadow(el, hex, isActive) {
  const rgb = hexToRgb(hex);
  if (!rgb) return;
  const hsl = rgbToHsl(rgb.r, rgb.g, rgb.b);
  if (hsl.l >= 98) {
    el.style.boxShadow = isActive
      ? "0 10px 40px -10px rgba(255,255,255,0.7), 0 0 35px rgba(255,255,255,0.5)"
      : "0 6px 20px -6px rgba(255,255,255,0.4)";
    el.style.borderColor = "#ffffff";
  } else if (hsl.l <= 2) {
    el.style.boxShadow = isActive
      ? "0 10px 40px -10px rgba(0,0,0,0.9), 0 0 25px rgba(255,255,255,0.15)"
      : "0 6px 20px -6px rgba(0,0,0,0.7)";
    el.style.borderColor = "rgba(255, 255, 255, 0.4)";
  } else {
    el.style.boxShadow = isActive
      ? `0 10px 40px -10px ${hex}88, 0 0 25px ${hex}44`
      : `0 8px 25px -8px ${hex}77, 0 0 15px ${hex}33`;
    el.style.borderColor = isActive ? "rgba(255, 255, 255, 0.95)" : "rgba(255, 255, 255, 0.75)";
  }
}

/**
 * Sincroniza roles y atributos ARIA de los paneles responsivos (#studioSidebar y #seedControlsDock):
 * - En modo inline/estático (escritorio/tablet o Multi-Semilla): conserva su semántica nativa
 *   (<aside>/<section>), visibles sin role="dialog", sin aria-modal y sin aria-hidden="true".
 * - En modo drawer overlay (móvil/tablet): aplica role="dialog", aria-modal="true" y aria-hidden según estado.
 */
export function syncResponsiveDrawerA11y() {
  if (typeof window === "undefined" || typeof document === "undefined") return;

  const vw = window.innerWidth || document.documentElement?.clientWidth || 1280;
  const isMulti = state.activeWorkspace === "multi-seed";
  const sidebarEl = document.getElementById("studioSidebar");
  const dockEl = document.getElementById("seedControlsDock");

  const applyPanelState = (el, isInline) => {
    if (!el) return;
    const prevMode = el.dataset.drawerLayoutMode || "";
    const nextMode = isInline ? "inline" : "overlay";
    if (prevMode !== nextMode) {
      el.dataset.drawerLayoutMode = nextMode;
    }

    if (isInline) {
      if (el.hasAttribute("role")) el.removeAttribute("role");
      if (el.hasAttribute("aria-modal")) el.removeAttribute("aria-modal");
      if (el.hasAttribute("aria-hidden")) el.removeAttribute("aria-hidden");
      if (el.hasAttribute("tabindex")) el.removeAttribute("tabindex");
      if ("inert" in el && el.inert) el.inert = false;
      if (el.classList.contains("hidden")) el.classList.remove("hidden");
      if (el.classList.contains("is-open")) el.classList.remove("is-open");
    } else {
      // Al pasar de inline (escritorio) a overlay (tablet/móvil), asegurar estado cerrado oculto
      if (prevMode === "inline") {
        if (el.classList.contains("is-open")) el.classList.remove("is-open");
        if (!el.classList.contains("hidden")) el.classList.add("hidden");
      }
      const isOpeningOrOpen = el.classList.contains("is-open")
        || (!el.classList.contains("hidden") && el.getAttribute("aria-hidden") === "false");
      if (el.getAttribute("role") !== "dialog") el.setAttribute("role", "dialog");
      if (el.getAttribute("aria-modal") !== "true") el.setAttribute("aria-modal", "true");
      if (!el.hasAttribute("tabindex")) {
        el.tabIndex = -1;
      }
      const nextAriaHidden = isOpeningOrOpen ? "false" : "true";
      if (el.getAttribute("aria-hidden") !== nextAriaHidden) {
        el.setAttribute("aria-hidden", nextAriaHidden);
      }
      if ("inert" in el && el.inert !== !isOpeningOrOpen) {
        el.inert = !isOpeningOrOpen;
      }
    }
  };

  applyPanelState(sidebarEl, vw >= 993 || isMulti);
  applyPanelState(dockEl, vw >= 577);
}

/**
 * Sincroniza todos los elementos de interfaz del conmutador de estudios (Estudio de Paletas vs Estudio Multi-Semilla).
 */
export function syncWorkspaceUiShell() {
  const isMulti = state.activeWorkspace === "multi-seed";
  const wrapper = document.getElementById("coloristiaWrapper");
  const studioSidebarEl = document.getElementById("studioSidebar");
  const prevWorkspace = wrapper ? wrapper.dataset.workspace : null;
  const isWorkspaceChanging = Boolean(prevWorkspace && prevWorkspace !== state.activeWorkspace);
  const isDesktopViewport = typeof window === "undefined" ? true : window.innerWidth >= 993;

  // Cierra cualquier drawer abierto (drawer.js) al cambiar de estudio
  if (isWorkspaceChanging) {
    if (window.__fmeDrawerController && typeof window.__fmeDrawerController.close === "function") {
      window.__fmeDrawerController.close();
    }
    if (studioSidebarEl && !isDesktopViewport && !isMulti) {
      studioSidebarEl.classList.add("hidden");
      studioSidebarEl.classList.remove("is-open");
    }
  }

  if (wrapper) {
    wrapper.dataset.workspace = state.activeWorkspace;
  }

  // Sincroniza los botones segmentados del conmutador (Desktop + Móvil) manteniéndolos siempre visibles
  document.querySelectorAll("[data-switch-workspace]").forEach((btn) => {
    const isTargetActive = btn.dataset.switchWorkspace === state.activeWorkspace;
    btn.classList.toggle("is-active", isTargetActive);
    btn.classList.toggle("back1", isTargetActive);
    btn.classList.toggle("texto", isTargetActive);
    btn.classList.toggle("textc", !isTargetActive);
    btn.classList.remove("hidden");
    btn.setAttribute("aria-pressed", isTargetActive ? "true" : "false");
  });

  const tabletMenuToggle = document.getElementById("tabletStudioMenuToggle");
  if (tabletMenuToggle) {
    tabletMenuToggle.classList.toggle("hidden", isMulti);
  }

  const mobileQuickHarmonyWrap = document.getElementById("mobileQuickHarmonyWrap");
  if (mobileQuickHarmonyWrap) {
    mobileQuickHarmonyWrap.classList.toggle("hidden", isMulti);
  }

  const contextBadge = document.getElementById("workspaceContextBadge");
  if (contextBadge) {
    if (isMulti) {
      const strategyLabels = {
        roles: "UI 60–30–10",
        bridge: "Puente OKLCH",
        cross: "Armonización cruzada"
      };
      contextBadge.textContent = `${state.multi.seeds.length} semillas / ${strategyLabels[state.multi.activeStrategy] || "UI 60–30–10"}`;
    } else {
      const ruleName = HARMONY_RULES[state.single.activeHarmony]?.name || "Monocromática";
      contextBadge.textContent = `${getEffectiveVariations()} tonos / ${ruleName}`;
    }
  }

  const sectionTitle = document.getElementById("harmoniesSectionTitleText");
  if (sectionTitle) {
    sectionTitle.textContent = isMulti ? "Estudio Multi-Semilla" : "Estudio de Paletas";
  }

  const palettesWrap = document.getElementById("palettesActiveHarmonyWrap");
  const multiWrap = document.getElementById("multiSeedActiveStrategyWrap");
  if (palettesWrap) palettesWrap.classList.toggle("hidden", isMulti);
  if (multiWrap) multiWrap.classList.toggle("hidden", !isMulti);

  const activeHarmonySelect = document.getElementById("activeHarmonySelect");
  if (activeHarmonySelect && document.activeElement !== activeHarmonySelect) {
    activeHarmonySelect.value = state.single.activeHarmony;
  }

  const activeStrategySelect = document.getElementById("activeMultiStrategySelect");
  if (activeStrategySelect) {
    const crossOpt = activeStrategySelect.querySelector('option[value="cross"]');
    if (crossOpt) {
      crossOpt.textContent = can("seeds.multi.pro")
        ? "Armonización Cruzada"
        : "Armonización Cruzada (Pro)";
    }
    if (document.activeElement !== activeStrategySelect) {
      activeStrategySelect.value = state.multi.activeStrategy;
    }
  }

  const bridgeLabel = document.getElementById("workspaceBridgeBtnLabel");
  if (bridgeLabel) {
    bridgeLabel.textContent = isMulti
      ? "Explorar armonías de esta semilla"
      : "Llevar armonía a Multi-Semilla";
  }

  const textHarmonyToolbar = document.getElementById("paletteTextHarmonyToolbar");
  if (textHarmonyToolbar) {
    textHarmonyToolbar.classList.toggle("hidden", isMulti);
  }

  // Visibilidad de pestañas y herramientas de laboratorio según estudio
  document.querySelectorAll("#viewModesSwitcher [data-studio-scope], .controls-top-actions [data-studio-scope]").forEach((el) => {
    const scope = el.dataset.studioScope;
    const show = scope === "both" || (isMulti ? scope === "multi" : scope === "palettes");
    el.classList.toggle("hidden", !show);
    if (el.getAttribute("role") === "tab") {
      el.hidden = !show;
    }
  });

  // Panel lateral de paleta activa (siempre visible en Estudio de Paletas, oculto en Multi-Semilla)
  const sidebarDock = document.getElementById("sidebarPaletteDock");
  if (sidebarDock) sidebarDock.classList.toggle("hidden", isMulti);

  const harmoniesGrid = document.getElementById("harmoniesGrid");
  if (harmoniesGrid) harmoniesGrid.classList.toggle("is-view-hidden", isMulti);

  const countBadge = document.getElementById("sidebarPaletteCountBadge");
  if (countBadge) {
    countBadge.textContent = `${getEffectiveVariations()} tonos`;
  }

  // Limpieza y recalibración del sidebar sticky (sidebar.js) y drawer (drawer.js) al alternar estudio
  const studioSidebar = document.getElementById("studioSidebar");
  if (studioSidebar) {
    if (isMulti) {
      if (window.__fmeDrawerController && typeof window.__fmeDrawerController.close === "function") {
        window.__fmeDrawerController.close();
      }
      studioSidebar.style.removeProperty("position");
      studioSidebar.style.removeProperty("top");
      studioSidebar.style.removeProperty("height");
    } else if (prevWorkspace !== "palettes" && typeof window !== "undefined") {
      window.requestAnimationFrame(() => {
        if (window.__fmeSidebarController && typeof window.__fmeSidebarController.refresh === "function") {
          window.__fmeSidebarController.refresh();
        }
      });
    }
  }

  // Rueda SVG (siempre visible en Estudio de Paletas, oculta en Multi-Semilla)
  const wheelCard = document.getElementById("palettesWheelCard");
  if (wheelCard) wheelCard.classList.toggle("hidden", isMulti);

  // Colores de Texto y Fondo: SIEMPRE visible en ambos estudios (Paletas y Multi-Semilla)
  const textCard = document.getElementById("paletteTextColorsCard");
  const textCollapse = document.getElementById("paletteTextAccordionCollapse");
  if (textCard && textCollapse) {
    textCollapse.classList.remove("hidden");
    textCard.dataset.lastWorkspace = state.activeWorkspace;
  }

  syncResponsiveDrawerA11y();
}

/**
 * Conmuta el estudio activo a pantalla completa ('palettes' | 'multi-seed').
 *
 * @param {"palettes"|"multi-seed"} workspace Estudio destino.
 * @param {Object} [options={}] Opciones (`skipHistory`).
 */
export function setActiveWorkspace(workspace, options = {}) {
  const next = workspace === "multi-seed" ? "multi-seed" : "palettes";
  closeColorPicker();
  closeGradientEditor();
  state.activeWorkspace = next;
  syncWorkspaceMirrors();
  syncWorkspaceUiShell();
  syncPickerFromColor(state.currentColor);
  renderHarmonies({ skipHistory: !!options.skipHistory });
}

/**
 * Cambia la armonía activa en el Estudio de Paletas y sincroniza todos los selectores y vistas.
 *
 * @param {string} harmonyKey Clave de HARMONY_RULES.
 * @param {Object} [options={}] Opciones (`skipHistory`).
 */
export function setActiveHarmonyKey(harmonyKey, options = {}) {
  if (!HARMONY_RULES[harmonyKey]) return;
  state.single.activeHarmony = harmonyKey;
  state.activeHarmony = harmonyKey;
  state.mobileSelectedHarmony = harmonyKey;

  ["activeHarmonySelect", "textColorHarmonySelect", "mobileHarmonySelect"].forEach((id) => {
    const el = document.getElementById(id);
    if (el && el.value !== harmonyKey) el.value = harmonyKey;
  });

  syncWorkspaceUiShell();
  renderHarmonies({ skipHistory: !!options.skipHistory });
  updateMobileHarmonyVisibility();
}

/**
 * Puente Paletas -> Multi-Semilla: extrae 2–3 colores reales de la armonía activa
 * y abre el Estudio Multi-Semilla listo para trabajar.
 */
export function transferHarmonyToMultiSeed() {
  const maxTransfer = Math.min(3, getMaxSeedsLimit());
  const anchors = extractHarmonyAnchorHexes(
    state.single.hex,
    state.single.activeHarmony,
    state.colorEngine,
    maxTransfer
  );

  state.multi.seeds = anchors.map((hex, idx) => {
    const meta = getSeedRoleMeta(idx);
    return {
      id: `seed-${meta.role}`,
      hex,
      name: meta.name,
      role: meta.role,
      locked: false
    };
  });
  state.multi.activeSeedIndex = 0;
  state.multi.activeStrategy = anchors.length >= 3 ? "roles" : "bridge";
  state.multi.viewMode = "composer";

  setActiveWorkspace("multi-seed");
}

/**
 * Puente Multi-Semilla -> Paletas: toma la semilla focalizada en Multi-Semilla
 * y la abre en el Estudio de Paletas para explorar sus 12 armonías y rueda SVG.
 */
export function exploreSeedInPalettes() {
  ensureMultiSeedsMinimum(state.single.hex);
  const focused = state.multi.seeds[state.multi.activeSeedIndex] || state.multi.seeds[0];
  if (focused && normalizeHex6(focused.hex)) {
    state.single.hex = normalizeHex6(focused.hex);
  }
  state.single.viewMode = "strips";
  setActiveWorkspace("palettes");
}

/**
 * Renderiza el panel central de semillas (aislado por estudio).
 *
 * @param {Object} [options={}] Opciones de renderizado.
 */
export function renderHeroSeed(options = {}) {
  const seedsTrack = document.getElementById("heroSeedsTrack");
  const baseColorLabel = document.getElementById("baseColorLabel");
  const quickColorTrigger = document.getElementById("quickColorTrigger");
  const quickColorCircle = document.getElementById("quickColorCircle");
  const clearPinnedBtn = document.getElementById("clearPinnedBtn");

  const activeHex = state.currentColor || state.single.hex || state.defaultColor;
  const rgb = hexToRgb(activeHex) || { r: 196, g: 33, b: 39 };
  const hsl = rgbToHsl(rgb.r, rgb.g, rgb.b);
  const isPureBlackOrWhite = hsl.l <= 2 || hsl.l >= 98;

  if (baseColorLabel) {
    if (state.activeWorkspace === "multi-seed") {
      baseColorLabel.textContent = `${state.multi.seeds.length} semillas (${state.multi.seeds[0]?.hex || activeHex})`;
    } else {
      baseColorLabel.textContent = isPureBlackOrWhite ? `${activeHex} (Neutro)` : activeHex;
    }
  }
  if (quickColorTrigger) {
    quickColorTrigger.style.backgroundColor = activeHex;
  }
  if (quickColorCircle) {
    quickColorCircle.style.backgroundColor = activeHex;
  }

  const singleSeedHex = state.single.hex || activeHex;
  const tabletSeedSwatch = document.getElementById("tabletSeedTabSwatch");
  if (tabletSeedSwatch) {
    tabletSeedSwatch.style.backgroundColor = singleSeedHex;
  }
  const mobileQuickDot = document.getElementById("mobileQuickSeedDot");
  const mobileQuickHex = document.getElementById("mobileQuickSeedHex");
  if (mobileQuickDot) {
    mobileQuickDot.style.backgroundColor = singleSeedHex;
  }
  if (mobileQuickHex) {
    mobileQuickHex.textContent = singleSeedHex;
  }

  if (clearPinnedBtn) {
    clearPinnedBtn.classList.add("hidden");
  }

  if (!seedsTrack || options.skipTrackRebuild) return;

  if (typeof renderHeroTrackForWorkspace === "function") {
    renderHeroTrackForWorkspace(seedsTrack);
    if (pickerState.isOpen) {
      repositionOpenColorPicker();
    }
    return;
  }
}

/**
 * Crea una tarjeta individual de color dentro de una columna de armonía.
 *
 * @param {Object} colorObj Objeto de color generado.
 * @param {boolean} isColumnDisabled Si la columna está deshabilitada para tonos neutros.
 * @param {number} index Posición en la columna.
 * @param {string|null} [animMode=null] 'initial' | 'add' | null.
 * @param {string} [harmonyKey=''] Clave de armonía para bloqueo individual.
 * @returns {HTMLButtonElement}
 */
function createColorCard(colorObj, isColumnDisabled, index, animMode = null, harmonyKey = "") {
  const prefersReducedMotion =
    typeof window !== "undefined" &&
    typeof window.matchMedia === "function" &&
    window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  const card = document.createElement("button");
  card.type = "button";
  card.className = "color-card focus-ring6";
  if (!prefersReducedMotion) {
    if (animMode === "initial") {
      card.classList.add("card-initial-appear");
    } else if (animMode === "add") {
      card.classList.add("card-animate-in");
    }
  }

  const lockKey = harmonyKey ? `${harmonyKey}:${index}` : "";
  const effectiveColor = (lockKey && state.lockedSwatches[lockKey]) ? state.lockedSwatches[lockKey] : colorObj;
  const isLocked = !!(lockKey && state.lockedSwatches[lockKey]);

  card.style.backgroundColor = effectiveColor.hex;
  card.style.color = effectiveColor.textColor;
  card.style.setProperty("--card-index", index);
  if (isLocked) {
    card.classList.add("is-locked");
  }

  if (isColumnDisabled) {
    card.setAttribute("disabled", "true");
    card.setAttribute("aria-disabled", "true");
    card.title = "Esta paleta está desactivada para tonos neutros.";
  }

  const formatted = formatColorValue(effectiveColor, state.colorSystem);
  const wcag = getWcagContrast(effectiveColor.r, effectiveColor.g, effectiveColor.b, effectiveColor.textColor);
  card.dataset.formattedColor = formatted;
  card.dataset.hex = effectiveColor.hex;
  card.innerHTML = `
    <span class="color-value font-mono tabular-nums">${formatted}</span>
    <span class="copy-hint medium">${isColumnDisabled ? "Inactiva" : "Copiar"}</span>
    <span class="card-wcag-badge font-mono tabular-nums" title="Ratio WCAG: ${wcag.ratio}:1 (${wcag.level})">${wcag.level}</span>
  `;
  card._valEl = card.querySelector(".color-value");
  card._hintEl = card.querySelector(".copy-hint");
  card._wcagEl = card.querySelector(".card-wcag-badge");

  bindCopyFeedback(card, () => card.dataset.formattedColor || formatted, {
    disabledLabel: "Inactiva"
  });

  return card;
}

/**
 * Renderiza la sección extendida (Neutrales Tintados 50-950, Semánticos y Gradientes Armónicos).
 *
 * @param {Object|null} [harmonyData=null] Datos precalculados de armonías.
 * @param {Object|null} [precomputedSystem=null] ActiveColorSystem ya calculado.
 * @param {Object} [options={}] Opciones de render (`isLiveDrag`).
 */
export function renderExtendedPalettes(harmonyData = null, precomputedSystem = null, options = {}) {
  const neutralsGrid = document.getElementById("tintedNeutralsGrid");
  const semanticsGrid = document.getElementById("semanticColorsGrid");
  const gradientsGrid = document.getElementById("harmonicGradientsGrid");
  const neutralsHint = document.getElementById("extendedNeutralsHint");
  const gradientsTitle = document.getElementById("extendedGradientsTitle");
  if (!neutralsGrid && !semanticsGrid && !gradientsGrid) return;

  const system = precomputedSystem || (typeof getActiveColorSystem === "function"
    ? getActiveColorSystem(harmonyData)
    : null);
  const isMulti = state.activeWorkspace === "multi-seed";
  const anchorHex = system ? system.neutralsAnchorHex : (isMulti ? (state.multi.seeds[0]?.hex || state.single.hex) : state.single.hex);

  if (neutralsHint) {
    neutralsHint.textContent = isMulti
      ? `Anclado a Semilla 1 (Primario) · ${anchorHex}`
      : `Grises sutilmente armonizados con el matiz semilla ${anchorHex}`;
  }

  if (neutralsGrid) {
    const neutrals = system ? system.neutrals : generateTintedNeutrals(anchorHex);
    const existingChips = neutralsGrid.children;
    if (existingChips.length === neutrals.length && neutrals.length > 0) {
      neutrals.forEach((n, idx) => {
        const chip = existingChips[idx];
        const formatted = formatColorValue(n, state.colorSystem);
        chip.style.backgroundColor = n.hex;
        chip.style.color = n.textColor;
        chip.title = `Neutral ${n.token}: ${formatted}`;
        chip.dataset.copyValue = formatted;
        if (chip._tokenEl) chip._tokenEl.textContent = n.token;
        if (chip._valEl) chip._valEl.textContent = formatted;
      });
    } else {
      neutralsGrid.innerHTML = "";
      const frag = document.createDocumentFragment();
      neutrals.forEach((n) => {
        const formatted = formatColorValue(n, state.colorSystem);
        const chip = document.createElement("button");
        chip.type = "button";
        chip.className = "neutral-swatch-chip";
        chip.style.backgroundColor = n.hex;
        chip.style.color = n.textColor;
        chip.title = `Neutral ${n.token}: ${formatted}`;
        chip.dataset.copyValue = formatted;
        chip.innerHTML = `
          <span class="neutral-token font-mono">${n.token}</span>
          <span class="neutral-val-wrap">
            <span class="neutral-val font-mono">${formatted}</span>
            <span class="copy-hint bold600">Copiar</span>
          </span>
        `;
        chip._tokenEl = chip.querySelector(".neutral-token");
        chip._valEl = chip.querySelector(".neutral-val");
        bindCopyFeedback(chip, () => chip.dataset.copyValue || formatted);
        frag.appendChild(chip);
      });
      neutralsGrid.appendChild(frag);
    }
  }

  if (semanticsGrid) {
    const semantics = system ? system.semantics : generateSemanticColors(anchorHex);
    const existingCards = semanticsGrid.children;
    if (existingCards.length === semantics.length && semantics.length > 0) {
      semantics.forEach((s, idx) => {
        const card = existingCards[idx];
        const formatted = formatColorValue(s, state.colorSystem);
        const wcag = getWcagContrast(s.r, s.g, s.b, s.textColor);
        card.style.backgroundColor = s.hex;
        card.style.color = s.textColor;
        card.dataset.copyValue = formatted;
        if (card._labelEl) card._labelEl.textContent = s.semanticLabel;
        if (card._valEl) card._valEl.textContent = formatted;
        if (card._wcagEl) card._wcagEl.textContent = `${wcag.ratio}:1 ${wcag.level}`;
      });
    } else {
      semanticsGrid.innerHTML = "";
      const frag = document.createDocumentFragment();
      semantics.forEach((s) => {
        const formatted = formatColorValue(s, state.colorSystem);
        const wcag = getWcagContrast(s.r, s.g, s.b, s.textColor);
        const card = document.createElement("button");
        card.type = "button";
        card.className = "semantic-swatch-card";
        card.style.backgroundColor = s.hex;
        card.style.color = s.textColor;
        card.dataset.copyValue = formatted;
        card.innerHTML = `
          <span class="semantic-card-top">
            <span class="semantic-label bold600">${escapeHtml(s.semanticLabel)}</span>
            <span class="copy-hint bold600">Copiar</span>
          </span>
          <span class="semantic-val font-mono">${formatted}</span>
          <span class="semantic-wcag font-mono">${wcag.ratio}:1 ${wcag.level}</span>
        `;
        card._labelEl = card.querySelector(".semantic-label");
        card._valEl = card.querySelector(".semantic-val");
        card._wcagEl = card.querySelector(".semantic-wcag");
        bindCopyFeedback(card, () => card.dataset.copyValue || formatted);
        frag.appendChild(card);
      });
      semanticsGrid.appendChild(frag);
    }
  }

  if (gradientsGrid && !(options.isLiveDrag && gradientsGrid.children.length > 0)) {
    closeGradientEditor();
    if (gradientsTitle) {
      gradientsTitle.textContent = isMulti ? "Gradientes Multi-Semilla" : "Gradientes Armónicos";
    }
    const activeHarmonyKey = system?.key || state.single?.activeHarmony || "monochromatic";
    const gradients = isMulti
      ? generateMultiSeedGradients(state.multi.seeds, state.colorEngine)
      : generateHarmonicGradients(anchorHex, system?.colors || [], state.colorEngine, activeHarmonyKey);

    gradientsGrid.innerHTML = "";
    const frag = document.createDocumentFragment();
    gradients.forEach((grad) => {
      frag.appendChild(buildInteractiveGradientCard(grad));
    });
    gradientsGrid.appendChild(frag);
  }
}

/**
 * Estado en memoria de personalizaciones interactivas por tarjeta de gradiente
 * (dirección, ángulo focal 360°, rotación/inversión de colores y porcentajes por parada).
 */
const gradientCustomState = new Map();

/**
 * Construye una clave de estado única por tarjeta, armonía activa y cantidad de paradas.
 *
 * @param {Object} grad Especificación base del gradiente.
 * @returns {string}
 */
function getGradientStateKey(grad) {
  const stopCount = Array.isArray(grad?.stops) ? grad.stops.length : 0;
  return `${grad.id}:${grad.harmonyKey || "default"}:${stopCount}`;
}

/**
 * Obtiene o inicializa la configuración editable de una tarjeta de gradiente.
 *
 * @param {Object} grad Especificación base del gradiente.
 * @returns {Object} Configuración editable actual.
 */
function getGradientCustomization(grad) {
  const saved = gradientCustomState.get(getGradientStateKey(grad));
  const baseStops = Array.isArray(grad.stops) ? grad.stops : [];
  const hasMatchingStops = Array.isArray(saved?.stopPositions) && saved.stopPositions.length === baseStops.length;
  return {
    angle: saved?.angle ?? grad.angle ?? 135,
    radialAngle: saved?.radialAngle ?? grad.radialAngle ?? 315,
    radialPosition: saved?.radialPosition ?? grad.radialPosition ?? "mid",
    rotationOffset: saved?.rotationOffset ?? 0,
    reversed: saved?.reversed ?? false,
    stopPositions: hasMatchingStops ? saved.stopPositions.slice() : baseStops.map((s) => s.pos)
  };
}

/**
 * Determina si una tarjeta de gradiente tiene ajustes distintos a los valores por defecto.
 *
 * @param {Object} grad Especificación base del gradiente.
 * @param {Object} custom Configuración editable actual.
 * @returns {boolean}
 */
function isGradientCustomized(grad, custom) {
  if (custom.rotationOffset !== 0 || custom.reversed) return true;
  if (grad.type === "radial") {
    if (
      custom.radialAngle !== (grad.radialAngle ?? 315)
      || custom.radialPosition !== (grad.radialPosition ?? "mid")
    ) {
      return true;
    }
  } else if (custom.angle !== (grad.angle ?? 135)) {
    return true;
  }
  return (grad.stops || []).some((stop, idx) => custom.stopPositions[idx] !== stop.pos);
}

/**
 * Calcula las paradas efectivas (color + porcentaje) aplicando inversión y rotación cíclica.
 *
 * @param {Object} grad Especificación base del gradiente.
 * @param {Object} custom Configuración editable actual.
 * @returns {Array<{hex: string, pos: number}>}
 */
function computeEffectiveGradientStops(grad, custom) {
  const baseStops = Array.isArray(grad.stops) ? grad.stops : [];
  if (!baseStops.length) return [];
  let hexList = baseStops.map((s) => s.hex);
  if (custom.reversed) {
    hexList = hexList.slice().reverse();
  }
  const len = hexList.length;
  const shift = ((custom.rotationOffset % len) + len) % len;
  return hexList.map((_, idx) => ({
    hex: hexList[(idx + shift) % len],
    pos: custom.stopPositions[idx] ?? baseStops[idx].pos
  }));
}

/**
 * Estado del menú flotante de edición de gradientes (#gradientEditorPopover).
 */
const gradientEditorState = {
  isOpen: false,
  activeCard: null,
  activeTrigger: null,
  activeGrad: null,
  activeCustom: null,
  onUpdate: null,
  onFlashFocus: null,
  listenersBound: false,
  repositionRaf: 0
};

/**
 * Iconos SVG compactos compartidos entre tarjetas y menú flotante de gradientes.
 */
const GRADIENT_ICONS = {
  edit: `<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/></svg>`,
  cycleAngle: `<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><polyline points="21 3 21 9 15 9"/></svg>`,
  rotateLeft: `<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>`,
  rotateRight: `<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>`,
  reverse: `<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="17 2 21 6 17 10"/><path d="M3 6h18"/><polyline points="7 22 3 18 7 14"/><path d="M21 18H3"/></svg>`,
  reset: `<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><polyline points="3 3 3 8 8 8"/></svg>`,
  close: `<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>`
};

/**
 * Crea (si aún no existe) el popover flotante global para editar gradientes.
 *
 * @returns {HTMLElement} Elemento popover montado en document.body.
 */
function ensureGradientEditorPopover() {
  let popover = document.getElementById("gradientEditorPopover");
  if (popover) return popover;

  popover = document.createElement("div");
  popover.id = "gradientEditorPopover";
  popover.className = "gradient-editor-popover back1 border4 br16";
  popover.style.display = "none";
  popover.setAttribute("role", "dialog");
  popover.setAttribute("aria-label", "Editar gradiente");
  document.body.appendChild(popover);

  if (!gradientEditorState.listenersBound) {
    gradientEditorState.listenersBound = true;

    document.addEventListener("pointerdown", (e) => {
      if (!gradientEditorState.isOpen) return;
      const el = document.getElementById("gradientEditorPopover");
      if (!el || el.style.display === "none") return;
      if (el.contains(e.target)) return;
      if (e.target.closest('[data-grad-action="open-editor"]')) return;
      closeGradientEditor();
    });

    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape" && gradientEditorState.isOpen) {
        const triggerToRestore = gradientEditorState.activeTrigger;
        closeGradientEditor();
        triggerToRestore?.focus?.();
      }
    });

    const scheduleGradientReposition = () => {
      if (!gradientEditorState.isOpen || gradientEditorState.repositionRaf) return;
      gradientEditorState.repositionRaf = requestAnimationFrame(() => {
        gradientEditorState.repositionRaf = 0;
        positionGradientEditor();
      });
    };
    window.addEventListener("resize", scheduleGradientReposition, { passive: true });
    window.addEventListener("scroll", scheduleGradientReposition, { passive: true });
    window.addEventListener("orientationchange", scheduleGradientReposition, { passive: true });
  }

  return popover;
}

/**
 * Posiciona el menú flotante de gradiente siempre fuera de la tarjeta en edición
 * (preferentemente a la derecha o izquierda en desktop/tablet, o debajo/arriba sin
 * solapar nunca el lienzo cromático del gradiente).
 *
 * @param {{ allowScrollAdjust?: boolean }} [options]
 */
function positionGradientEditor({ allowScrollAdjust = false } = {}) {
  const popover = document.getElementById("gradientEditorPopover");
  const card = gradientEditorState.activeCard;
  if (!popover || !card || !gradientEditorState.isOpen) return;

  if (!document.body.contains(card)) {
    closeGradientEditor();
    return;
  }

  const MARGIN = 12;
  const GAP = 12;
  const vw = window.innerWidth;
  const vh = window.innerHeight;
  const cardRect = card.getBoundingClientRect();

  const maxW = Math.min(308, Math.max(248, vw - MARGIN * 2));
  popover.style.maxWidth = `${maxW}px`;

  const popWidth = popover.offsetWidth || maxW;
  const popHeight = popover.offsetHeight || 290;

  // Si la tarjeta salió por completo del área visible al desplazarse, cierra limpio
  if (cardRect.bottom < -popHeight - 80 || cardRect.top > vh + 80) {
    closeGradientEditor();
    return;
  }

  const navEl = document.querySelector(".coloristia-nav");
  const navBottom = navEl ? Math.max(0, navEl.getBoundingClientRect().bottom) : 0;
  const safeTop = (vh - navBottom - MARGIN * 2 >= popHeight) ? (navBottom + MARGIN) : MARGIN;
  const safeBottom = vh - MARGIN;

  const spaceRight = vw - cardRect.right - MARGIN;
  const spaceLeft = cardRect.left - MARGIN;
  const spaceBelow = vh - cardRect.bottom - MARGIN;
  const spaceAbove = cardRect.top - safeTop;

  const cardCenterX = cardRect.left + cardRect.width / 2;
  const cardCenterY = cardRect.top + cardRect.height / 2;

  popover.classList.remove("is-right", "is-left", "is-below", "is-above");

  // 1) Prioridad Desktop/Tablet: al costado derecho o izquierdo de la tarjeta (0% solapamiento)
  if (spaceRight >= popWidth + GAP || spaceLeft >= popWidth + GAP) {
    const placeRight = spaceRight >= popWidth + GAP;
    const left = placeRight ? (cardRect.right + GAP) : (cardRect.left - popWidth - GAP);
    const maxTop = Math.max(safeTop, safeBottom - popHeight);
    const top = Math.max(safeTop, Math.min(maxTop, cardCenterY - popHeight / 2));
    const arrowY = Math.round(Math.max(24, Math.min(popHeight - 24, cardCenterY - top)));

    popover.style.position = "fixed";
    popover.style.left = `${Math.round(left)}px`;
    popover.style.top = `${Math.round(top)}px`;
    popover.style.setProperty("--grad-arrow-y", `${arrowY}px`);
    popover.classList.add(placeRight ? "is-right" : "is-left");
    return;
  }

  const centeredLeft = Math.max(MARGIN, Math.min(vw - MARGIN - popWidth, cardCenterX - popWidth / 2));
  const arrowX = Math.round(Math.max(24, Math.min(popWidth - 24, cardCenterX - centeredLeft)));
  popover.style.setProperty("--grad-arrow-x", `${arrowX}px`);

  // 2) Debajo completo de la tarjeta en viewport fijo (como el selector de semilla)
  if (spaceBelow >= popHeight + GAP) {
    popover.style.position = "fixed";
    popover.style.left = `${Math.round(centeredLeft)}px`;
    popover.style.top = `${Math.round(cardRect.bottom + GAP)}px`;
    popover.classList.add("is-below");
    return;
  }

  // 3) Encima completo de la tarjeta (sobre el borde superior, nunca tapando el gradiente)
  if (spaceAbove >= popHeight + GAP) {
    popover.style.position = "fixed";
    popover.style.left = `${Math.round(centeredLeft)}px`;
    popover.style.top = `${Math.round(cardRect.top - popHeight - GAP)}px`;
    popover.classList.add("is-above");
    return;
  }

  // 4) Fallback para móvil/ventanas bajas: en flujo absoluto justo debajo de la tarjeta (0% solapamiento)
  const docTop = window.scrollY + cardRect.bottom + GAP;
  const docLeft = window.scrollX + centeredLeft;
  popover.style.position = "absolute";
  popover.style.left = `${Math.round(docLeft)}px`;
  popover.style.top = `${Math.round(docTop)}px`;
  popover.classList.add("is-below");

  if (allowScrollAdjust) {
    const desiredScrollY = Math.max(0, window.scrollY + cardRect.top - navBottom - MARGIN);
    window.scrollTo({ top: desiredScrollY, behavior: "smooth" });
  }
}

/**
 * Cierra el menú flotante de edición de gradiente.
 */
export function closeGradientEditor() {
  const popover = document.getElementById("gradientEditorPopover");
  if (popover) {
    popover.style.display = "none";
    popover.style.position = "fixed";
    popover.classList.remove("is-right", "is-left", "is-below", "is-above");
    popover.innerHTML = "";
  }
  if (gradientEditorState.activeTrigger) {
    gradientEditorState.activeTrigger.setAttribute("aria-expanded", "false");
    gradientEditorState.activeTrigger.classList.remove("is-open");
  }
  if (gradientEditorState.activeCard) {
    gradientEditorState.activeCard.classList.remove("is-editing");
  }
  gradientEditorState.isOpen = false;
  gradientEditorState.activeCard = null;
  gradientEditorState.activeTrigger = null;
  gradientEditorState.activeGrad = null;
  gradientEditorState.activeCustom = null;
  gradientEditorState.onUpdate = null;
  gradientEditorState.onFlashFocus = null;
}

/**
 * Abre o alterna el menú flotante de edición para una tarjeta de gradiente concreta.
 *
 * @param {Object} ctx Contexto de la tarjeta y callbacks de sincronización.
 */
function openGradientEditor(ctx) {
  const { card, trigger, grad, custom, anglePresets, applyGradientView, flashRadialFocusDot } = ctx;

  if (gradientEditorState.isOpen && gradientEditorState.activeTrigger === trigger) {
    closeGradientEditor();
    return;
  }

  closeColorPicker();
  closeGradientEditor();

  const popover = ensureGradientEditorPopover();
  const isRadial = grad.type === "radial";
  const radialPositions = [
    { value: "center", label: "Centro" },
    { value: "mid", label: "Intermedio" },
    { value: "corner", label: "Esquina" }
  ];

  const initialStops = computeEffectiveGradientStops(grad, custom);

  const orientationControlHtml = isRadial
    ? `
      <select class="select-control gradient-popover-select back3 border4 texto br8 x13 focus-ring6" data-grad-radial-pos="true" aria-label="Posición del foco radial">
        ${radialPositions
          .map((opt) => `<option value="${opt.value}"${custom.radialPosition === opt.value ? " selected" : ""}>${opt.label}</option>`)
          .join("")}
      </select>
    `
    : `
      <select class="select-control gradient-popover-select back3 border4 texto br8 x13 focus-ring6" data-grad-angle-select="true" aria-label="Ángulo del gradiente">
        ${anglePresets
          .map((deg) => `<option value="${deg}"${custom.angle === deg ? " selected" : ""}>${deg}°</option>`)
          .join("")}
      </select>
      <button type="button" class="gradient-pop-btn back2 border4 texto br8 pointer focus-ring6" data-grad-action="cycle-angle" title="Recorrer los 4 ángulos" aria-label="Recorrer los 4 ángulos">${GRADIENT_ICONS.cycleAngle}</button>
    `;

  const radialSliderHtml = isRadial
    ? `
      <div class="gradient-pop-slider-group gradient-radial-row">
        <div class="flex-row center-between gap8">
          <span class="x12 textc">Ángulo del foco</span>
          <span class="gradient-degree-readout font-mono tabular-nums x12 medium texto" data-grad-radial-readout="true">${custom.radialAngle}°</span>
        </div>
        <input
          type="range"
          class="gradient-range-slider gradient-radial-slider"
          data-grad-radial-angle="true"
          min="0"
          max="360"
          step="1"
          value="${custom.radialAngle}"
          aria-label="Ángulo del foco radial en 360 grados"
        >
      </div>
    `
    : "";

  const stopSlidersHtml = initialStops
    .map(
      (stop, idx) => `
        <div class="gradient-pop-slider-group" data-stop-group="${idx}">
          <div class="flex-row center-between gap8">
            <span class="flex-row center-start gap6">
              <span class="gradient-stop-swatch" data-stop-swatch="${idx}" style="background-color: ${stop.hex};" aria-hidden="true"></span>
              <span class="font-mono tabular-nums x12 texto" data-stop-hex="${idx}">${stop.hex}</span>
            </span>
            <span class="font-mono tabular-nums x12 textc" data-stop-pct="${idx}">${stop.pos}%</span>
          </div>
          <input
            type="range"
            class="gradient-range-slider gradient-stop-slider"
            data-stop-index="${idx}"
            min="0"
            max="100"
            step="1"
            value="${stop.pos}"
            style="--stop-color: ${stop.hex}; --slider-pct: ${stop.pos}%;"
            aria-label="Posición del color ${idx + 1}"
          >
        </div>
      `
    )
    .join("");

  popover.innerHTML = `
    <div class="gradient-popover-header flex-row center-between gap8">
      <div class="flex-column gap2 w-min-0">
        <strong class="gradient-popover-title texto x14 semibold truncate" data-grad-pop-title="true"></strong>
        <span class="x12 textc">Ajusta dirección y paradas en vivo</span>
      </div>
      <div class="flex-row center-end gap6">
        <button type="button" class="gradient-pop-btn gradient-reset-btn back2 border4 texto br8 pointer focus-ring6" data-grad-action="reset" title="Restablecer gradiente" aria-label="Restablecer gradiente">${GRADIENT_ICONS.reset}</button>
        <button type="button" class="gradient-pop-btn back2 border4 texto br8 pointer focus-ring6" data-grad-action="close" title="Cerrar editor" aria-label="Cerrar editor">${GRADIENT_ICONS.close}</button>
      </div>
    </div>

    <div class="gradient-panel-toolbar" role="toolbar" aria-label="Controles de dirección y orden de colores">
      <div class="gradient-toolbar-group gradient-panel-left">
        ${orientationControlHtml}
      </div>
      <div class="gradient-toolbar-group gradient-panel-right">
        <button type="button" class="gradient-pop-btn back2 border4 texto br8 pointer focus-ring6" data-grad-action="rotate-left" title="Rotar colores a la izquierda" aria-label="Rotar colores a la izquierda">${GRADIENT_ICONS.rotateLeft}</button>
        <button type="button" class="gradient-pop-btn back2 border4 texto br8 pointer focus-ring6" data-grad-action="rotate-right" title="Rotar colores a la derecha" aria-label="Rotar colores a la derecha">${GRADIENT_ICONS.rotateRight}</button>
        <button type="button" class="gradient-pop-btn back2 border4 texto br8 pointer focus-ring6" data-grad-action="reverse" title="Invertir orden de colores" aria-label="Invertir orden de colores">${GRADIENT_ICONS.reverse}</button>
      </div>
    </div>

    <div class="gradient-sliders-stack" aria-label="Deslizables de posición del gradiente">
      ${radialSliderHtml}
      ${stopSlidersHtml}
    </div>

    <div class="gradient-popover-footer flex-row center-between gap8 pt8 border-t-4">
      <button type="button" class="btn-nav back2 border4 texto br8 x13 medium pointer flex-1 focus-ring6" data-grad-action="copy-css">Copiar CSS</button>
      <button type="button" class="btn-primary back6 textw br8 border-none x13 medium pointer focus-ring6" data-grad-action="close">Listo</button>
    </div>
  `;

  const popTitleEl = popover.querySelector('[data-grad-pop-title="true"]');
  const resetBtn = popover.querySelector('[data-grad-action="reset"]');
  const angleSelect = popover.querySelector('[data-grad-angle-select="true"]');
  const cycleAngleBtn = popover.querySelector('[data-grad-action="cycle-angle"]');
  const radialPosSelect = popover.querySelector('[data-grad-radial-pos="true"]');
  const radialSlider = popover.querySelector('[data-grad-radial-angle="true"]');
  const radialReadout = popover.querySelector('[data-grad-radial-readout="true"]');
  const stopSliders = Array.from(popover.querySelectorAll("[data-stop-index]"));
  const copyCssBtn = popover.querySelector('[data-grad-action="copy-css"]');

  const syncPopoverView = (persist = false) => {
    const { built, stops, modified } = applyGradientView(persist);

    if (popTitleEl) popTitleEl.textContent = built.title;

    if (angleSelect && angleSelect.value !== String(custom.angle)) {
      angleSelect.value = String(custom.angle);
    }
    if (radialPosSelect && radialPosSelect.value !== custom.radialPosition) {
      radialPosSelect.value = custom.radialPosition;
    }
    if (radialSlider) {
      const radialPct = Math.round((custom.radialAngle / 360) * 100);
      radialSlider.value = String(custom.radialAngle);
      radialSlider.style.setProperty("--slider-pct", `${radialPct}%`);
      radialSlider.closest(".gradient-radial-row")?.classList.toggle(
        "is-centered",
        custom.radialPosition === "center"
      );
    }
    if (radialReadout) {
      radialReadout.textContent = `${custom.radialAngle}°`;
    }

    stops.forEach((stop, idx) => {
      const slider = stopSliders[idx];
      if (!slider) return;
      if (slider.value !== String(stop.pos)) {
        slider.value = String(stop.pos);
      }
      slider.style.setProperty("--stop-color", stop.hex);
      slider.style.setProperty("--slider-pct", `${stop.pos}%`);

      const swatchEl = popover.querySelector(`[data-stop-swatch="${idx}"]`);
      const hexEl = popover.querySelector(`[data-stop-hex="${idx}"]`);
      const pctEl = popover.querySelector(`[data-stop-pct="${idx}"]`);
      if (swatchEl) swatchEl.style.backgroundColor = stop.hex;
      if (hexEl) hexEl.textContent = stop.hex;
      if (pctEl) pctEl.textContent = `${stop.pos}%`;
    });

    if (resetBtn) {
      resetBtn.classList.toggle("is-visible", modified);
      resetBtn.disabled = !modified;
    }
  };

  if (angleSelect) {
    angleSelect.addEventListener("change", () => {
      custom.angle = Number(angleSelect.value) || anglePresets[0];
      syncPopoverView(true);
    });
  }

  if (cycleAngleBtn) {
    cycleAngleBtn.addEventListener("click", () => {
      const currIdx = anglePresets.indexOf(custom.angle);
      custom.angle = anglePresets[(currIdx + 1) % anglePresets.length];
      syncPopoverView(true);
    });
  }

  if (radialPosSelect) {
    radialPosSelect.addEventListener("change", () => {
      custom.radialPosition = radialPosSelect.value || "mid";
      syncPopoverView(true);
      flashRadialFocusDot(false);
    });
  }

  if (radialSlider) {
    radialSlider.addEventListener("pointerdown", () => flashRadialFocusDot(true));
    radialSlider.addEventListener("input", () => {
      if (custom.radialPosition === "center") {
        custom.radialPosition = "mid";
      }
      custom.radialAngle = Number(radialSlider.value) || 0;
      syncPopoverView(true);
      flashRadialFocusDot(true);
    });
    const endRadialDrag = () => flashRadialFocusDot(false);
    radialSlider.addEventListener("pointerup", endRadialDrag);
    radialSlider.addEventListener("change", endRadialDrag);
    radialSlider.addEventListener("blur", endRadialDrag);
  }

  stopSliders.forEach((slider) => {
    const idx = Number(slider.dataset.stopIndex);
    slider.addEventListener("input", () => {
      custom.stopPositions[idx] = Math.max(0, Math.min(100, Number(slider.value) || 0));
      syncPopoverView(true);
    });
  });

  popover.querySelector('[data-grad-action="rotate-left"]')?.addEventListener("click", () => {
    const len = (grad.stops || []).length || 1;
    custom.rotationOffset = (custom.rotationOffset + 1) % len;
    syncPopoverView(true);
  });

  popover.querySelector('[data-grad-action="rotate-right"]')?.addEventListener("click", () => {
    const len = (grad.stops || []).length || 1;
    custom.rotationOffset = (custom.rotationOffset - 1 + len) % len;
    syncPopoverView(true);
  });

  popover.querySelector('[data-grad-action="reverse"]')?.addEventListener("click", () => {
    custom.reversed = !custom.reversed;
    syncPopoverView(true);
  });

  if (resetBtn) {
    resetBtn.addEventListener("click", () => {
      custom.angle = grad.angle ?? 135;
      custom.radialAngle = grad.radialAngle ?? 315;
      custom.radialPosition = grad.radialPosition ?? "mid";
      custom.rotationOffset = 0;
      custom.reversed = false;
      custom.stopPositions = (grad.stops || []).map((s) => s.pos);
      syncPopoverView(true);
    });
  }

  if (copyCssBtn) {
    copyCssBtn.addEventListener("click", () => {
      const cssValue = `background: ${card.dataset.gradientCss || grad.css};`;
      copyColorText(cssValue).then(() => {
        const prev = copyCssBtn.textContent;
        copyCssBtn.textContent = "¡Copiado!";
        setTimeout(() => {
          if (copyCssBtn.isConnected) copyCssBtn.textContent = prev;
        }, 1200);
      });
    });
  }

  popover.querySelectorAll('[data-grad-action="close"]').forEach((btn) => {
    btn.addEventListener("click", () => {
      const triggerToRestore = gradientEditorState.activeTrigger;
      closeGradientEditor();
      triggerToRestore?.focus?.();
    });
  });

  gradientEditorState.isOpen = true;
  gradientEditorState.activeCard = card;
  gradientEditorState.activeTrigger = trigger;
  gradientEditorState.activeGrad = grad;
  gradientEditorState.activeCustom = custom;
  gradientEditorState.onUpdate = syncPopoverView;
  gradientEditorState.onFlashFocus = flashRadialFocusDot;

  trigger.setAttribute("aria-expanded", "true");
  trigger.classList.add("is-open");
  card.classList.add("is-editing");

  syncPopoverView(false);
  popover.style.display = "flex";
  positionGradientEditor({ allowScrollAdjust: true });
}

/**
 * Construye una tarjeta limpia de gradiente que deja visible todo el lienzo cromático
 * y delega la edición detallada al menú flotante #gradientEditorPopover.
 *
 * @param {Object} grad Especificación base del gradiente generada por colorMath.js.
 * @returns {HTMLElement} Elemento tarjeta listo para insertar en la grilla.
 */
function buildInteractiveGradientCard(grad) {
  const custom = getGradientCustomization(grad);
  const isRadial = grad.type === "radial";
  const anglePresets = grad.directionMode === "cardinal"
    ? [0, 90, 180, 270]
    : [45, 135, 225, 315];

  if (!isRadial && !anglePresets.includes(custom.angle)) {
    custom.angle = anglePresets[0];
  }

  const card = document.createElement("div");
  card.className = "gradient-preview-card flex-column w100 ar-square overflow-hidden pointer border4 border4-hover br12";

  card.innerHTML = `
    ${isRadial ? `<span class="gradient-radial-focus-dot" aria-hidden="true"></span>` : ""}
    <div class="gradient-card-top">
      <button type="button" class="copy-hint bold600 focus-ring6" title="Copiar CSS del gradiente" aria-label="Copiar CSS del gradiente">Copiar</button>
    </div>
    <div class="gradient-card-footer">
      <div class="gradient-preview-meta w-min-0" title="Haz clic para copiar el CSS">
        <span class="gradient-preview-title medium truncate"></span>
        <span class="gradient-preview-css font-mono truncate"></span>
      </div>
      <button
        type="button"
        class="gradient-edit-btn focus-ring6"
        data-grad-action="open-editor"
        aria-haspopup="dialog"
        aria-expanded="false"
      >
        ${GRADIENT_ICONS.edit}
        <span>Editar gradiente</span>
      </button>
    </div>
  `;

  const titleEl = card.querySelector(".gradient-preview-title");
  const cssEl = card.querySelector(".gradient-preview-css");
  const copyBtn = card.querySelector(".copy-hint");
  const focusDotEl = card.querySelector(".gradient-radial-focus-dot");
  const editBtn = card.querySelector('[data-grad-action="open-editor"]');

  let focusFadeTimer = null;
  const flashRadialFocusDot = (keepVisible = false) => {
    if (!focusDotEl) return;
    card.classList.add("is-adjusting-focus");
    if (focusFadeTimer) {
      clearTimeout(focusFadeTimer);
      focusFadeTimer = null;
    }
    if (!keepVisible) {
      focusFadeTimer = setTimeout(() => {
        card.classList.remove("is-adjusting-focus");
        focusFadeTimer = null;
      }, 650);
    }
  };

  const applyGradientView = (persist = false) => {
    const stops = computeEffectiveGradientStops(grad, custom);
    const built = buildGradientCss({
      type: grad.type,
      baseTitle: grad.baseTitle || grad.title,
      angle: custom.angle,
      radialAngle: custom.radialAngle,
      radialPosition: custom.radialPosition,
      space: grad.space,
      stops
    });

    card.style.background = built.css;
    card.dataset.gradientCss = built.css;
    if (titleEl) titleEl.textContent = built.title;
    if (cssEl) cssEl.textContent = built.css;
    if (copyBtn) copyBtn.setAttribute("aria-label", `Copiar CSS de ${built.title}`);

    if (focusDotEl) {
      const clampedX = Math.max(4, Math.min(96, built.focusX));
      const clampedY = Math.max(4, Math.min(96, built.focusY));
      focusDotEl.style.left = `${clampedX}%`;
      focusDotEl.style.top = `${clampedY}%`;
    }

    const modified = isGradientCustomized(grad, custom);
    if (editBtn) {
      editBtn.classList.toggle("is-customized", modified);
    }

    if (persist) {
      const stateKey = getGradientStateKey(grad);
      if (modified) {
        gradientCustomState.set(stateKey, {
          angle: custom.angle,
          radialAngle: custom.radialAngle,
          radialPosition: custom.radialPosition,
          rotationOffset: custom.rotationOffset,
          reversed: custom.reversed,
          stopPositions: custom.stopPositions.slice()
        });
      } else {
        gradientCustomState.delete(stateKey);
      }
    }

    return { built, stops, modified };
  };

  if (editBtn) {
    editBtn.addEventListener("click", (e) => {
      e.stopPropagation();
      openGradientEditor({
        card,
        trigger: editBtn,
        grad,
        custom,
        anglePresets,
        applyGradientView,
        flashRadialFocusDot
      });
    });
  }

  applyGradientView(false);
  bindCopyFeedback(card, () => `background: ${card.dataset.gradientCss || grad.css};`, {
    ignoreSelector: '.gradient-edit-btn, [data-grad-action="open-editor"]'
  });

  return card;
}

/**
 * Renderiza el dashboard de armonías cromáticas, vistas alternativas y secciones auxiliares.
 * Optimizado para renderizar únicamente la armonía activa (15–20 nodos en vez de 180–240)
 * y calcular ActiveColorSystem una única vez por ciclo.
 *
 * @param {Object} [options={}] Opciones de renderizado (`isInitial`, `skipHistory`, `skipHeroRebuild`, `isLiveDrag`).
 */
export function renderHarmonies(options = {}) {
  syncWorkspaceMirrors();
  syncWorkspaceUiShell();

  const isMulti = state.activeWorkspace === "multi-seed";
  const isLiveDrag = !!options.isLiveDrag;
  const activeKey = HARMONY_RULES[state.single.activeHarmony] ? state.single.activeHarmony : "monochromatic";
  const ambientHex = isMulti
    ? (state.multi.seeds[0]?.hex || state.currentColor)
    : state.single.hex;
  const effectiveVars = getEffectiveVariations();

  const data = isMulti
    ? {
        seed: {
          hex: ambientHex,
          hsl: (() => {
            const rgb = hexToRgb(ambientHex) || { r: 196, g: 33, b: 39 };
            return rgbToHsl(rgb.r, rgb.g, rgb.b);
          })()
        },
        engine: state.colorEngine,
        variations: effectiveVars,
        harmonies: {}
      }
    : (typeof generateSingleHarmony === "function"
        ? generateSingleHarmony(state.single.hex, activeKey, effectiveVars, "family", state.colorEngine)
        : generateAllHarmonies(state.single.hex, effectiveVars, "family", state.colorEngine));

  updateAmbientLighting(ambientHex);

  if (document.getElementById("exportModal")?.classList.contains("is-active")) {
    renderExportCode();
  }

  renderHeroSeed({ skipTrackRebuild: !!options.skipHeroRebuild });
  if (!isLiveDrag) {
    syncVariationsStepper();
  }
  if (typeof renderCombinedPalettePanel === "function") {
    renderCombinedPalettePanel();
  }

  // Calcular el contrato ActiveColorSystem UNA sola vez por ciclo de renderizado
  const activeSystem = typeof getActiveColorSystem === "function"
    ? getActiveColorSystem(data)
    : null;

  renderTextColorsCard(data, activeSystem);
  renderExtendedPalettes(data, activeSystem, options);

  if (!options.skipHistory && !state.isRestoringHistory) {
    pushHistory();
  }
  if (isLiveDrag) {
    scheduleWorkspacePersistence(240);
  } else {
    flushWorkspacePersistence();
  }

  const projectNameInput = document.getElementById("projectNameInput");
  if (projectNameInput && (!projectNameInput.value || projectNameInput.dataset.auto === "true")) {
    projectNameInput.value = isMulti
      ? `Sistema Multi-Semilla ${state.multi.seeds[0]?.hex || state.currentColor}`
      : `Paleta Base ${data.seed.hex}`;
    projectNameInput.dataset.auto = "true";
  }

  const container = document.getElementById("harmoniesGrid");
  if (container && !isMulti) {
    const isInitial = options.isInitial || state.isInitialRender;
    const variationChange = options.variationChange || null;
    const isPureBlackOrWhite = (data.seed.hsl.l <= 2) || (data.seed.hsl.l >= 98);
    const item = data.harmonies[activeKey];

    if (item) {
      const isColumnDisabled = isPureBlackOrWhite && activeKey !== "monochromatic";
      let column = container.firstElementChild;
      const needsRebuild = !column || container.children.length !== 1 || !column.classList.contains("harmony-column");

      if (needsRebuild) {
        container.innerHTML = "";
        column = document.createElement("div");
        column.className = `harmony-column flex-column gap10 ${isColumnDisabled ? "harmony-column-disabled" : ""} is-mobile-visible is-harmony-selected`;
        column.dataset.harmonyKey = activeKey;

        const title = document.createElement("h3");
        title.className = "harmony-title harmony-column-title x18 bold600 texto text-center m0 mb10 pointer";
        if (isColumnDisabled) {
          title.innerHTML = `${item.rule.name} <span class="badge-disabled">(Desactivada)</span>`;
        } else if (isPureBlackOrWhite && activeKey === "monochromatic") {
          title.innerHTML = `${item.rule.name} <span class="badge-mono">(Modo Neutro)</span>`;
        } else {
          title.textContent = item.rule.name;
        }
        column.appendChild(title);

        const cardsContainer = document.createElement("div");
        cardsContainer.className = "cards-stack flex-column gap8 w100";
        const frag = document.createDocumentFragment();
        item.colors.forEach((colorObj, m) => {
          frag.appendChild(createColorCard(colorObj, isColumnDisabled, m, isInitial ? "initial" : null, activeKey));
        });
        cardsContainer.appendChild(frag);
        column.appendChild(cardsContainer);
        column._titleEl = title;
        column._cardsContainer = cardsContainer;
        container.appendChild(column);
      } else {
        column.dataset.harmonyKey = activeKey;
        column.classList.toggle("harmony-column-disabled", isColumnDisabled);
        column.classList.remove("desktop-hidden");
        column.classList.add("is-mobile-visible", "is-harmony-selected");

        const title = column._titleEl || column.querySelector(".harmony-title");
        if (title) {
          if (isColumnDisabled) {
            title.innerHTML = `${item.rule.name} <span class="badge-disabled">(Desactivada)</span>`;
          } else if (isPureBlackOrWhite && activeKey === "monochromatic") {
            title.innerHTML = `${item.rule.name} <span class="badge-mono">(Modo Neutro)</span>`;
          } else {
            title.textContent = item.rule.name;
          }
        }

        const cardsContainer = column._cardsContainer || column.querySelector(".cards-stack");
        if (cardsContainer) {
          const existingCards = cardsContainer.children;
          const existingCount = existingCards.length;
          const newCount = item.colors.length;

          for (let m = 0; m < newCount; m += 1) {
            const colorObj = item.colors[m];
            const lockKey = `${activeKey}:${m}`;
            const effectiveColor = state.lockedSwatches[lockKey] || colorObj;
            const isLocked = !!state.lockedSwatches[lockKey];
            const formatted = formatColorValue(effectiveColor, state.colorSystem);

            if (m < existingCount) {
              const card = existingCards[m];
              card.style.backgroundColor = effectiveColor.hex;
              card.style.color = effectiveColor.textColor;
              card.style.setProperty("--card-index", m);
              card.dataset.formattedColor = formatted;
              card.dataset.hex = effectiveColor.hex;
              card.classList.toggle("is-locked", isLocked);
              if (card.classList.contains("card-initial-appear") || card.classList.contains("card-animate-in")) {
                card.classList.remove("card-initial-appear", "card-animate-in");
                card.style.animation = "none";
              }

              if (isColumnDisabled) {
                card.setAttribute("disabled", "true");
                card.setAttribute("aria-disabled", "true");
                card.title = "Esta paleta está desactivada para tonos neutros.";
              } else if (card.hasAttribute("disabled")) {
                card.removeAttribute("disabled");
                card.removeAttribute("aria-disabled");
                card.title = "";
              }

              const valEl = card._valEl || card.querySelector(".color-value");
              if (valEl) valEl.textContent = formatted;
              const hintEl = card._hintEl || card.querySelector(".copy-hint");
              if (hintEl) hintEl.textContent = isColumnDisabled ? "Inactiva" : "Copiar";

              const wcag = getWcagContrast(effectiveColor.r, effectiveColor.g, effectiveColor.b, effectiveColor.textColor);
              let wcagEl = card._wcagEl || card.querySelector(".card-wcag-badge");
              if (!wcagEl) {
                wcagEl = document.createElement("span");
                wcagEl.className = "card-wcag-badge font-mono tabular-nums";
                card.appendChild(wcagEl);
                card._wcagEl = wcagEl;
              }
              wcagEl.textContent = wcag.level;
              wcagEl.title = `Ratio WCAG: ${wcag.ratio}:1 (${wcag.level})`;
            } else {
              cardsContainer.appendChild(createColorCard(colorObj, isColumnDisabled, m, variationChange === "add" ? "add" : null, activeKey));
            }
          }

          while (cardsContainer.children.length > newCount) {
            cardsContainer.lastElementChild.remove();
          }
        }
      }
    }

    container.dataset.mobileActive = activeKey;
  }

  // Sincronizar vistas alternativas reutilizando el ActiveColorSystem ya calculado
  if (typeof renderActiveViewMode === "function") {
    renderActiveViewMode(data, activeSystem);
  }

  state.isInitialRender = false;
}

/**
 * Actualiza la armonía visible en pantallas móviles.
 */
export function updateMobileHarmonyVisibility() {
  const container = document.getElementById("harmoniesGrid");
  if (!container) return;
  container.dataset.mobileActive = state.mobileSelectedHarmony;
  container.querySelectorAll(".harmony-column").forEach((col) => {
    col.classList.toggle("is-mobile-visible", col.dataset.harmonyKey === state.mobileSelectedHarmony);
  });
}

/**
 * Renderiza la tarjeta de Colores de Texto y Fondo del Sistema (body, text-primary, text-secondary + WCAG)
 * para ambos estudios usando el contrato ActiveColorSystem (sincronizado 1:1 con el Exportador).
 *
 * @param {Object|null} [harmonyData=null] Datos precalculados.
 */
export function renderTextColorsCard(harmonyData = null, precomputedSystem = null) {
  const card = document.getElementById("paletteTextColorsCard");
  if (!card) return;

  const system = precomputedSystem || (typeof getActiveColorSystem === "function"
    ? getActiveColorSystem(harmonyData)
    : {
        workspace: state.activeWorkspace,
        name: HARMONY_RULES[state.single.activeHarmony]?.name || "Monocromática",
        neutralsAnchorHex: state.single.hex,
        surfaceText: computeSystemSurfaceAndTextTokens(state.single.hex, [])
      });

  const isMulti = system.workspace === "multi-seed";
  const subtitleEl = document.getElementById("paletteTextCardSubtitle");
  if (subtitleEl) {
    subtitleEl.textContent = isMulti
      ? `Anclado a Semilla 1 (${system.neutralsAnchorHex}): tokens listos de body, texto primario y texto secundario (WCAG).`
      : `Armonía ${system.name}: tokens listos de body, texto primario y texto secundario con verificación WCAG.`;
  }

  const harmonySelect = document.getElementById("textColorHarmonySelect");
  if (harmonySelect && !isMulti && document.activeElement !== harmonySelect) {
    harmonySelect.value = state.single.activeHarmony;
  }

  const formatHexForSystem = (hex) => {
    const rgb = hexToRgb(hex) || { r: 15, g: 23, b: 42 };
    return formatColorValue(buildColorObject(rgb.r, rgb.g, rgb.b, 0, 0), state.colorSystem);
  };

  const { light, dark } = system.surfaceText;
  const applyMiniSwatchVars = (btn, hex) => {
    if (!btn || !hex) return;
    const rgb = hexToRgb(hex) || { r: 15, g: 23, b: 42 };
    btn.style.setProperty("--swatch-bg", hex);
    btn.style.setProperty("--swatch-fg", getAccessibleTextColor(rgb.r, rgb.g, rgb.b));
  };

  // --- Superficie Clara ---
  const lightBodyFmt = formatHexForSystem(light.body);
  const lightPrimaryFmt = formatHexForSystem(light.textPrimary);
  const lightSecondaryFmt = formatHexForSystem(light.textSecondary);
  const lightRatioP = light.ratios.primaryOnBody;
  const lightRatioS = light.ratios.secondaryOnBody;

  const darkValueEl = document.getElementById("darkTextColorValue");
  const darkDotEl = document.getElementById("darkTextDot");
  const darkCopyBtn = document.getElementById("copyDarkTextBtn");
  const lightBodyDot = document.getElementById("lightBodyDot");
  const lightBodyVal = document.getElementById("lightBodyValue");
  const copyLightBodyBtn = document.getElementById("copyLightBodyBtn");
  const lightSecDot = document.getElementById("lightSecondaryTextDot");
  const lightSecVal = document.getElementById("lightSecondaryTextValue");
  const copyLightSecBtn = document.getElementById("copyLightSecondaryTextBtn");
  const darkPreviewSurface = document.getElementById("darkTextPreviewSurface");
  const darkHeadingEl = document.getElementById("darkTextHeading");
  const darkBodyEl = document.getElementById("darkTextBody");
  const darkBadgeEl = document.getElementById("darkTextWcagBadge");
  const darkRatioLabel = document.getElementById("darkTextRatioLabel");

  if (darkValueEl) darkValueEl.textContent = lightPrimaryFmt;
  if (darkDotEl) darkDotEl.style.backgroundColor = light.textPrimary;
  if (darkCopyBtn) {
    darkCopyBtn.dataset.color = lightPrimaryFmt;
    applyMiniSwatchVars(darkCopyBtn, light.textPrimary);
  }
  if (lightBodyDot) lightBodyDot.style.backgroundColor = light.body;
  if (lightBodyVal) lightBodyVal.textContent = lightBodyFmt;
  if (copyLightBodyBtn) {
    copyLightBodyBtn.dataset.color = lightBodyFmt;
    applyMiniSwatchVars(copyLightBodyBtn, light.body);
  }
  if (lightSecDot) lightSecDot.style.backgroundColor = light.textSecondary;
  if (lightSecVal) lightSecVal.textContent = lightSecondaryFmt;
  if (copyLightSecBtn) {
    copyLightSecBtn.dataset.color = lightSecondaryFmt;
    applyMiniSwatchVars(copyLightSecBtn, light.textSecondary);
  }

  if (darkPreviewSurface) {
    darkPreviewSurface.style.backgroundColor = light.body;
    darkPreviewSurface.style.borderColor = "rgba(0, 0, 0, 0.14)";
  }
  if (darkHeadingEl) darkHeadingEl.style.color = light.textPrimary;
  if (darkBodyEl) {
    darkBodyEl.style.color = light.textSecondary;
    darkBodyEl.style.opacity = "1";
  }
  if (darkBadgeEl) {
    darkBadgeEl.textContent = `P ${lightRatioP.ratio}:1 ${lightRatioP.level} · S ${lightRatioS.ratio}:1 ${lightRatioS.level}`;
    darkBadgeEl.className = `palette-text-ratio-badge ${lightRatioP.ratio >= 4.5 && lightRatioS.ratio >= 4.5 ? "is-wcag-pass" : "is-wcag-warn"}`;
  }
  if (darkRatioLabel) {
    darkRatioLabel.style.color = light.textSecondary;
    darkRatioLabel.style.opacity = "0.9";
  }

  // --- Superficie Oscura ---
  const darkBodyFmt = formatHexForSystem(dark.body);
  const darkPrimaryFmt = formatHexForSystem(dark.textPrimary);
  const darkSecondaryFmt = formatHexForSystem(dark.textSecondary);
  const darkRatioP = dark.ratios.primaryOnBody;
  const darkRatioS = dark.ratios.secondaryOnBody;

  const lightValueEl = document.getElementById("lightTextColorValue");
  const lightDotEl = document.getElementById("lightTextDot");
  const lightCopyBtn = document.getElementById("copyLightTextBtn");
  const darkBodyDot = document.getElementById("darkBodyDot");
  const darkBodyVal = document.getElementById("darkBodyValue");
  const copyDarkBodyBtn = document.getElementById("copyDarkBodyBtn");
  const darkSecDot = document.getElementById("darkSecondaryTextDot");
  const darkSecVal = document.getElementById("darkSecondaryTextValue");
  const copyDarkSecBtn = document.getElementById("copyDarkSecondaryTextBtn");
  const lightPreviewSurface = document.getElementById("lightTextPreviewSurface");
  const lightHeadingEl = document.getElementById("lightTextHeading");
  const lightBodyEl = document.getElementById("lightTextBody");
  const lightBadgeEl = document.getElementById("lightTextWcagBadge");
  const lightRatioLabel = document.getElementById("lightTextRatioLabel");

  if (lightValueEl) lightValueEl.textContent = darkPrimaryFmt;
  if (lightDotEl) lightDotEl.style.backgroundColor = dark.textPrimary;
  if (lightCopyBtn) {
    lightCopyBtn.dataset.color = darkPrimaryFmt;
    applyMiniSwatchVars(lightCopyBtn, dark.textPrimary);
  }
  if (darkBodyDot) darkBodyDot.style.backgroundColor = dark.body;
  if (darkBodyVal) darkBodyVal.textContent = darkBodyFmt;
  if (copyDarkBodyBtn) {
    copyDarkBodyBtn.dataset.color = darkBodyFmt;
    applyMiniSwatchVars(copyDarkBodyBtn, dark.body);
  }
  if (darkSecDot) darkSecDot.style.backgroundColor = dark.textSecondary;
  if (darkSecVal) darkSecVal.textContent = darkSecondaryFmt;
  if (copyDarkSecBtn) {
    copyDarkSecBtn.dataset.color = darkSecondaryFmt;
    applyMiniSwatchVars(copyDarkSecBtn, dark.textSecondary);
  }

  if (lightPreviewSurface) {
    lightPreviewSurface.style.backgroundColor = dark.body;
    lightPreviewSurface.style.borderColor = "rgba(255, 255, 255, 0.14)";
  }
  if (lightHeadingEl) lightHeadingEl.style.color = dark.textPrimary;
  if (lightBodyEl) {
    lightBodyEl.style.color = dark.textSecondary;
    lightBodyEl.style.opacity = "1";
  }
  if (lightBadgeEl) {
    lightBadgeEl.textContent = `P ${darkRatioP.ratio}:1 ${darkRatioP.level} · S ${darkRatioS.ratio}:1 ${darkRatioS.level}`;
    lightBadgeEl.className = `palette-text-ratio-badge ${darkRatioP.ratio >= 4.5 && darkRatioS.ratio >= 4.5 ? "is-wcag-pass" : "is-wcag-warn"}`;
  }
  if (lightRatioLabel) {
    lightRatioLabel.style.color = dark.textSecondary;
    lightRatioLabel.style.opacity = "0.9";
  }
}

/**
 * Actualiza el color semilla activo y dispara el re-renderizado.
 *
 * @param {string} hex Código HEX.
 * @param {boolean} [syncPicker=true] Sincronizar controles del picker.
 * @param {Object} [options={}] Opciones extra (skipHistory).
 */
export function setSeedColor(hex, syncPicker = true, options = {}) {
  const upper = normalizeHex6(hex);
  if (!upper) return;

  if (state.activeWorkspace === "multi-seed") {
    ensureMultiSeedsMinimum(state.single.hex);
    if (state.multi.seeds[state.multi.activeSeedIndex]) {
      state.multi.seeds[state.multi.activeSeedIndex].hex = upper;
    }
  } else {
    state.single.hex = upper;
  }

  syncWorkspaceMirrors();

  if (syncPicker) {
    syncPickerFromColor(state.currentColor);
  }

  const activeCircle = document.querySelector(".hero-circle-active");
  if (activeCircle) {
    activeCircle.style.backgroundColor = upper;
    activeCircle.dataset.hex = upper;
    applySwatchShadow(activeCircle, upper, true);
    const labelBtn = activeCircle.parentElement ? activeCircle.parentElement.querySelector(".hero-seed-hex-btn") : null;
    if (labelBtn) {
      labelBtn.textContent = upper;
    }
  }

  renderHarmonies({
    skipHeroRebuild: !!activeCircle,
    skipHistory: !!options.skipHistory,
    isLiveDrag: !!options.isLiveDrag
  });
}

let _liveSeedRaf = 0;
let _pendingLiveSeed = null;

/**
 * Coalesce actualizaciones continuas de color (arrastre de sliders, cuadro 2D o rueda SVG)
 * a un máximo de 1 render por cuadro (requestAnimationFrame) y consolida al soltar (`commit`).
 *
 * @param {string} hex Código HEX destino.
 * @param {boolean} [syncPicker=false] Sincronizar sliders del picker.
 * @param {boolean} [commit=false] True al finalizar el arrastre para guardar historial y URL.
 */
export function scheduleLiveSeedColor(hex, syncPicker = false, commit = false) {
  if (commit) {
    if (_liveSeedRaf) {
      cancelAnimationFrame(_liveSeedRaf);
      _liveSeedRaf = 0;
    }
    _pendingLiveSeed = null;
    setSeedColor(hex, syncPicker, { skipHistory: false, isLiveDrag: false });
    if (!syncPicker) syncPickerUI();
    return;
  }

  _pendingLiveSeed = { hex, syncPicker };
  if (_liveSeedRaf) return;
  _liveSeedRaf = requestAnimationFrame(() => {
    _liveSeedRaf = 0;
    const job = _pendingLiveSeed;
    _pendingLiveSeed = null;
    if (!job) return;
    setSeedColor(job.hex, job.syncPicker, { skipHistory: true, isLiveDrag: true });
    if (!job.syncPicker) syncPickerUI();
  });
}

/**
 * Sincroniza el widget nativo stepperInput (#variationCountInput) con state.variations y getMaxVariations().
 */
function syncVariationsStepper() {
  const maxVar = getMaxVariations();
  if (state.variations > maxVar) {
    state.variations = maxVar;
  }
  const variationsLabel = document.getElementById("variationsLabel");
  if (variationsLabel) {
    variationsLabel.textContent = `Variaciones (6-${maxVar}):`;
  }

  const input = document.getElementById("variationCountInput");
  if (!input) return;

  const prevMax = input.getAttribute("max");
  input.setAttribute("max", String(maxVar));
  input.value = String(state.variations);

  const sibling = input.nextElementSibling;
  if (prevMax !== String(maxVar) && sibling && sibling.classList.contains("ui-stepper")) {
    sibling.remove();
    delete input.dataset.stepperInitialized;
    window.__fmeStepperController?.refresh();
    return;
  }

  if (sibling && sibling.classList.contains("ui-stepper")) {
    const field = sibling.querySelector(".ui-stepper-field");
    const decBtn = sibling.querySelector(".ui-stepper-dec");
    const incBtn = sibling.querySelector(".ui-stepper-inc");
    if (field && field.value !== String(state.variations)) {
      field.value = String(state.variations);
    }
    if (decBtn) decBtn.disabled = state.variations <= 6;
    if (incBtn) incBtn.disabled = state.variations >= maxVar;
  }
}

/**
 * Aplica un nuevo valor de variaciones (6-15 en estándar, 6-20 en Premium/OKLCH).
 *
 * @param {number} targetCount Cantidad deseada.
 */
export function setVariationsCount(targetCount) {
  const maxVar = getMaxVariations();
  const parsed = Math.round(Number(targetCount));
  if (!Number.isFinite(parsed)) return;
  const next = Math.max(6, Math.min(maxVar, parsed));
  const current = state.variations;
  if (next !== current) {
    state.variations = next;
    try {
      localStorage.setItem("coloristia_variations", String(next));
    } catch (_) {}
    syncVariationsStepper();
    renderHarmonies({ variationChange: next > current ? "add" : "remove" });
  } else {
    syncVariationsStepper();
  }
}

/**
 * Modifica la cantidad de variaciones (6-15 en estándar, 6-20 en Premium/OKLCH).
 *
 * @param {number} delta Cambio (+1 o -1).
 */
export function changeVariations(delta) {
  setVariationsCount(state.variations + delta);
}

/**
 * Genera un color HEX vibrante aleatorio.
 *
 * @returns {string}
 */
export function getRandomVibrantHex() {
  const h = Math.floor(Math.random() * 360);
  const s = Math.floor(65 + Math.random() * 30);
  const l = Math.floor(40 + Math.random() * 25);
  const rgb = hslToRgb(h, s, l);
  return rgbToHex(rgb.r, rgb.g, rgb.b);
}

/**
 * Genera nuevos colores aleatorios conscientes del estudio activo:
 * - Estudio de Paletas: nueva semilla única.
 * - Estudio Multi-Semilla: regenera todas las semillas no bloqueadas.
 */
export function generateRandomColor() {
  if (state.activeWorkspace === "multi-seed" && typeof randomizeMultiSeeds === "function") {
    randomizeMultiSeeds();
    return;
  }
  const hex = getRandomVibrantHex();
  state.single.hex = hex;
  syncWorkspaceMirrors();
  syncPickerFromColor(hex);
  renderHarmonies();
}

/**
 * Cambia el sistema de representación de color activo y lo persiste si está autenticado.
 *
 * @param {string} system 'hex' | 'rgb' | 'hsl' | 'hsv' | 'cmyk' | 'oklch'
 */
export async function changeColorSystem(system) {
  state.colorSystem = system.toLowerCase();
  renderHarmonies({ skipHistory: true });

  if (state.isLoggedIn) {
    try {
      const formData = new FormData();
      formData.set("color_system", state.colorSystem);
      formData.set("_token", getCsrfToken());

      const endpoint = state.colorSystem === "oklch" ? "/usuario/preferencias" : "/usuario/sistema-color";
      await apiRequest(endpoint, {
        method: "POST",
        body: formData
      });
    } catch (e) {
      console.warn("Unable to persist color system preference:", e);
    }
  }
}

/**
 * Cambia el motor cromático ('hsv' | 'oklch') respetando capacidades.
 *
 * @param {string} engine 'hsv' | 'oklch'
 */
export async function changeColorEngine(engine) {
  const target = engine === "oklch" ? "oklch" : "hsv";
  if (target === "oklch" && !can("engine.oklch")) {
    const engineSelect = document.getElementById("colorEngineSelect");
    if (engineSelect) engineSelect.value = state.colorEngine;
    if (isStudioExtendedVisible() && typeof openPremiumTeaserModal === "function") {
      openPremiumTeaserModal("Motor Perceptual OKLCH y hasta 20 variaciones");
    }
    return;
  }

  state.colorEngine = target;
  syncVariationsStepper();

  syncPickerUI();
  renderHarmonies();

  if (state.isLoggedIn) {
    try {
      const formData = new FormData();
      formData.set("preferred_engine", target);
      formData.set("_token", getCsrfToken());
      await apiRequest("/usuario/preferencias", { method: "POST", body: formData });
    } catch (_) {}
  }
}

/**
 * Guarda el proyecto actual (simple o multi-semilla) en la base de datos.
 */
export async function saveCurrentProject() {
  if (!state.isLoggedIn) {
    openModal("loginModal");
    return;
  }

  const isMulti = state.activeWorkspace === "multi-seed";
  const saveSeeds = isMulti
    ? state.multi.seeds
    : [{ id: "seed-primary", hex: state.single.hex, name: "Primario", role: "primary", locked: false }];
  const primaryHex = saveSeeds[0]?.hex || state.single.hex;
  const combineMode = isMulti ? state.multi.activeStrategy : "single";

  const nameInput = document.getElementById("projectNameInput");
  const projectName = nameInput ? nameInput.value.trim() : "";
  const finalName = projectName || (isMulti ? `Sistema Multi-Semilla ${primaryHex}` : `Paleta Base ${primaryHex}`);

  try {
    const formData = new FormData();
    formData.set("project_name", finalName);
    formData.set("hex_color", primaryHex);
    formData.set("seeds_json", JSON.stringify(saveSeeds));
    formData.set("harmony_key", state.single.activeHarmony || "monochromatic");
    formData.set("combine_mode", combineMode);
    formData.set("color_engine", state.colorEngine);
    formData.set("variations", String(state.variations));
    formData.set("_token", getCsrfToken());

    const folderInput = document.getElementById("projectFolderInput");
    const tagsInputEl = document.getElementById("projectTagsInput");
    if (folderInput && folderInput.value.trim()) {
      formData.set("folder", folderInput.value.trim());
    }
    if (tagsInputEl && tagsInputEl.value.trim()) {
      const parsedTags = tagsInputEl.value.split(",").map((t) => t.trim()).filter(Boolean);
      formData.set("tags_json", JSON.stringify(parsedTags));
    }

    const res = await apiRequest("/proyectos/guardar", {
      method: "POST",
      body: formData
    });
    if (res.status === "success") {
      if (res.project) {
        state.projects.unshift(res.project);
        renderProjectsList();
      }
      notifyApp("Proyecto guardado correctamente.", "success");
    } else {
      notifyApp(res.message || "Error al guardar el proyecto.", "danger");
    }
  } catch (_) {
    notifyApp("Error de conexión al guardar el proyecto.", "danger");
  }
}

/**
 * Renombra un proyecto guardado en la base de datos.
 *
 * @param {number|string} projectId ID del proyecto.
 * @param {string} newName Nuevo nombre.
 */
export async function renameProject(projectId, newName) {
  try {
    const formData = new FormData();
    formData.set("id", projectId);
    formData.set("project_name", newName);
    formData.set("_token", getCsrfToken());

    const res = await apiRequest("/proyectos/renombrar", {
      method: "POST",
      body: formData
    });
    if (res.status === "success") {
      const target = state.projects.find((p) => Number(p.id) === Number(projectId));
      if (target) target.project_name = newName;
      const inUserPal = state.userPalettes.find((p) => Number(p.id) === Number(projectId));
      if (inUserPal) {
        inUserPal.name = newName;
        saveUserPalettesToStorage();
        renderHeroSeed();
      }
      renderProjectsList();
    } else {
      notifyApp(res.message || "Error al renombrar el proyecto.", "danger");
    }
  } catch (_) {
    notifyApp("Error de conexión al renombrar.", "danger");
  }
}

/**
 * Elimina un proyecto guardado en la base de datos.
 *
 * @param {number|string} projectId ID del proyecto.
 */
export async function deleteProject(projectId) {
  try {
    const formData = new FormData();
    formData.set("id", projectId);
    formData.set("_token", getCsrfToken());

    const res = await apiRequest("/proyectos/eliminar", {
      method: "POST",
      body: formData
    });
    if (res.status === "success") {
      state.projects = state.projects.filter((p) => Number(p.id) !== Number(projectId));

      const removedIdx = state.userPalettes.findIndex((p) => Number(p.id) === Number(projectId));
      if (removedIdx !== -1) {
        state.userPalettes.splice(removedIdx, 1);
        saveUserPalettesToStorage();

        if (state.activeSlot === removedIdx) {
          if (state.userPalettes.length > 0) {
            state.activeSlot = 0;
            state.currentColor = state.userPalettes[0].hex;
          } else {
            state.activeSlot = "default";
            state.currentColor = state.defaultColor;
          }
          syncPickerFromColor(state.currentColor);
        } else if (typeof state.activeSlot === "number" && state.activeSlot > removedIdx) {
          state.activeSlot -= 1;
        }
        renderHarmonies();
      } else {
        renderHeroSeed();
      }

      renderProjectsList();
    } else {
      notifyApp(res.message || "Error al eliminar el proyecto.", "danger");
    }
  } catch (_) {
    notifyApp("Error de conexión al eliminar.", "danger");
  }
}

/**
 * Carga la lista de proyectos guardados del usuario autenticado.
 */
export async function loadUserProjects() {
  if (!state.isLoggedIn) {
    state.projects = [];
    return;
  }

  state.isLoadingProjects = true;
  renderProjectsList();

  try {
    const data = await apiRequest("/proyectos/listar");
    if (data && data.status === "success" && Array.isArray(data.projects)) {
      state.projects = data.projects;

      if (state.userPalettes.length > 0 && state.projects.length > 0) {
        state.userPalettes = state.userPalettes.filter((p) =>
          state.projects.some((proj) => Number(proj.id) === Number(p.id) || (proj.hex_color && p.hex && proj.hex_color.toUpperCase() === p.hex.toUpperCase()))
        );
        saveUserPalettesToStorage();
      }
    }
  } catch (err) {
    console.warn("No se pudieron cargar los proyectos:", err);
  } finally {
    state.isLoadingProjects = false;
    renderProjectsList();
    renderHeroSeed();
  }
}

/**
 * Renderiza la lista de proyectos guardados dentro del modal "Mis Paletas".
 */
export function renderProjectsList() {
  const container = document.getElementById("projectsListContainer");
  if (!container) return;

  if (state.isLoadingProjects) {
    container.innerHTML = `<div class="empty-projects text-center pt30 pb30 flex-column gap10"><p class="textc x18">Cargando tus paletas guardadas...</p></div>`;
    return;
  }

  const query = (state.projectSearch || "").toLowerCase().trim();
  const filteredProjects = (state.projects || []).filter((proj) => {
    if (!query) return true;
    const inName = (proj.project_name || "").toLowerCase().includes(query);
    const inFolder = (proj.folder || "").toLowerCase().includes(query);
    const inTags = Array.isArray(proj.tags) && proj.tags.some((t) => String(t).toLowerCase().includes(query));
    return inName || inFolder || inTags;
  });

  if (filteredProjects.length === 0) {
    container.innerHTML = `
      <div class="empty-projects text-center pt30 pb30 flex-column gap10">
        <p class="textc x18">${state.projects.length === 0 ? "Aún no has guardado ninguna paleta." : "Sin resultados para tu búsqueda."}</p>
        <p class="inactive x16">Escribe el nombre de tu proyecto arriba y haz clic en "Guardar".</p>
      </div>
    `;
    return;
  }

  container.innerHTML = "";

  filteredProjects.forEach((proj) => {
    const seeds = Array.isArray(proj.seeds) && proj.seeds.length > 0 ? proj.seeds : [{ hex: proj.hex_color }];
    const isMultiProject = seeds.length >= 2 || (proj.combine_mode && proj.combine_mode !== "single" && seeds.length >= 2);
    const typeBadgeText = isMultiProject ? `Multi-Semilla · ${seeds.length} seeds` : "Paleta";
    const swatchHtml = seeds.slice(0, 6).map((s) =>
      `<span style="background-color:${s.hex}; flex:1; height:100%;"></span>`
    ).join("");

    const tagsHtml = Array.isArray(proj.tags) && proj.tags.length > 0
      ? `<div class="flex-row gap6 wrap mt4">${proj.tags.slice(0, 4).map((t) => `<span class="project-tag-pill">${escapeHtml(t)}</span>`).join("")}</div>`
      : "";

    const item = document.createElement("div");
    item.className = "project-item back2 border4 br10 p12 flex-row center-between gap14";

    item.innerHTML = `
      <div class="project-info-main flex-row center-start gap14">
        <div class="project-swatch-box br8 flex-row overflow-hidden" style="width: 48px; height: 44px; flex-shrink: 0; box-shadow: 0 2px 8px ${proj.hex_color}66;">${swatchHtml}</div>
        <div class="project-info-text flex-column">
          <div class="flex-row center-start gap8 wrap">
            <span class="project-name-wrap">
              <span class="project-name bold600 texto truncate">${escapeHtml(proj.project_name)}</span>
            </span>
            <button type="button" class="btn-icon-rename" title="Renombrar paleta" data-id="${proj.id}" aria-label="Renombrar">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
            </button>
            <span class="project-folder-pill">${escapeHtml(typeBadgeText)}</span>
            ${proj.folder ? `<span class="project-tag-pill">${escapeHtml(proj.folder)}</span>` : ""}
          </div>
          ${tagsHtml}
        </div>
      </div>
      <div class="project-actions flex-row center-start gap10">
        <button type="button" class="btn-load-palette back6-hover textw bold600 br8 border-none pointer" data-id="${proj.id}">Cargar</button>
        <button type="button" class="btn-delete-palette" data-id="${proj.id}" title="Eliminar paleta" aria-label="Eliminar">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="3 6 5 6 21 6"></polyline>
            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
          </svg>
        </button>
      </div>
    `;

    item.querySelector(".btn-load-palette").addEventListener("click", () => {
      if (proj.variations && Number(proj.variations) >= 6) {
        state.variations = Math.max(6, Math.min(getMaxVariations(), Number(proj.variations)));
      }
      if (proj.color_engine === "oklch" && (isPremiumMode() || can("engine.oklch"))) {
        state.colorEngine = "oklch";
      } else if (proj.color_engine === "hsv") {
        state.colorEngine = "hsv";
      }

      if (isMultiProject) {
        const seedCap = getMaxSeedsLimit();
        state.multi.seeds = seeds.slice(0, seedCap).map((s, idx) => {
          const meta = getSeedRoleMeta(idx);
          return {
            id: `proj-${proj.id}-${idx}`,
            hex: normalizeHex6(s.hex) || normalizeHex6(proj.hex_color) || "#C42127",
            name: meta.name,
            role: meta.role,
            locked: false
          };
        });
        state.multi.activeSeedIndex = 0;
        const projMode = proj.combine_mode;
        if (["roles", "bridge", "cross"].includes(projMode)) {
          state.multi.activeStrategy = (projMode === "cross" && !can("seeds.multi.pro")) ? "roles" : projMode;
        } else {
          state.multi.activeStrategy = resolveAutoCombineMode(state.multi.seeds.length);
        }
        state.multi.viewMode = "composer";
        closeModal("projectsModal");
        setActiveWorkspace("multi-seed");
      } else {
        const singleHex = normalizeHex6(seeds[0]?.hex) || normalizeHex6(proj.hex_color) || state.single.hex;
        state.single.hex = singleHex;
        if (proj.harmony_key && HARMONY_RULES[proj.harmony_key]) {
          state.single.activeHarmony = proj.harmony_key;
        }
        state.single.viewMode = "columns";
        closeModal("projectsModal");
        setActiveWorkspace("palettes");
      }
    });

    const renameBtn = item.querySelector(".btn-icon-rename");
    if (renameBtn) {
      renameBtn.addEventListener("click", () => {
        const nameContainer = item.querySelector(".project-name-wrap");
        if (!nameContainer || nameContainer.querySelector(".rename-inline-input")) return;
        const originalName = proj.project_name;
        nameContainer.innerHTML = `<input type="text" class="rename-inline-input" value="${escapeHtml(originalName)}" maxlength="40" />`;
        const input = nameContainer.querySelector(".rename-inline-input");
        input.focus();
        input.select();

        let isSaved = false;
        const commitRename = async () => {
          if (isSaved) return;
          isSaved = true;
          const newVal = input.value.trim();
          if (newVal && newVal !== originalName) {
            await renameProject(proj.id, newVal);
          } else {
            renderProjectsList();
          }
        };
        input.addEventListener("keydown", (e) => {
          if (e.key === "Enter") { e.preventDefault(); commitRename(); }
          else if (e.key === "Escape") { e.preventDefault(); isSaved = true; renderProjectsList(); }
        });
        input.addEventListener("blur", () => commitRename());
      });
    }

    item.querySelector(".btn-delete-palette").addEventListener("click", () => deleteProject(proj.id));
    container.appendChild(item);
  });
}

// =========================================================================
// CUSTOM COLOR PICKER (2D S×V + HSV + OKLCH + DIRECT PASTE)
// =========================================================================

const pickerState = {
  h: 0,
  s: 1,
  v: 1,
  isOpen: false,
  activeTrigger: null
};

/**
 * Sincroniza la UI del selector de color (cuadro 2D, sliders HSV, sliders OKLCH y entrada de texto).
 */
export function syncPickerUI() {
  const box2d = document.getElementById("customPicker2DBox");
  const cursor2d = document.getElementById("customPicker2DCursor");
  const hueTrack = document.getElementById("customPickerHueTrack");
  const hueHandle = document.getElementById("customPickerHueHandle");
  const satTrack = document.getElementById("customPickerSatTrack");
  const satHandle = document.getElementById("customPickerSatHandle");
  const valTrack = document.getElementById("customPickerValTrack");
  const valHandle = document.getElementById("customPickerValHandle");
  const oklchGroup = document.getElementById("customPickerOklchGroup");
  const oklchLTrack = document.getElementById("customPickerOklchLTrack");
  const oklchLHandle = document.getElementById("customPickerOklchLHandle");
  const oklchCTrack = document.getElementById("customPickerOklchCTrack");
  const oklchCHandle = document.getElementById("customPickerOklchCHandle");
  const previewCircle = document.getElementById("customPickerPreviewCircle");
  const hexInput = document.getElementById("customPickerHexInput");

  if (box2d && cursor2d) {
    const pureHueRgb = hsvNormToRgb(pickerState.h, 1, 1);
    box2d.style.backgroundColor = `rgb(${pureHueRgb.r}, ${pureHueRgb.g}, ${pureHueRgb.b})`;
    cursor2d.style.left = `${pickerState.s * 100}%`;
    cursor2d.style.top = `${(1 - pickerState.v) * 100}%`;
  }

  if (!hueTrack || !hueHandle || !satTrack || !satHandle || !valTrack || !valHandle) return;

  hueHandle.style.left = `${(pickerState.h / 360) * 100}%`;
  hueTrack.setAttribute("aria-valuenow", Math.round(pickerState.h));

  const satPercent = pickerState.s * 100;
  satHandle.style.left = `${satPercent}%`;
  satTrack.setAttribute("aria-valuenow", Math.round(satPercent));
  const rgbSat0 = hsvNormToRgb(pickerState.h, 0, pickerState.v);
  const rgbSat1 = hsvNormToRgb(pickerState.h, 1, pickerState.v);
  satTrack.style.background = `linear-gradient(to right, rgb(${rgbSat0.r}, ${rgbSat0.g}, ${rgbSat0.b}), rgb(${rgbSat1.r}, ${rgbSat1.g}, ${rgbSat1.b}))`;

  const valPercent = pickerState.v * 100;
  valHandle.style.left = `${valPercent}%`;
  valTrack.setAttribute("aria-valuenow", Math.round(valPercent));
  const rgbVal1 = hsvNormToRgb(pickerState.h, pickerState.s, 1);
  valTrack.style.background = `linear-gradient(to right, #000000, rgb(${rgbVal1.r}, ${rgbVal1.g}, ${rgbVal1.b}))`;

  // Sliders OKLCH visibles cuando el motor o el formato es OKLCH
  if (oklchGroup) {
    const showOklch = state.colorEngine === "oklch" || state.colorSystem === "oklch" || can("engine.oklch");
    oklchGroup.style.display = showOklch ? "flex" : "none";
    if (showOklch && oklchLTrack && oklchLHandle && oklchCTrack && oklchCHandle) {
      const lch = hexToOklch(state.currentColor) || { L: 0.55, C: 0.16, h: pickerState.h };
      const lPct = Math.max(0, Math.min(100, lch.L * 100));
      const cPct = Math.max(0, Math.min(100, (lch.C / 0.36) * 100));
      oklchLHandle.style.left = `${lPct}%`;
      oklchCHandle.style.left = `${cPct}%`;
      oklchLTrack.setAttribute("aria-valuenow", String(Math.round(lPct)));
      oklchCTrack.setAttribute("aria-valuenow", String(Math.round(cPct)));
      const maxChromaHex = oklchToHex(lch.L, 0.30, lch.h);
      const minChromaHex = oklchToHex(lch.L, 0, lch.h);
      oklchCTrack.style.background = `linear-gradient(to right, ${minChromaHex}, ${maxChromaHex})`;
    }
  }

  if (previewCircle) {
    previewCircle.style.backgroundColor = state.currentColor;
  }

  if (hexInput && document.activeElement !== hexInput) {
    hexInput.value = state.currentColor;
  }
}

/**
 * Sincroniza el estado del picker desde un código HEX.
 *
 * @param {string} hex Código HEX.
 */
export function syncPickerFromColor(hex) {
  const rgb = hexToRgb(hex);
  if (!rgb) return;
  const hsv = rgbToHsvNorm(rgb.r, rgb.g, rgb.b);
  pickerState.h = hsv.h;
  pickerState.s = hsv.s;
  pickerState.v = hsv.v;
  syncPickerUI();
}

/**
 * Posiciona el selector de color directamente debajo de la semilla (o disparador)
 * correspondiente, manteniéndolo dentro de los límites horizontales visibles
 * (viewport y drawer lateral en tablet) y apuntando con el indicador hacia la semilla.
 *
 * @param {HTMLElement} triggerEl Elemento disparador.
 * @param {Object} [options={}] Opciones de posicionamiento.
 * @param {boolean} [options.scrollIntoView=false] Ajustar scroll suavemente si queda cortado abajo.
 */
export function positionColorPicker(triggerEl, options = {}) {
  const popover = document.getElementById("coloristiaPickerPopover");
  if (!popover || !triggerEl) return;

  // Monta el popover directamente en document.body (position: fixed) para que ningún
  // contenedor padre (drawer, sidebar, hero-seed-container) con overflow lo recorte jamás.
  if (popover.parentElement !== document.body) {
    document.body.appendChild(popover);
  }

  const isSeedTrigger =
    triggerEl.id === "heroColorSwatch" ||
    triggerEl.id === "heroColorLabel" ||
    Boolean(triggerEl.closest(".hero-seed-item"));

  const anchorEl = isSeedTrigger
    ? (
        (triggerEl.isConnected && triggerEl.closest(".hero-seed-item")) ||
        document.querySelector(".hero-seed-item.is-active-seed") ||
        document.getElementById("heroDefaultSeedItem") ||
        triggerEl
      )
    : triggerEl;

  if (!anchorEl || !document.body.contains(anchorEl)) {
    closeColorPicker();
    return;
  }

  const VIEWPORT_MARGIN = 12;
  const GAP_Y = 10;
  const anchorRect = anchorEl.getBoundingClientRect();

  // Si al hacer scroll la semilla salió por completo del viewport, cierra limpio
  if (!options.scrollIntoView && (anchorRect.bottom < -24 || anchorRect.top > window.innerHeight + 24)) {
    closeColorPicker();
    return;
  }

  const availableWidth = Math.max(240, window.innerWidth - VIEWPORT_MARGIN * 2);
  popover.style.maxWidth = `${Math.min(308, availableWidth)}px`;

  const popoverWidth = popover.offsetWidth || Math.min(308, availableWidth);
  const popoverHeight = popover.offsetHeight || 390;

  // Siempre ubicado directamente debajo de su semilla / disparador
  const topViewport = Math.round(anchorRect.bottom + GAP_Y);
  const anchorCenterX = anchorRect.left + anchorRect.width / 2;
  const desiredLeftViewport = anchorCenterX - popoverWidth / 2;
  const clampedLeftViewport = Math.max(
    VIEWPORT_MARGIN,
    Math.min(desiredLeftViewport, window.innerWidth - VIEWPORT_MARGIN - popoverWidth)
  );
  const arrowX = Math.round(Math.max(22, Math.min(popoverWidth - 22, anchorCenterX - clampedLeftViewport)));

  popover.style.top = `${topViewport}px`;
  popover.style.left = `${Math.round(clampedLeftViewport)}px`;
  popover.style.right = "auto";
  popover.style.bottom = "auto";
  popover.style.transform = "";
  popover.style.setProperty("--picker-arrow-x", `${arrowX}px`);

  // Si queda parcialmente debajo del borde inferior del viewport, desplaza suavemente
  // para mantenerlo siempre debajo de la semilla y 100% visible sin recortes.
  if (options.scrollIntoView) {
    const popoverBottomViewport = topViewport + popoverHeight;
    const overflowBottom = popoverBottomViewport - (window.innerHeight - 16);
    if (overflowBottom > 4) {
      const sidebarDrawer = anchorEl.closest(".studio-sidebar.fme-drawer");
      const isScrollableDrawer =
        sidebarDrawer &&
        window.getComputedStyle(sidebarDrawer).overflowY !== "visible" &&
        sidebarDrawer.scrollHeight > sidebarDrawer.clientHeight + 4;

      if (isScrollableDrawer) {
        const sbRect = sidebarDrawer.getBoundingClientRect();
        const maxSafeDown = Math.max(0, anchorRect.top - (sbRect.top + 16));
        const deltaY = Math.min(overflowBottom, maxSafeDown);
        if (deltaY > 4) {
          sidebarDrawer.scrollBy({ top: Math.round(deltaY), behavior: "smooth" });
        }
      } else {
        const maxSafeDown = Math.max(0, anchorRect.top - 72);
        const deltaY = Math.min(overflowBottom, maxSafeDown);
        if (deltaY > 4) {
          window.scrollBy({ top: Math.round(deltaY), behavior: "smooth" });
        }
      }
    }
  }
}

/**
 * Recalcula la posición del selector si actualmente está abierto.
 */
export function repositionOpenColorPicker() {
  if (!pickerState.isOpen) return;
  let trigger = pickerState.activeTrigger;
  if (!trigger || !trigger.isConnected) {
    trigger = document.querySelector(".hero-seed-item.is-active-seed .hero-color-circle") ||
      document.getElementById("heroColorSwatch");
    pickerState.activeTrigger = trigger || null;
  }
  if (!trigger) {
    closeColorPicker();
    return;
  }
  positionColorPicker(trigger, { scrollIntoView: false });
}

/**
 * Abre el selector de color anclado a un disparador.
 *
 * @param {HTMLElement} triggerEl Elemento disparador.
 */
export function openColorPicker(triggerEl) {
  const popover = document.getElementById("coloristiaPickerPopover");
  if (!popover) return;

  closeGradientEditor();
  pickerState.activeTrigger = triggerEl;
  pickerState.isOpen = true;

  syncPickerFromColor(state.currentColor);
  popover.style.display = "flex";
  popover.setAttribute("aria-hidden", "false");
  positionColorPicker(triggerEl, { scrollIntoView: true });
}

/**
 * Cierra el selector de color.
 */
export function closeColorPicker() {
  const popover = document.getElementById("coloristiaPickerPopover");
  if (popover) {
    popover.style.display = "none";
    popover.setAttribute("aria-hidden", "true");
  }
  pickerState.isOpen = false;
  pickerState.activeTrigger = null;
}

/**
 * Alterna la visibilidad del selector de color.
 *
 * @param {HTMLElement} triggerEl Elemento disparador.
 */
export function toggleColorPicker(triggerEl) {
  const prevSeed = pickerState.activeTrigger?.closest?.(".hero-seed-item");
  const nextSeed = triggerEl?.closest?.(".hero-seed-item");
  const isSameTrigger =
    pickerState.activeTrigger === triggerEl ||
    Boolean(prevSeed && nextSeed && prevSeed === nextSeed);

  if (pickerState.isOpen && isSameTrigger) {
    closeColorPicker();
  } else {
    openColorPicker(triggerEl);
  }
}

/**
 * Inicializa eventos táctiles, ratón y teclado para el selector de color 2D + HSV + OKLCH.
 */
function initCustomPickerEvents() {
  const box2d = document.getElementById("customPicker2DBox");
  const hueTrack = document.getElementById("customPickerHueTrack");
  const satTrack = document.getElementById("customPickerSatTrack");
  const valTrack = document.getElementById("customPickerValTrack");
  const oklchLTrack = document.getElementById("customPickerOklchLTrack");
  const oklchCTrack = document.getElementById("customPickerOklchCTrack");
  const hexInput = document.getElementById("customPickerHexInput");
  const acceptBtn = document.getElementById("customPickerAcceptBtn");

  if (!hueTrack || !satTrack || !valTrack) return;

  const updateSeedFromPicker = (skipHistory = true) => {
    const rgb = hsvNormToRgb(pickerState.h, pickerState.s, pickerState.v);
    const hex = rgbToHex(rgb.r, rgb.g, rgb.b);
    syncPickerUI();
    scheduleLiveSeedColor(hex, false, !skipHistory);
  };

  // Interacción 2D S×V
  if (box2d) {
    let dragging2d = false;
    const apply2d = (clientX, clientY, commitHistory = false) => {
      const rect = box2d.getBoundingClientRect();
      if (rect.width <= 0 || rect.height <= 0) return;
      const rx = Math.max(0, Math.min(1, (clientX - rect.left) / rect.width));
      const ry = Math.max(0, Math.min(1, (clientY - rect.top) / rect.height));
      pickerState.s = rx;
      pickerState.v = 1 - ry;
      updateSeedFromPicker(!commitHistory);
    };

    box2d.addEventListener("pointerdown", (e) => {
      dragging2d = true;
      if (box2d.setPointerCapture) {
        try { box2d.setPointerCapture(e.pointerId); } catch (_) {}
      }
      apply2d(e.clientX, e.clientY, false);
      e.preventDefault();
    });
    box2d.addEventListener("pointermove", (e) => {
      if (!dragging2d) return;
      apply2d(e.clientX, e.clientY, false);
      e.preventDefault();
    });
    const end2d = (e) => {
      if (!dragging2d) return;
      dragging2d = false;
      apply2d(e.clientX, e.clientY, true);
    };
    box2d.addEventListener("pointerup", end2d);
    box2d.addEventListener("pointercancel", () => { dragging2d = false; });
  }

  const setupSliderInteraction = (trackElem, onRatioChange) => {
    let isDragging = false;
    let activePointerId = null;

    const calculateRatio = (clientX) => {
      const rect = trackElem.getBoundingClientRect();
      if (rect.width <= 0) return 0;
      return Math.max(0, Math.min(1, (clientX - rect.left) / rect.width));
    };

    trackElem.addEventListener("pointerdown", (e) => {
      if (e.button !== undefined && e.button !== 0) return;
      isDragging = true;
      activePointerId = e.pointerId;
      if (trackElem.setPointerCapture) {
        try { trackElem.setPointerCapture(e.pointerId); } catch (_) {}
      }
      onRatioChange(calculateRatio(e.clientX), false);
      e.preventDefault();
    });

    trackElem.addEventListener("pointermove", (e) => {
      if (!isDragging || (activePointerId !== null && e.pointerId !== activePointerId)) return;
      onRatioChange(calculateRatio(e.clientX), false);
      e.preventDefault();
    });

    const stopPointer = (e) => {
      if (!isDragging) return;
      isDragging = false;
      onRatioChange(calculateRatio(e.clientX), true);
      activePointerId = null;
    };
    trackElem.addEventListener("pointerup", stopPointer);
    trackElem.addEventListener("pointercancel", () => { isDragging = false; activePointerId = null; });

    trackElem.addEventListener("keydown", (e) => {
      if (!["ArrowLeft", "ArrowRight", "ArrowUp", "ArrowDown", "Home", "End"].includes(e.key)) return;
      e.preventDefault();
      const min = Number(trackElem.getAttribute("aria-valuemin") || 0);
      const max = Number(trackElem.getAttribute("aria-valuemax") || 100);
      const now = Number(trackElem.getAttribute("aria-valuenow") || 0);
      const span = Math.max(1, max - min);
      const step = e.shiftKey ? 0.1 : 0.02;
      let ratio = (now - min) / span;
      if (e.key === "ArrowRight" || e.key === "ArrowUp") ratio = Math.min(1, ratio + step);
      else if (e.key === "ArrowLeft" || e.key === "ArrowDown") ratio = Math.max(0, ratio - step);
      else if (e.key === "Home") ratio = 0;
      else if (e.key === "End") ratio = 1;
      onRatioChange(ratio, true);
    });
  };

  setupSliderInteraction(hueTrack, (ratio, commit) => {
    pickerState.h = normHue(ratio * 360);
    updateSeedFromPicker(!commit);
  });
  setupSliderInteraction(satTrack, (ratio, commit) => {
    pickerState.s = ratio;
    updateSeedFromPicker(!commit);
  });
  setupSliderInteraction(valTrack, (ratio, commit) => {
    pickerState.v = ratio;
    updateSeedFromPicker(!commit);
  });

  if (oklchLTrack) {
    setupSliderInteraction(oklchLTrack, (ratio, commit) => {
      const lch = hexToOklch(state.currentColor) || { L: 0.55, C: 0.16, h: pickerState.h };
      const hex = oklchToHex(Math.max(0.05, Math.min(0.98, ratio)), lch.C, lch.h);
      scheduleLiveSeedColor(hex, true, commit);
    });
  }
  if (oklchCTrack) {
    setupSliderInteraction(oklchCTrack, (ratio, commit) => {
      const lch = hexToOklch(state.currentColor) || { L: 0.55, C: 0.16, h: pickerState.h };
      const hex = oklchToHex(lch.L, ratio * 0.36, lch.h);
      scheduleLiveSeedColor(hex, true, commit);
    });
  }

  // Entrada libre: acepta #HEX, rgb(), hsl(), hsv(), oklch()
  if (hexInput) {
    hexInput.addEventListener("input", (e) => {
      const parsedHex = parseAnyColorInput(e.target.value);
      if (parsedHex) {
        setSeedColor(parsedHex, false);
        const rgb = hexToRgb(parsedHex);
        const hsv = rgbToHsvNorm(rgb.r, rgb.g, rgb.b);
        pickerState.h = hsv.h;
        pickerState.s = hsv.s;
        pickerState.v = hsv.v;
        syncPickerUI();
      }
    });
  }

  if (acceptBtn) {
    acceptBtn.addEventListener("click", () => {
      pushHistory();
      closeColorPicker();
    });
  }

  document.addEventListener("pointerdown", (e) => {
    const popover = document.getElementById("coloristiaPickerPopover");
    if (!popover || popover.style.display === "none") return;
    if (popover.contains(e.target)) return;
    if (
      e.target.closest(".hero-seed-item") ||
      e.target.closest("#quickColorTrigger") ||
      e.target.closest("#mobileQuickSeedBtn")
    ) {
      return;
    }
    closeColorPicker();
  });

  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") closeColorPicker();
  });

  let pickerResizeRaf = 0;
  const schedulePickerReposition = () => {
    if (!pickerState.isOpen || pickerResizeRaf) return;
    pickerResizeRaf = requestAnimationFrame(() => {
      pickerResizeRaf = 0;
      repositionOpenColorPicker();
    });
  };
  window.addEventListener("resize", schedulePickerReposition, { passive: true });
  window.addEventListener("scroll", schedulePickerReposition, { passive: true });
  window.addEventListener("orientationchange", schedulePickerReposition, { passive: true });
  document.getElementById("studioSidebar")?.addEventListener("scroll", schedulePickerReposition, { passive: true });
}

/**
 * Función principal de arranque de Coloristia.
 */
export function initColoristia() {
  if (window.__coloristiaInitialized) return;
  window.__coloristiaInitialized = true;
  syncCsrfFields();

  // Migrar preferencia legada 'coloristia-theme' -> 'fme-theme' (clave sincrónica anti-FOUC del framework)
  try {
    const legacyTheme = localStorage.getItem("coloristia-theme");
    if (legacyTheme === "light" || legacyTheme === "dark") {
      if (!localStorage.getItem("fme-theme")) {
        localStorage.setItem("fme-theme", legacyTheme);
        if (legacyTheme === "dark") {
          document.documentElement.setAttribute("data-theme", "dark");
        } else {
          document.documentElement.removeAttribute("data-theme");
        }
        document.querySelectorAll(".dark-mode-toggle").forEach((btn) => {
          btn.querySelector(".dm-icon-light")?.classList.toggle("hidden", legacyTheme === "dark");
          btn.querySelector(".dm-icon-dark")?.classList.toggle("hidden", legacyTheme !== "dark");
        });
      }
      localStorage.removeItem("coloristia-theme");
    }
  } catch (_) {}

  // 1. Hidratar capacidades, roles y preferencias inyectadas por servidor
  hydrateCapabilitiesFromDom();

  // 2. Variaciones guardadas en localStorage
  const maxVar = getMaxVariations();
  try {
    const savedVars = localStorage.getItem("coloristia_variations");
    if (savedVars) {
      const parsed = parseInt(savedVars, 10);
      if (!isNaN(parsed) && parsed >= 6 && parsed <= maxVar) {
        state.variations = parsed;
      }
    }
  } catch (_) {}

  // 3. Semilla aleatoria inicial, sobrescrita por workspace local o URL compartible
  const defaultHex = getRandomVibrantHex();
  state.single.hex = defaultHex;
  const initAnchors = extractHarmonyAnchorHexes(defaultHex, "triad", state.colorEngine, 2);
  state.multi.seeds = initAnchors.map((h, idx) => {
    const meta = getSeedRoleMeta(idx);
    return { id: `seed-${meta.role}`, hex: h, name: meta.name, role: meta.role, locked: false };
  });
  state.activeWorkspace = "palettes";

  loadUserPalettesFromStorage();
  const hydratedUrl = hydrateStateFromUrl();
  if (!hydratedUrl) {
    loadWorkspaceFromStorage();
    // Regla de producto (Opción 1): si no viene ?ws=multi en la URL, arranca en Estudio de Paletas
    state.activeWorkspace = "palettes";
  }

  syncWorkspaceMirrors();
  syncVariationsStepper();

  if (state.isLoggedIn) {
    loadUserProjects();
  } else {
    state.projects = [];
    state.userPalettes = [];
    saveUserPalettesToStorage();
  }

  initCustomPickerEvents();

  // Selector de sistema de color
  const systemSelect = document.getElementById("colorSystemSelect");
  if (systemSelect) {
    systemSelect.value = state.colorSystem;
    systemSelect.addEventListener("change", (e) => changeColorSystem(e.target.value));
  }

  // Selector de motor cromático (HSV / OKLCH)
  const engineSelect = document.getElementById("colorEngineSelect");
  if (engineSelect) {
    engineSelect.value = state.colorEngine;
    engineSelect.addEventListener("change", (e) => changeColorEngine(e.target.value));
  }

  // Stepper nativo de variaciones (stepperInput.js)
  const variationInput = document.getElementById("variationCountInput");
  if (variationInput) {
    const handleVariationEvent = (e) => {
      const val = Number.parseInt(e.target.value, 10);
      if (Number.isFinite(val)) {
        setVariationsCount(val);
      }
    };
    variationInput.addEventListener("input", handleVariationEvent);
    variationInput.addEventListener("change", handleVariationEvent);
  }

  // Deshacer / Rehacer y Compartir URL
  const undoBtn = document.getElementById("undoColorBtn");
  const redoBtn = document.getElementById("redoColorBtn");
  const shareUrlBtn = document.getElementById("shareUrlBtn");
  if (undoBtn) {
    undoBtn.addEventListener("click", () => {
      if (undoColor()) {
        syncPickerFromColor(state.currentColor);
        renderHarmonies({ skipHistory: true });
      }
    });
  }
  if (redoBtn) {
    redoBtn.addEventListener("click", () => {
      if (redoColor()) {
        syncPickerFromColor(state.currentColor);
        renderHarmonies({ skipHistory: true });
      }
    });
  }
  if (shareUrlBtn) {
    shareUrlBtn.addEventListener("click", () => copyShareUrl());
  }

  const quickTrigger = document.getElementById("quickColorTrigger");
  if (quickTrigger) {
    quickTrigger.addEventListener("click", () => toggleColorPicker(quickTrigger));
  }

  // Eventos del panel central de semillas
  const seedsTrack = document.getElementById("heroSeedsTrack");
  if (seedsTrack) {
    seedsTrack.addEventListener("click", (e) => {
      if (typeof handleMultiSeedClick === "function" && handleMultiSeedClick(e)) {
        return;
      }

      const dismissBtn = e.target.closest('[data-action="dismiss-user"]');
      if (dismissBtn) {
        e.stopPropagation();
        const idx = Number(dismissBtn.dataset.index);
        if (idx >= 0 && idx < state.userPalettes.length) {
          closeColorPicker();
          state.userPalettes.splice(idx, 1);
          saveUserPalettesToStorage();
          if (state.activeSlot === idx) {
            if (state.userPalettes.length > 0) {
              state.activeSlot = 0;
              state.currentColor = state.userPalettes[0].hex;
            } else {
              state.activeSlot = "default";
              state.currentColor = state.defaultColor;
            }
            syncPickerFromColor(state.currentColor);
          } else if (typeof state.activeSlot === "number" && state.activeSlot > idx) {
            state.activeSlot -= 1;
          }
          renderHarmonies();
          renderProjectsList();
        }
        return;
      }

      const activateUserBtn = e.target.closest('[data-action="activate-user"]');
      if (activateUserBtn) {
        e.stopPropagation();
        const idx = Number(activateUserBtn.dataset.index);
        if (idx >= 0 && idx < state.userPalettes.length) {
          const pal = state.userPalettes[idx];
          if (state.activeSlot !== idx) {
            closeColorPicker();
            state.activeSlot = idx;
            state.currentColor = pal.hex;
            syncPickerFromColor(state.currentColor);
            renderHarmonies();
          }
        }
        return;
      }

      const circleUser = e.target.closest('[data-action="circle-user"]');
      if (circleUser) {
        e.stopPropagation();
        const idx = Number(circleUser.dataset.index);
        if (idx >= 0 && idx < state.userPalettes.length) {
          const pal = state.userPalettes[idx];
          if (state.activeSlot !== idx) {
            closeColorPicker();
            state.activeSlot = idx;
            state.currentColor = pal.hex;
            syncPickerFromColor(state.currentColor);
            renderHarmonies();
          } else {
            toggleColorPicker(circleUser);
          }
        }
        return;
      }

      const activateDefault = e.target.closest('[data-action="activate-default"]');
      if (activateDefault) {
        e.stopPropagation();
        if (state.activeSlot !== "default") {
          closeColorPicker();
          state.activeSlot = "default";
          state.currentColor = state.defaultColor;
          syncPickerFromColor(state.currentColor);
          renderHarmonies();
        }
        return;
      }

      const circleDefault = e.target.closest('[data-action="circle-default"]');
      if (circleDefault) {
        e.stopPropagation();
        if (state.activeSlot !== "default") {
          closeColorPicker();
          state.activeSlot = "default";
          state.currentColor = state.defaultColor;
          syncPickerFromColor(state.currentColor);
          renderHarmonies();
        } else {
          toggleColorPicker(circleDefault);
        }
      }
    });
  }

  const clearPinnedBtn = document.getElementById("clearPinnedBtn");
  if (clearPinnedBtn) {
    clearPinnedBtn.addEventListener("click", () => {
      closeColorPicker();
      state.userPalettes = [];
      state.activeSlot = "default";
      saveUserPalettesToStorage();
      state.currentColor = state.defaultColor;
      syncPickerFromColor(state.currentColor);
      renderHarmonies();
      renderProjectsList();
    });
  }

  const randomBtn = document.getElementById("randomColorBtn");
  if (randomBtn) {
    randomBtn.addEventListener("click", () => {
      randomBtn.classList.add("btn-pressed-anim");
      setTimeout(() => randomBtn.classList.remove("btn-pressed-anim"), 250);
      generateRandomColor();
    });
  }

  // Atajos de teclado: Espacio (aleatorio), Ctrl+Z (deshacer), Ctrl+Y / Ctrl+Shift+Z (rehacer)
  window.addEventListener("keydown", (e) => {
    const activeEl = document.activeElement;
    const tag = activeEl ? activeEl.tagName.toLowerCase() : "";
    const isInput = tag === "input" || tag === "textarea" || tag === "select" || activeEl?.isContentEditable;
    const anyModalOpen = document.querySelector(".modal.is-active");

    if ((e.ctrlKey || e.metaKey) && !isInput) {
      const keyLower = e.key.toLowerCase();
      if (keyLower === "z" && !e.shiftKey) {
        e.preventDefault();
        if (undoColor()) {
          syncPickerFromColor(state.currentColor);
          renderHarmonies({ skipHistory: true });
        }
        return;
      }
      if (keyLower === "y" || (keyLower === "z" && e.shiftKey)) {
        e.preventDefault();
        if (redoColor()) {
          syncPickerFromColor(state.currentColor);
          renderHarmonies({ skipHistory: true });
        }
        return;
      }
    }

    if ((e.code === "Space" || e.key === " ") && !isInput && !anyModalOpen) {
      e.preventDefault();
      if (randomBtn) {
        randomBtn.classList.add("btn-pressed-anim");
        setTimeout(() => randomBtn.classList.remove("btn-pressed-anim"), 250);
      }
      generateRandomColor();
    }
  });

  // Exportación contextual por estudio activo (delegada al módulo colorExporters)
  if (typeof initExportersControls === "function") initExportersControls();

  // Guardar proyecto
  const saveBtn = document.getElementById("saveProjectBtn");
  if (saveBtn) saveBtn.addEventListener("click", () => saveCurrentProject());

  // Conmutador superior de estudios (Estudio de Paletas vs Estudio Multi-Semilla)
  document.querySelectorAll("[data-switch-workspace]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const targetWs = btn.dataset.switchWorkspace;
      if (targetWs && targetWs !== state.activeWorkspace) {
        setActiveWorkspace(targetWs);
      }
    });
  });

  // Botón puente bidireccional en HeroSeed
  const bridgeBtn = document.getElementById("workspaceBridgeBtn");
  if (bridgeBtn) {
    bridgeBtn.addEventListener("click", () => {
      if (state.activeWorkspace === "multi-seed") {
        exploreSeedInPalettes();
      } else {
        transferHarmonyToMultiSeed();
      }
    });
  }

  // Selector de Armonía Activa (Estudio de Paletas)
  const activeHarmonySelect = document.getElementById("activeHarmonySelect");
  if (activeHarmonySelect) {
    activeHarmonySelect.value = state.single.activeHarmony;
    activeHarmonySelect.addEventListener("change", (e) => {
      setActiveHarmonyKey(e.target.value);
    });
  }

  // Selector de Estrategia Activa (Estudio Multi-Semilla)
  const activeMultiStrategySelect = document.getElementById("activeMultiStrategySelect");
  if (activeMultiStrategySelect) {
    activeMultiStrategySelect.value = state.multi.activeStrategy;
    activeMultiStrategySelect.addEventListener("change", (e) => {
      if (typeof setActiveMultiStrategy === "function") {
        setActiveMultiStrategy(e.target.value);
      }
    });
  }

  // Filtros de armonía (visible solo en vista Columnas de Estudio de Paletas)
  const filterHarmoniesSelect = document.getElementById("harmoniesFilterSelect");
  if (filterHarmoniesSelect) {
    filterHarmoniesSelect.value = state.single.selectedHarmonyFilter;
    filterHarmoniesSelect.addEventListener("change", (e) => {
      state.single.selectedHarmonyFilter = e.target.value;
      state.selectedHarmonyFilter = e.target.value;
      renderHarmonies({ skipHistory: true });
    });
  }

  const mobileHarmonySelect = document.getElementById("mobileHarmonySelect");
  const textColorHarmonySelect = document.getElementById("textColorHarmonySelect");

  if (mobileHarmonySelect) {
    mobileHarmonySelect.value = state.single.activeHarmony;
    mobileHarmonySelect.addEventListener("change", (e) => {
      setActiveHarmonyKey(e.target.value);
    });
  }

  if (textColorHarmonySelect) {
    textColorHarmonySelect.value = state.single.activeHarmony;
    textColorHarmonySelect.addEventListener("change", (e) => {
      setActiveHarmonyKey(e.target.value);
    });
  }

  [
    "copyLightBodyBtn",
    "copyDarkTextBtn",
    "copyLightSecondaryTextBtn",
    "copyDarkBodyBtn",
    "copyLightTextBtn",
    "copyDarkSecondaryTextBtn"
  ].forEach((btnId) => {
    const btn = document.getElementById(btnId);
    if (!btn) return;
    btn.addEventListener("click", () => {
      const color = btn.dataset.color;
      if (!color) return;
      copyColorText(color);
      btn.classList.add("is-copied");
      const hint = btn.querySelector(".copy-hint");
      if (hint) hint.textContent = "¡Copiado!";
      clearTimeout(btn._copyResetTimer);
      btn._copyResetTimer = setTimeout(() => {
        btn.classList.remove("is-copied");
        if (hint) hint.textContent = "Copiar";
      }, 1000);
    });
  });

  const harmoniesGridElem = document.getElementById("harmoniesGrid");
  if (harmoniesGridElem) {
    harmoniesGridElem.addEventListener("click", (e) => {
      const col = e.target.closest(".harmony-column");
      if (!col || e.target.closest(".color-card")) return;
      const key = col.dataset.harmonyKey;
      if (key) {
        setActiveHarmonyKey(key);
      }
    });
  }

  const openProjectsBtn = document.getElementById("openProjectsModalBtn");
  if (openProjectsBtn) {
    openProjectsBtn.addEventListener("click", () => {
      openModal("projectsModal");
      if (state.isLoggedIn) loadUserProjects();
    });
  }

  const projectSearchInput = document.getElementById("projectSearchInput");
  if (projectSearchInput) {
    projectSearchInput.addEventListener("input", (e) => {
      state.projectSearch = e.target.value;
      renderProjectsList();
    });
  }

  const openLoginBtn = document.getElementById("openLoginModalBtn");
  const openRegisterBtn = document.getElementById("openRegisterModalBtn");
  if (openLoginBtn) openLoginBtn.addEventListener("click", () => openModal("loginModal"));
  if (openRegisterBtn) openRegisterBtn.addEventListener("click", () => openModal("registerModal"));

  const switchRegisterBtn = document.getElementById("switchToRegisterBtn");
  const switchLoginBtn = document.getElementById("switchToLoginBtn");
  if (switchRegisterBtn) switchRegisterBtn.addEventListener("click", () => { closeModal("loginModal"); openModal("registerModal"); });
  if (switchLoginBtn) switchLoginBtn.addEventListener("click", () => { closeModal("registerModal"); openModal("loginModal"); });

  document.querySelectorAll("[data-close-modal]").forEach((el) => {
    el.addEventListener("click", () => closeModal(el.getAttribute("data-close-modal")));
  });

  const loginForm = document.getElementById("loginForm");
  if (loginForm) {
    loginForm.addEventListener("submit", async (e) => {
      e.preventDefault();
      const formData = new FormData(loginForm);
      formData.set("_token", getCsrfToken());
      try {
        const res = await apiRequest("/autenticacion/ingresar", { method: "POST", body: formData });
        if (res.status === "success") {
          window.location.reload();
        } else {
          notifyApp(res.message || "Credenciales incorrectas.", "danger");
        }
      } catch (_) {
        notifyApp("Error de conexión al iniciar sesión.", "danger");
      }
    });
  }

  const registerForm = document.getElementById("registerForm");
  if (registerForm) {
    registerForm.addEventListener("submit", async (e) => {
      e.preventDefault();
      const formData = new FormData(registerForm);
      formData.set("_token", getCsrfToken());
      try {
        const res = await apiRequest("/autenticacion/registro", { method: "POST", body: formData });
        if (res.status === "success") {
          window.location.reload();
        } else {
          notifyApp(res.message || "Error al registrarse.", "danger");
        }
      } catch (_) {
        notifyApp("Error de conexión al registrar.", "danger");
      }
    });
  }

  // Inicializar módulos de fases 3-6 si existen
  if (typeof initMultiSeedControls === "function") initMultiSeedControls();
  if (typeof initViewModesControls === "function") initViewModesControls();
  if (typeof initImageExtractorControls === "function") initImageExtractorControls();
  if (typeof initStudioModeAndCuratedControls === "function") initStudioModeAndCuratedControls();

  // Botones teaser Pro
  document.querySelectorAll("[data-open-pro-teaser]").forEach((btn) => {
    btn.addEventListener("click", () => {
      if (typeof openPremiumTeaserModal === "function") {
        openPremiumTeaserModal(btn.dataset.openProTeaser || "Estudio Pro");
      }
    });
  });

  // Inicializar plugins del framework (floatingScroll global; modales se adjuntan bajo demanda en openModal)
  if (!window.__floatingScrollInstance) {
    if (typeof window.floatingScroll === "function") {
      try { window.floatingScroll(6, "color5", ""); } catch (_) {}
    } else if (typeof window.FloatingScroll === "function") {
      try { new window.FloatingScroll(6, "color5", ""); } catch (_) {}
    }
  }

  if (!window.__fmeModalBound && typeof window.modal === "function") {
    try { window.modal(); } catch (_) {}
  }
  if (!window.__fmeAccordionBound && typeof accordion === "function") {
    try { accordion(); } catch (_) {}
  }
  if (typeof drawer === "function") {
    try {
      window.__fmeDrawerController = drawer();
    } catch (_) {}
  }
  syncResponsiveDrawerA11y();
  if (typeof tooltip === "function") {
    try { tooltip(); } catch (_) {}
  }
  if (!window.__fmeSidebarBound && typeof sidebar === "function") {
    try { sidebar(); } catch (_) {}
  }

  // Botón CTA de iniciar sesión dentro del modal Mis Paletas (sin handler inline)
  const projectsLoginCta = document.getElementById("projectsLoginCtaBtn");
  if (projectsLoginCta) {
    projectsLoginCta.addEventListener("click", () => {
      closeModal("projectsModal");
      openModal("loginModal");
    });
  }

  // Cerrar cualquier modal activo al pulsar Escape
  document.addEventListener("keydown", (ev) => {
    if (ev.key !== "Escape") return;
    const activeModals = document.querySelectorAll(".modal.is-active");
    if (activeModals.length > 0) {
      const topModal = activeModals[activeModals.length - 1];
      if (topModal?.id) closeModal(topModal.id);
    }
  });

  // Disparador rápido de semilla en móvil (abre el color picker anclado al chip superior)
  const mobileQuickSeedBtn = document.getElementById("mobileQuickSeedBtn");
  if (mobileQuickSeedBtn) {
    mobileQuickSeedBtn.addEventListener("click", () => toggleColorPicker(mobileQuickSeedBtn));
  }

  // Acciones táctiles de la barra inferior móvil y del bottom-sheet de ajustes
  document.querySelectorAll("[data-mobile-trigger]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const action = btn.dataset.mobileTrigger;
      const targetMap = {
        random: "randomColorBtn",
        undo: "undoColorBtn",
        export: "openExportModalBtn",
        projects: "openProjectsModalBtn",
        image: "openImageExtractorBtn",
        curated: "openCuratedGalleryBtn"
      };
      const targetId = targetMap[action];
      if (!targetId) return;
      const targetEl = document.getElementById(targetId);
      if (targetEl && !targetEl.disabled) {
        targetEl.click();
      }
    });
  });

  // Sincronización estricta de floatingScroll en drawers (.fme-drawer):
  // - Al iniciar el cierre (pérdida de .is-open, clic en cierre/backdrop o Escape): oculta la pista en 0ms
  // - Al abrir (.is-open): espera el fin de la transición de entrada para posicionar la pista sin saltos
  const drawerScrollTimers = new WeakMap();
  const hideDrawerFloatingScrollNow = (drawerEl) => {
    if (!drawerEl) return;
    const prevTimer = drawerScrollTimers.get(drawerEl);
    if (prevTimer) {
      clearTimeout(prevTimer);
      drawerScrollTimers.delete(drawerEl);
    }
    delete drawerEl.dataset.drawerScrollReady;
    syncFloatingScrollBoxVisibility(drawerEl, true);
  };

  const revealDrawerFloatingScrollWhenSettled = (drawerEl) => {
    if (!drawerEl) return;
    const prevTimer = drawerScrollTimers.get(drawerEl);
    if (prevTimer) clearTimeout(prevTimer);
    delete drawerEl.dataset.drawerScrollReady;
    syncFloatingScrollBoxVisibility(drawerEl, true);

    const finalizeReveal = () => {
      const t = drawerScrollTimers.get(drawerEl);
      if (t) {
        clearTimeout(t);
        drawerScrollTimers.delete(drawerEl);
      }
      if (!drawerEl.classList.contains("is-open") || drawerEl.classList.contains("hidden")) {
        syncFloatingScrollBoxVisibility(drawerEl, true);
        return;
      }
      drawerEl.dataset.drawerScrollReady = "1";
      refreshFloatingScrolls(drawerEl);
    };

    const reducedMotion = typeof window.matchMedia === "function"
      && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    if (reducedMotion) {
      finalizeReveal();
      return;
    }

    const onEnd = (ev) => {
      if (ev.target !== drawerEl || ev.propertyName !== "transform") return;
      drawerEl.removeEventListener("transitionend", onEnd);
      finalizeReveal();
    };
    drawerEl.addEventListener("transitionend", onEnd);
    const fallbackTimer = setTimeout(() => {
      drawerEl.removeEventListener("transitionend", onEnd);
      finalizeReveal();
    }, 280);
    drawerScrollTimers.set(drawerEl, fallbackTimer);
  };

  const managedDrawers = Array.from(document.querySelectorAll(".fme-drawer[data-drawer]"));
  managedDrawers.forEach((drawerEl) => {
    hideDrawerFloatingScrollNow(drawerEl);
    if (typeof MutationObserver !== "undefined") {
      let wasOpen = drawerEl.classList.contains("is-open");
      const drawerStateObs = new MutationObserver(() => {
        const isOpenNow = drawerEl.classList.contains("is-open") && !drawerEl.classList.contains("hidden");
        if (!isOpenNow) {
          hideDrawerFloatingScrollNow(drawerEl);
          if (drawerEl.id === "studioSidebar" && pickerState.isOpen) {
            closeColorPicker();
          }
        } else if (!wasOpen && isOpenNow) {
          revealDrawerFloatingScrollWhenSettled(drawerEl);
        }
        wasOpen = isOpenNow;
        syncResponsiveDrawerA11y();
      });
      drawerStateObs.observe(drawerEl, { attributes: true, attributeFilter: ["class"] });
    }
  });

  // Captura inmediata de acciones de cierre de drawer (X, backdrop o Escape) antes de que inicie la animación
  document.addEventListener("click", (ev) => {
    const t = ev.target;
    if (!t || typeof t.closest !== "function") return;
    if (t.closest("[data-drawer-close]") || t.closest(".fme-drawer-backdrop")) {
      managedDrawers.forEach((drawerEl) => hideDrawerFloatingScrollNow(drawerEl));
    }
  }, true);

  document.addEventListener("keydown", (ev) => {
    if (ev.key === "Escape") {
      managedDrawers.forEach((drawerEl) => hideDrawerFloatingScrollNow(drawerEl));
    }
  }, true);

  // En cambios de viewport: cerrar drawers abiertos, actualizar ARIA responsiva y re-sincronizar
  if (typeof window !== "undefined" && typeof window.matchMedia === "function") {
    const deskMq = window.matchMedia("(min-width: 993px)");
    const tabletMq = window.matchMedia("(min-width: 577px)");
    const onViewportTierChange = () => {
      managedDrawers.forEach((drawerEl) => hideDrawerFloatingScrollNow(drawerEl));
      if (window.__fmeDrawerController && typeof window.__fmeDrawerController.close === "function") {
        window.__fmeDrawerController.close();
      }
      syncResponsiveDrawerA11y();
      renderHarmonies({ skipHistory: true });
    };
    if (typeof deskMq.addEventListener === "function") {
      deskMq.addEventListener("change", onViewportTierChange);
    }
    if (typeof tabletMq.addEventListener === "function") {
      tabletMq.addEventListener("change", onViewportTierChange);
    }
  }

  syncWorkspaceUiShell();
  renderHarmonies({ isInitial: true });
  document.documentElement.classList.remove("js-loading");
  if (typeof window !== "undefined") {
    window.requestAnimationFrame(() => {
      if (window.__fmeSidebarController && typeof window.__fmeSidebarController.refresh === "function") {
        window.__fmeSidebarController.refresh();
      }
      syncResponsiveDrawerA11y();
    });
  }
}

if (typeof document !== "undefined") {
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initColoristia);
  } else {
    initColoristia();
  }
}
