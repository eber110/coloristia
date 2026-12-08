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
 * Renderiza el panel central de semillas (color base + paletas cargadas).
 *
 * @param {Object} [options={}] Opciones de renderizado.
 */
export function renderHeroSeed(options = {}) {
  const seedsTrack = document.getElementById("heroSeedsTrack");
  const baseColorLabel = document.getElementById("baseColorLabel");
  const quickColorTrigger = document.getElementById("quickColorTrigger");
  const quickColorCircle = document.getElementById("quickColorCircle");
  const clearPinnedBtn = document.getElementById("clearPinnedBtn");

  const activeHex = state.currentColor || state.defaultColor;
  const rgb = hexToRgb(activeHex) || { r: 196, g: 33, b: 39 };
  const hsl = rgbToHsl(rgb.r, rgb.g, rgb.b);
  const isPureBlackOrWhite = hsl.l <= 2 || hsl.l >= 98;

  if (baseColorLabel) {
    baseColorLabel.textContent = isPureBlackOrWhite ? `${activeHex} (Neutro)` : activeHex;
  }
  if (quickColorTrigger) {
    quickColorTrigger.style.backgroundColor = activeHex;
    quickColorTrigger.style.boxShadow = `0 0 14px ${activeHex}88`;
  }
  if (quickColorCircle) {
    quickColorCircle.style.backgroundColor = activeHex;
  }

  const userPalettes = (state.userPalettes || []).slice(0, MAX_USER_PALETTES);

  if (typeof state.activeSlot === "number" && (state.activeSlot < 0 || state.activeSlot >= userPalettes.length)) {
    state.activeSlot = "default";
    state.currentColor = state.defaultColor;
  }

  if (clearPinnedBtn) {
    clearPinnedBtn.classList.toggle("hidden", userPalettes.length === 0);
  }

  if (!seedsTrack || options.skipTrackRebuild) return;

  // Renderizador unificado de esferas de semilla (sin envoltorios cuadrados ni etiquetas de rol)
  if (typeof renderMultiSeedTrack === "function") {
    renderMultiSeedTrack(seedsTrack);
    return;
  }

  let leftCount = 0;
  if (userPalettes.length === 1 || userPalettes.length === 2) leftCount = 1;
  else if (userPalettes.length >= 3) leftCount = 2;

  const leftList = userPalettes.slice(0, leftCount).map((p, i) => ({ ...p, originalIndex: i }));
  const rightList = userPalettes.slice(leftCount).map((p, i) => ({ ...p, originalIndex: leftCount + i }));

  const defaultItem = {
    isDefault: true,
    hex: state.defaultColor,
    name: "Color base"
  };

  const fullList = [
    ...leftList.map((p) => ({ ...p, isDefault: false })),
    defaultItem,
    ...rightList.map((p) => ({ ...p, isDefault: false }))
  ];

  seedsTrack.innerHTML = fullList.map((item) => {
    if (item.isDefault) {
      const isDefaultActive = state.activeSlot === "default";
      return `
        <div id="heroDefaultSeedItem" class="hero-seed-item">
          ${!isDefaultActive ? `<button type="button" class="pill-go-to-palette" data-action="activate-default" title="Ir al color base">Color base</button>` : ""}
          <button type="button"
                  id="heroColorSwatch"
                  class="hero-color-circle ${isDefaultActive ? "hero-circle-active" : ""}"
                  data-action="circle-default"
                  data-hex="${state.defaultColor}"
                  style="background-color: ${state.defaultColor}; border: none; cursor: pointer;"
                  title="Haz clic para seleccionar o usar el color base"
                  aria-label="Abrir selector para color base ${state.defaultColor}">
          </button>
          <div class="hero-seed-label-wrap">
            <button type="button" id="heroColorLabel" class="hero-seed-hex-btn font-mono" data-action="activate-default" title="Haz clic para seleccionar o usar el color base">${state.defaultColor}</button>
            <div class="hero-seed-underline"></div>
          </div>
        </div>
      `;
    }

    const isPalActive = state.activeSlot === item.originalIndex;
    return `
      <div class="hero-seed-item" data-index="${item.originalIndex}">
        ${!isPalActive ? `<button type="button" class="pill-go-to-palette" data-action="activate-user" data-index="${item.originalIndex}" title="Ir a esta paleta">Ir a la paleta</button>` : ""}
        <div class="hero-color-circle hero-loaded-circle ${isPalActive ? "hero-circle-active" : ""}"
             data-action="circle-user"
             data-index="${item.originalIndex}"
             data-hex="${item.hex}"
             style="background-color: ${item.hex};"
             title="${escapeHtml(item.name || item.hex)}. Haz clic para usarla.">
          <div class="hero-loaded-actions flex-row center-center gap8">
            <button type="button" class="hero-loaded-action-btn hero-loaded-dismiss-btn" data-action="dismiss-user" data-index="${item.originalIndex}" title="Quitar del panel" aria-label="Cerrar">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
          </div>
        </div>
        <div class="hero-seed-label-wrap">
          <button type="button" class="hero-seed-hex-btn font-mono texto" data-action="activate-user" data-index="${item.originalIndex}" title="${escapeHtml(item.name || item.hex)}">${item.hex}</button>
          <div class="hero-seed-underline back5"></div>
        </div>
      </div>
    `;
  }).join("");

  seedsTrack.querySelectorAll(".hero-color-circle").forEach((circle) => {
    const hex = circle.dataset.hex;
    const isAct = circle.classList.contains("hero-circle-active");
    if (hex) {
      applySwatchShadow(circle, hex, isAct);
    }
  });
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
  const card = document.createElement("button");
  card.type = "button";
  card.className = "color-card";
  if (animMode === "initial") {
    card.classList.add("card-initial-appear");
  } else if (animMode === "add") {
    card.classList.add("card-animate-in");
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
    <span class="color-value font-mono">${formatted}</span>
    <span class="copy-hint bold600">${isColumnDisabled ? "Inactiva" : "Copiar"}</span>
    <span class="card-wcag-badge" title="Ratio WCAG: ${wcag.ratio}:1 (${wcag.level})">${wcag.level}</span>
  `;

  card.addEventListener("click", () => {
    if (card.disabled || card.getAttribute("aria-disabled") === "true") return;
    const copyHint = card.querySelector(".copy-hint");
    card.classList.add("is-copied");
    if (copyHint) copyHint.textContent = "✓ Copiado";
    copyColorText(card.dataset.formattedColor || formatted);
    setTimeout(() => {
      card.classList.remove("is-copied");
      if (copyHint) copyHint.textContent = isColumnDisabled ? "Inactiva" : "Copiar";
    }, 1100);
  });

  return card;
}

/**
 * Renderiza la sección extendida (Neutrales Tintados 50-950, Semánticos y Gradientes Armónicos).
 *
 * @param {Object|null} [harmonyData=null] Datos precalculados de armonías.
 */
export function renderExtendedPalettes(harmonyData = null) {
  const neutralsGrid = document.getElementById("tintedNeutralsGrid");
  const semanticsGrid = document.getElementById("semanticColorsGrid");
  const gradientsGrid = document.getElementById("harmonicGradientsGrid");
  if (!neutralsGrid && !semanticsGrid && !gradientsGrid) return;

  const data = harmonyData || generateAllHarmonies(state.currentColor, state.variations, "family", state.colorEngine);
  const seedHex = data.seed.hex;

  if (neutralsGrid) {
    const neutrals = generateTintedNeutrals(seedHex);
    neutralsGrid.innerHTML = "";
    neutrals.forEach((n) => {
      const formatted = formatColorValue(n, state.colorSystem);
      const chip = document.createElement("button");
      chip.type = "button";
      chip.className = "neutral-swatch-chip";
      chip.style.backgroundColor = n.hex;
      chip.style.color = n.textColor;
      chip.title = `Neutral ${n.token}: ${formatted}`;
      chip.innerHTML = `
        <span class="neutral-token font-mono">${n.token}</span>
        <span class="neutral-val font-mono">${formatted}</span>
      `;
      chip.addEventListener("click", () => copyColorText(formatted));
      neutralsGrid.appendChild(chip);
    });
  }

  if (semanticsGrid) {
    const semantics = generateSemanticColors(seedHex);
    semanticsGrid.innerHTML = "";
    semantics.forEach((s) => {
      const formatted = formatColorValue(s, state.colorSystem);
      const wcag = getWcagContrast(s.r, s.g, s.b, s.textColor);
      const card = document.createElement("button");
      card.type = "button";
      card.className = "semantic-swatch-card";
      card.style.backgroundColor = s.hex;
      card.style.color = s.textColor;
      card.innerHTML = `
        <span class="semantic-label bold600">${escapeHtml(s.semanticLabel)}</span>
        <span class="semantic-val font-mono">${formatted}</span>
        <span class="semantic-wcag font-mono">${wcag.ratio}:1 ${wcag.level}</span>
      `;
      card.addEventListener("click", () => copyColorText(formatted));
      semanticsGrid.appendChild(card);
    });
  }

  if (gradientsGrid) {
    const activeH = data.harmonies[state.activeHarmony] || data.harmonies.monochromatic;
    const gradients = generateHarmonicGradients(seedHex, activeH?.colors || [], state.colorEngine);
    gradientsGrid.innerHTML = "";
    gradients.forEach((grad) => {
      const card = document.createElement("button");
      card.type = "button";
      card.className = "gradient-preview-card back2 border4 border4-hover br10";
      card.innerHTML = `
        <div class="gradient-preview-swatch" style="background: ${grad.css};"></div>
        <div class="gradient-preview-meta">
          <span class="gradient-preview-title texto bold600 x18">${escapeHtml(grad.title)}</span>
          <span class="gradient-preview-css textc font-mono x16 truncate">${escapeHtml(grad.css)}</span>
        </div>
      `;
      card.addEventListener("click", () => copyColorText(`background: ${grad.css};`));
      gradientsGrid.appendChild(card);
    });
  }
}

/**
 * Renderiza el dashboard de armonías cromáticas, vistas alternativas y secciones auxiliares.
 *
 * @param {Object} [options={}] Opciones de renderizado.
 */
export function renderHarmonies(options = {}) {
  const data = generateAllHarmonies(state.currentColor, state.variations, "family", state.colorEngine);

  updateAmbientLighting(state.currentColor);

  if (document.getElementById("exportModal")?.classList.contains("is-active")) {
    renderExportCode();
  }

  renderHeroSeed({ skipTrackRebuild: !!options.skipHeroRebuild });
  syncVariationsStepper();
  if (typeof renderCombinedPalettePanel === "function") {
    renderCombinedPalettePanel();
  }
  renderTextColorsCard(data);
  renderExtendedPalettes(data);

  if (!options.skipHistory && !state.isRestoringHistory) {
    pushHistory();
  }
  saveWorkspaceToStorage();
  serializeStateToUrl();

  const projectNameInput = document.getElementById("projectNameInput");
  if (projectNameInput && (!projectNameInput.value || projectNameInput.dataset.auto === "true")) {
    projectNameInput.value = `Paleta Base ${data.seed.hex}`;
    projectNameInput.dataset.auto = "true";
  }

  const isPureBlackOrWhite = (data.seed.hsl.l <= 2) || (data.seed.hsl.l >= 98);
  const primaryKeys = ["monochromatic", "complementary", "analogousStandard", "triad", "splitComplementary"];
  const extraKeys = ["analogousExtended", "analogousAccented", "tetradRectangular", "tetradSquare", "pentagon", "hexagon", "goldenRatio"];
  const allKeys = [...primaryKeys, ...extraKeys];

  const targetKeys = state.selectedHarmonyFilter === "extra"
    ? extraKeys
    : (state.selectedHarmonyFilter === "all" ? allKeys : primaryKeys);

  const container = document.getElementById("harmoniesGrid");
  if (container) {
    const isInitial = options.isInitial || state.isInitialRender;
    const variationChange = options.variationChange || null;
    const existingColumns = container.querySelectorAll(".harmony-column");
    const columnKeyMap = {};
    existingColumns.forEach((col) => {
      if (col.dataset.harmonyKey) columnKeyMap[col.dataset.harmonyKey] = col;
    });

    const columnsMatch = allKeys.length === existingColumns.length && allKeys.every((k) => !!columnKeyMap[k]);

    if (!columnsMatch) {
      container.innerHTML = "";
      allKeys.forEach((key) => {
        const item = data.harmonies[key];
        if (!item) return;

        const isColumnDisabled = isPureBlackOrWhite && key !== "monochromatic";
        const isDesktopVisible = targetKeys.includes(key);
        const isMobileVisible = key === state.mobileSelectedHarmony;

        const column = document.createElement("div");
        column.className = `harmony-column back2 border4 border4-hover br14 pt16 pb16 pl12 pr12 flex-column gap12 ${isColumnDisabled ? "harmony-column-disabled" : ""} ${!isDesktopVisible ? "desktop-hidden" : ""} ${isMobileVisible ? "is-mobile-visible" : ""}`;
        column.dataset.harmonyKey = key;

        const title = document.createElement("h3");
        title.className = "harmony-title x18 bold600 texto text-center m0 mb10";
        if (isColumnDisabled) {
          title.innerHTML = `${item.rule.name} <span class="badge-disabled">(Desactivada)</span>`;
        } else if (isPureBlackOrWhite && key === "monochromatic") {
          title.innerHTML = `${item.rule.name} <span class="badge-mono">(Modo Neutro)</span>`;
        } else {
          title.textContent = item.rule.name;
        }
        column.appendChild(title);

        const cardsContainer = document.createElement("div");
        cardsContainer.className = "cards-stack flex-column gap8 w100";

        item.colors.forEach((colorObj, m) => {
          cardsContainer.appendChild(createColorCard(colorObj, isColumnDisabled, m, isInitial ? "initial" : null, key));
        });

        column.appendChild(cardsContainer);
        container.appendChild(column);
      });
    } else {
      allKeys.forEach((key) => {
        const item = data.harmonies[key];
        const column = columnKeyMap[key];
        if (!item || !column) return;

        const isColumnDisabled = isPureBlackOrWhite && key !== "monochromatic";
        column.classList.toggle("harmony-column-disabled", isColumnDisabled);

        const isDesktopVisible = targetKeys.includes(key);
        const isMobileVisible = key === state.mobileSelectedHarmony;
        column.classList.toggle("desktop-hidden", !isDesktopVisible);
        column.classList.toggle("is-mobile-visible", isMobileVisible);

        const title = column.querySelector(".harmony-title");
        if (title) {
          title.className = "harmony-title x18 bold600 texto text-center m0 mb10";
          if (isColumnDisabled) {
            title.innerHTML = `${item.rule.name} <span class="badge-disabled">(Desactivada)</span>`;
          } else if (isPureBlackOrWhite && key === "monochromatic") {
            title.innerHTML = `${item.rule.name} <span class="badge-mono">(Modo Neutro)</span>`;
          } else {
            title.textContent = item.rule.name;
          }
        }

        const cardsContainer = column.querySelector(".cards-stack");
        if (!cardsContainer) return;

        const existingCards = cardsContainer.children;
        const existingCount = existingCards.length;
        const newCount = item.colors.length;

        item.colors.forEach((colorObj, m) => {
          const lockKey = `${key}:${m}`;
          const effectiveColor = state.lockedSwatches[lockKey] || colorObj;
          const formatted = formatColorValue(effectiveColor, state.colorSystem);

          if (m < existingCount) {
            const card = existingCards[m];
            card.style.backgroundColor = effectiveColor.hex;
            card.style.color = effectiveColor.textColor;
            card.style.setProperty("--card-index", m);
            card.dataset.formattedColor = formatted;
            card.dataset.hex = effectiveColor.hex;
            card.classList.remove("card-initial-appear", "card-animate-in");
            card.style.animation = "none";

            if (isColumnDisabled) {
              card.setAttribute("disabled", "true");
              card.setAttribute("aria-disabled", "true");
              card.title = "Esta paleta está desactivada para tonos neutros.";
            } else {
              card.removeAttribute("disabled");
              card.removeAttribute("aria-disabled");
              card.title = "";
            }

            const valEl = card.querySelector(".color-value");
            if (valEl) valEl.textContent = formatted;
            const hintEl = card.querySelector(".copy-hint");
            if (hintEl) hintEl.textContent = isColumnDisabled ? "Inactiva" : "Copiar";

            const wcag = getWcagContrast(effectiveColor.r, effectiveColor.g, effectiveColor.b, effectiveColor.textColor);
            let wcagEl = card.querySelector(".card-wcag-badge");
            if (!wcagEl) {
              wcagEl = document.createElement("span");
              wcagEl.className = "card-wcag-badge";
              card.appendChild(wcagEl);
            }
            wcagEl.textContent = wcag.level;
            wcagEl.title = `Ratio WCAG: ${wcag.ratio}:1 (${wcag.level})`;
          } else {
            cardsContainer.appendChild(createColorCard(colorObj, isColumnDisabled, m, variationChange === "add" ? "add" : null, key));
          }
        });

        while (cardsContainer.children.length > newCount) {
          cardsContainer.lastElementChild.remove();
        }
      });
    }

    container.dataset.mobileActive = state.mobileSelectedHarmony;
  }

  // Si existe renderizador de vistas alternativas (Fase 4), sincronizarlo
  if (typeof renderActiveViewMode === "function") {
    renderActiveViewMode(data);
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
 * Renderiza la tarjeta de colores de texto y fondo armónicos (WCAG).
 *
 * @param {Object|null} [harmonyData=null] Datos precalculados.
 */
export function renderTextColorsCard(harmonyData = null) {
  const card = document.getElementById("paletteTextColorsCard");
  if (!card) return;

  const data = harmonyData || generateAllHarmonies(state.currentColor, state.variations, "family", state.colorEngine);
  const activeKey = state.activeHarmony || state.mobileSelectedHarmony || "monochromatic";
  const harmonyItem = data.harmonies[activeKey] || data.harmonies.monochromatic;
  if (!harmonyItem || !harmonyItem.colors || harmonyItem.colors.length === 0) return;

  const colors = harmonyItem.colors;
  let darkest = colors[0];
  let lightest = colors[0];

  colors.forEach((c) => {
    if (c.luminance < darkest.luminance) darkest = c;
    if (c.luminance > lightest.luminance) lightest = c;
  });

  const harmonySelect = document.getElementById("textColorHarmonySelect");
  if (harmonySelect && document.activeElement !== harmonySelect) {
    harmonySelect.value = activeKey;
  }

  const paletteRatio = (lightest.luminance + 0.05) / (darkest.luminance + 0.05);
  const paletteLevel = paletteRatio >= 7 ? "AAA" : (paletteRatio >= 4.5 ? "AA" : "AA+");
  const isPass = paletteRatio >= 4.5;
  const ratioBadgeText = `${paletteRatio.toFixed(1)}:1 ${paletteLevel}`;
  const ratioBadgeClass = `palette-text-ratio-badge ${isPass ? "is-wcag-pass" : "is-wcag-warn"}`;

  const darkFormatted = formatColorValue(darkest, state.colorSystem);
  const darkValueEl = document.getElementById("darkTextColorValue");
  const darkDotEl = document.getElementById("darkTextDot");
  const darkHeadingEl = document.getElementById("darkTextHeading");
  const darkBodyEl = document.getElementById("darkTextBody");
  const darkBadgeEl = document.getElementById("darkTextWcagBadge");
  const darkRatioLabel = document.getElementById("darkTextRatioLabel");
  const darkCopyBtn = document.getElementById("copyDarkTextBtn");
  const darkPreviewSurface = document.getElementById("darkTextPreviewSurface");

  if (darkValueEl) darkValueEl.textContent = darkFormatted;
  if (darkDotEl) darkDotEl.style.backgroundColor = darkest.hex;
  if (darkCopyBtn) darkCopyBtn.dataset.color = darkFormatted;
  if (darkPreviewSurface) {
    darkPreviewSurface.style.backgroundColor = lightest.hex;
    darkPreviewSurface.style.borderColor = "rgba(0, 0, 0, 0.14)";
  }
  if (darkHeadingEl) darkHeadingEl.style.color = darkest.hex;
  if (darkBodyEl) {
    darkBodyEl.style.color = darkest.hex;
    darkBodyEl.style.opacity = "0.92";
  }
  if (darkBadgeEl) {
    darkBadgeEl.textContent = ratioBadgeText;
    darkBadgeEl.className = ratioBadgeClass;
  }
  if (darkRatioLabel) {
    darkRatioLabel.style.color = darkest.hex;
    darkRatioLabel.style.opacity = "0.75";
  }

  const lightFormatted = formatColorValue(lightest, state.colorSystem);
  const lightValueEl = document.getElementById("lightTextColorValue");
  const lightDotEl = document.getElementById("lightTextDot");
  const lightHeadingEl = document.getElementById("lightTextHeading");
  const lightBodyEl = document.getElementById("lightTextBody");
  const lightBadgeEl = document.getElementById("lightTextWcagBadge");
  const lightRatioLabel = document.getElementById("lightTextRatioLabel");
  const lightCopyBtn = document.getElementById("copyLightTextBtn");
  const lightPreviewSurface = document.getElementById("lightTextPreviewSurface");

  if (lightValueEl) lightValueEl.textContent = lightFormatted;
  if (lightDotEl) lightDotEl.style.backgroundColor = lightest.hex;
  if (lightCopyBtn) lightCopyBtn.dataset.color = lightFormatted;
  if (lightPreviewSurface) {
    lightPreviewSurface.style.backgroundColor = darkest.hex;
    lightPreviewSurface.style.borderColor = "rgba(255, 255, 255, 0.14)";
  }
  if (lightHeadingEl) lightHeadingEl.style.color = lightest.hex;
  if (lightBodyEl) {
    lightBodyEl.style.color = lightest.hex;
    lightBodyEl.style.opacity = "0.92";
  }
  if (lightBadgeEl) {
    lightBadgeEl.textContent = ratioBadgeText;
    lightBadgeEl.className = ratioBadgeClass;
  }
  if (lightRatioLabel) {
    lightRatioLabel.style.color = lightest.hex;
    lightRatioLabel.style.opacity = "0.75";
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

  state.currentColor = upper;

  if (state.seeds[state.activeSeedIndex]) {
    state.seeds[state.activeSeedIndex].hex = upper;
  }

  if (state.activeSlot === "default") {
    state.defaultColor = upper;
  } else if (typeof state.activeSlot === "number" && state.userPalettes[state.activeSlot]) {
    state.userPalettes[state.activeSlot].hex = upper;
    saveUserPalettesToStorage();
  }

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

  renderHarmonies({ skipHeroRebuild: !!activeCircle, skipHistory: !!options.skipHistory });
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
 * Genera una nueva semilla aleatoria respetando semillas bloqueadas.
 */
export function generateRandomColor() {
  const hex = getRandomVibrantHex();
  state.activeSlot = "default";
  state.defaultColor = hex;
  state.currentColor = hex;
  if (state.seeds[0] && !state.seeds[0].locked) {
    state.seeds[0].hex = hex;
  }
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

  const nameInput = document.getElementById("projectNameInput");
  const projectName = nameInput ? nameInput.value.trim() : "";
  const finalName = projectName || `Paleta Base ${state.currentColor}`;

  try {
    const formData = new FormData();
    formData.set("project_name", finalName);
    formData.set("hex_color", state.currentColor);
    formData.set("seeds_json", JSON.stringify(state.seeds));
    formData.set("harmony_key", state.activeHarmony);
    formData.set("combine_mode", state.combineMode);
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
        if (state.userPalettes.length < MAX_USER_PALETTES) {
          const alreadyIn = state.userPalettes.some((p) => Number(p.id) === Number(res.project.id));
          if (!alreadyIn) {
            state.userPalettes.push({
              id: res.project.id,
              name: res.project.project_name,
              hex: res.project.hex_color
            });
            state.activeSlot = state.userPalettes.length - 1;
            saveUserPalettesToStorage();
            renderHeroSeed();
          }
        }
        renderProjectsList();
      }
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
    const isLoaded = state.userPalettes.some((p) => Number(p.id) === Number(proj.id));
    const seeds = Array.isArray(proj.seeds) && proj.seeds.length > 0 ? proj.seeds : [{ hex: proj.hex_color }];
    const swatchHtml = seeds.slice(0, 4).map((s) =>
      `<span style="background-color:${s.hex}; flex:1; height:100%;"></span>`
    ).join("");

    const tagsHtml = Array.isArray(proj.tags) && proj.tags.length > 0
      ? `<div class="flex-row gap6 wrap mt4">${proj.tags.slice(0, 4).map((t) => `<span class="project-tag-pill">${escapeHtml(t)}</span>`).join("")}</div>`
      : "";

    const item = document.createElement("div");
    item.className = `project-item back2 border4 br10 p12 flex-row center-between gap14 ${isLoaded ? "project-item-active border6" : ""}`;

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
            ${proj.folder ? `<span class="project-folder-pill">${escapeHtml(proj.folder)}</span>` : ""}
            ${isLoaded ? '<span class="badge-active font-mono">En panel</span>' : ""}
          </div>
          ${tagsHtml}
        </div>
      </div>
      <div class="project-actions flex-row center-start gap10">
        <button type="button" class="btn-load-palette back6-hover textw bold600 br8 border-none pointer" data-id="${proj.id}">${isLoaded ? "Activa" : "Cargar"}</button>
        <button type="button" class="btn-delete-palette" data-id="${proj.id}" title="Eliminar paleta" aria-label="Eliminar">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="3 6 5 6 21 6"></polyline>
            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
          </svg>
        </button>
      </div>
    `;

    item.querySelector(".btn-load-palette").addEventListener("click", () => {
      if (Array.isArray(proj.seeds) && proj.seeds.length > 0) {
        const seedCap = getMaxSeedsLimit();
        state.seeds = proj.seeds.slice(0, seedCap).map((s, idx) => ({
          id: `seed-${idx + 1}`,
          hex: normalizeHex6(s.hex) || proj.hex_color,
          name: idx === 0 ? "Primario" : idx === 1 ? "Secundario" : `Acento ${idx}`,
          role: s.role || (idx === 0 ? "primary" : idx === 1 ? "secondary" : "accent"),
          locked: false
        }));
        state.activeSeedIndex = 0;
        state.combineMode = resolveAutoCombineMode(state.seeds.length);
        if (proj.harmony_key && HARMONY_RULES[proj.harmony_key]) state.activeHarmony = proj.harmony_key;
      } else {
        const fallbackHex = normalizeHex6(proj.hex_color) || state.currentColor;
        state.seeds = [{ id: "seed-primary", hex: fallbackHex, name: "Primario", role: "primary", locked: false }];
        state.activeSeedIndex = 0;
        state.combineMode = "single";
      }

      const existingIdx = state.userPalettes.findIndex((p) => Number(p.id) === Number(proj.id));
      if (existingIdx !== -1) {
        state.activeSlot = existingIdx;
        state.currentColor = state.userPalettes[existingIdx].hex;
        syncPickerFromColor(state.currentColor);
        renderHarmonies();
        renderProjectsList();
        closeModal("projectsModal");
        return;
      }

      if (state.userPalettes.length >= MAX_USER_PALETTES) {
        notifyApp(`Límite alcanzado: máximo ${MAX_USER_PALETTES} paletas activas en el panel.`, "caution");
        return;
      }

      const loadedPal = {
        id: proj.id,
        name: proj.project_name,
        hex: normalizeHex6(proj.hex_color) || proj.hex_color
      };
      state.userPalettes.push(loadedPal);
      state.activeSlot = state.userPalettes.length - 1;
      saveUserPalettesToStorage();

      state.currentColor = loadedPal.hex;
      syncPickerFromColor(state.currentColor);
      closeModal("projectsModal");
      renderHarmonies();
      renderProjectsList();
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
      oklchLHandle.style.left = `${Math.max(0, Math.min(100, lch.L * 100))}%`;
      oklchCHandle.style.left = `${Math.max(0, Math.min(100, (lch.C / 0.36) * 100))}%`;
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
 * Abre el selector de color anclado a un disparador.
 *
 * @param {HTMLElement} triggerEl Elemento disparador.
 */
export function openColorPicker(triggerEl) {
  const popover = document.getElementById("coloristiaPickerPopover");
  if (!popover) return;

  pickerState.activeTrigger = triggerEl;
  pickerState.isOpen = true;

  if (triggerEl.id === "heroColorSwatch" || triggerEl.id === "heroColorLabel" || triggerEl.closest(".hero-seed-item")) {
    const heroContainer = document.querySelector(".hero-seed-container");
    if (heroContainer) {
      popover.style.top = "100%";
      popover.style.left = "50%";
      popover.style.right = "auto";
      popover.style.transform = "translateX(-50%) translateY(14px)";
      heroContainer.appendChild(popover);
    }
  } else {
    const parent = triggerEl.parentElement || triggerEl;
    parent.style.position = "relative";
    popover.style.top = "calc(100% + 10px)";
    const rect = triggerEl.getBoundingClientRect();
    if (rect.left + 280 > window.innerWidth) {
      popover.style.left = "auto";
      popover.style.right = "0";
      popover.style.transform = "none";
    } else {
      popover.style.left = "0";
      popover.style.right = "auto";
      popover.style.transform = "none";
    }
    parent.appendChild(popover);
  }

  popover.style.display = "flex";
  syncPickerFromColor(state.currentColor);
}

/**
 * Cierra el selector de color.
 */
export function closeColorPicker() {
  const popover = document.getElementById("coloristiaPickerPopover");
  if (popover) {
    popover.style.display = "none";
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
  if (pickerState.isOpen && pickerState.activeTrigger === triggerEl) {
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
    setSeedColor(hex, false, { skipHistory });
    syncPickerUI();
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
      setSeedColor(hex, true, { skipHistory: !commit });
    });
  }
  if (oklchCTrack) {
    setupSliderInteraction(oklchCTrack, (ratio, commit) => {
      const lch = hexToOklch(state.currentColor) || { L: 0.55, C: 0.16, h: pickerState.h };
      const hex = oklchToHex(lch.L, ratio * 0.36, lch.h);
      setSeedColor(hex, true, { skipHistory: !commit });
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
    if (e.target.closest(".hero-seed-item") || e.target.closest("#quickColorTrigger")) return;
    closeColorPicker();
  });

  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") closeColorPicker();
  });
}

/**
 * Función principal de arranque de Coloristia.
 */
export function initColoristia() {
  if (window.__coloristiaInitialized) return;
  window.__coloristiaInitialized = true;
  syncCsrfFields();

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
  state.defaultColor = defaultHex;
  state.currentColor = defaultHex;
  state.seeds = [{ id: "seed-primary", hex: defaultHex, name: "Primario", role: "primary", locked: false }];

  loadUserPalettesFromStorage();
  const hydratedUrl = hydrateStateFromUrl();
  if (!hydratedUrl) {
    loadWorkspaceFromStorage();
  }

  const seedCap = getMaxSeedsLimit();
  if (state.seeds.length > seedCap) {
    state.seeds = state.seeds.slice(0, seedCap);
  }
  state.currentColor = state.seeds[0]?.hex || state.currentColor;
  state.defaultColor = state.seeds[0]?.hex || state.defaultColor;
  state.combineMode = resolveAutoCombineMode(state.seeds.length);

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

  // Exportación
  const openExportBtn = document.getElementById("openExportModalBtn");
  if (openExportBtn) openExportBtn.addEventListener("click", () => openExportModalForHarmony("all"));

  const exportScopeSelect = document.getElementById("exportScopeSelect");
  if (exportScopeSelect) exportScopeSelect.addEventListener("change", (e) => renderExportCode(null, e.target.value));

  document.querySelectorAll(".export-tab-btn").forEach((btn) => {
    btn.addEventListener("click", () => {
      const fmt = btn.dataset.exportFormat;
      if (fmt) renderExportCode(fmt);
    });
  });

  const downloadPngBtn = document.getElementById("downloadExportPngBtn");
  if (downloadPngBtn) {
    downloadPngBtn.addEventListener("click", () => {
      if (!can("palette.export.pro")) return;
      const data = generateAllHarmonies(state.currentColor, state.variations, "family", state.colorEngine);
      const targetKey = state.exportTarget === "all" ? state.activeHarmony : state.exportTarget;
      const item = data.harmonies[targetKey] || data.harmonies.monochromatic;
      downloadPalettePngCard(item.colors, `Coloristia — ${item.rule.name}`, data.seed.hex);
    });
  }

  // Guardar proyecto
  const saveBtn = document.getElementById("saveProjectBtn");
  if (saveBtn) saveBtn.addEventListener("click", () => saveCurrentProject());

  // Filtros de armonía (visible solo en vista Columnas de paletas)
  const filterHarmoniesSelect = document.getElementById("harmoniesFilterSelect");
  if (filterHarmoniesSelect) {
    filterHarmoniesSelect.value = state.selectedHarmonyFilter;
    filterHarmoniesSelect.addEventListener("change", (e) => {
      state.selectedHarmonyFilter = e.target.value;
      renderHarmonies({ skipHistory: true });
    });
  }

  const mobileHarmonySelect = document.getElementById("mobileHarmonySelect");
  const textColorHarmonySelect = document.getElementById("textColorHarmonySelect");

  if (mobileHarmonySelect) {
    mobileHarmonySelect.value = state.mobileSelectedHarmony;
    mobileHarmonySelect.addEventListener("change", (e) => {
      state.mobileSelectedHarmony = e.target.value;
      state.activeHarmony = e.target.value;
      if (textColorHarmonySelect) textColorHarmonySelect.value = e.target.value;
      renderTextColorsCard();
      renderExtendedPalettes();
      updateMobileHarmonyVisibility();
    });
  }

  // Acordeón de colores de texto armónicos
  const textAccordionToggle = document.getElementById("paletteTextAccordionToggle");
  const textAccordionCollapse = document.getElementById("paletteTextAccordionCollapse");
  const textColorsCard = document.getElementById("paletteTextColorsCard");

  if (textAccordionToggle && textAccordionCollapse && textColorsCard) {
    textAccordionCollapse.style.display = "none";
    textColorsCard.classList.add("is-collapsed");
    textColorsCard.classList.remove("is-expanded");
    textAccordionToggle.setAttribute("aria-expanded", "false");

    textAccordionToggle.addEventListener("click", () => {
      const isCurrentlyHidden = textAccordionCollapse.style.display === "none";
      textAccordionCollapse.style.display = isCurrentlyHidden ? "flex" : "none";
      textColorsCard.classList.toggle("is-collapsed", !isCurrentlyHidden);
      textColorsCard.classList.toggle("is-expanded", isCurrentlyHidden);
      textAccordionToggle.setAttribute("aria-expanded", isCurrentlyHidden ? "true" : "false");
      if (isCurrentlyHidden) renderTextColorsCard();
    });
  }

  if (textColorHarmonySelect) {
    textColorHarmonySelect.value = state.activeHarmony;
    textColorHarmonySelect.addEventListener("change", (e) => {
      state.activeHarmony = e.target.value;
      state.mobileSelectedHarmony = e.target.value;
      if (mobileHarmonySelect) mobileHarmonySelect.value = e.target.value;
      renderTextColorsCard();
      renderExtendedPalettes();
      updateMobileHarmonyVisibility();
    });
  }

  ["copyDarkTextBtn", "copyLightTextBtn"].forEach((btnId) => {
    const btn = document.getElementById(btnId);
    if (!btn) return;
    btn.addEventListener("click", () => {
      const color = btn.dataset.color;
      if (!color) return;
      copyColorText(color);
      const hint = btn.querySelector(".palette-text-copy-hint");
      if (hint) {
        const orig = hint.textContent;
        hint.textContent = "✓ Copiado";
        setTimeout(() => { hint.textContent = orig; }, 1100);
      }
    });
  });

  const harmoniesGridElem = document.getElementById("harmoniesGrid");
  if (harmoniesGridElem) {
    harmoniesGridElem.addEventListener("click", (e) => {
      const col = e.target.closest(".harmony-column");
      if (!col || e.target.closest(".color-card")) return;
      const key = col.dataset.harmonyKey;
      if (key) {
        state.activeHarmony = key;
        state.mobileSelectedHarmony = key;
        if (textColorHarmonySelect) textColorHarmonySelect.value = key;
        if (mobileHarmonySelect) mobileHarmonySelect.value = key;
        renderTextColorsCard();
        renderExtendedPalettes();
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

  // Inicializar plugins del framework
  if (!window.__floatingScrollInstance) {
    if (typeof window.floatingScroll === "function") {
      try { window.floatingScroll(8, "var(--back-color6, #A33236)", ""); } catch (_) {}
    } else if (typeof window.FloatingScroll === "function") {
      try { new window.FloatingScroll(8, "var(--back-color6, #A33236)", ""); } catch (_) {}
    }
  }
  ensureAccessibleFloatingScroll();

  if (!window.__fmeModalBound && typeof window.modal === "function") {
    try { window.modal(); } catch (_) {}
  }

  renderHarmonies({ isInitial: true });
  document.documentElement.classList.remove("js-loading");
}

/**
 * Garantiza accesibilidad ARIA en floating-scroll-track.
 */
function ensureAccessibleFloatingScroll() {
  if (typeof document === "undefined") return;
  if (document.body && !document.body.id) {
    document.body.id = "body";
  }
  const track = document.getElementById("floating-scroll-track");
  if (track) {
    track.setAttribute("aria-controls", "body");
    track.setAttribute("aria-orientation", "vertical");
    track.setAttribute("aria-valuemin", "0");
    track.setAttribute("aria-valuemax", "100");
    if (!track.hasAttribute("aria-valuenow")) track.setAttribute("aria-valuenow", "0");
    track.setAttribute("aria-label", "Barra de desplazamiento");
  }
}

if (typeof document !== "undefined") {
  ensureAccessibleFloatingScroll();
  if (typeof MutationObserver !== "undefined") {
    const scrollObserver = new MutationObserver((mutations) => {
      for (const mutation of mutations) {
        for (const node of mutation.addedNodes) {
          if (node.nodeType === 1 && (node.id === "floating-scroll-track" || node.querySelector?.("#floating-scroll-track"))) {
            ensureAccessibleFloatingScroll();
          }
        }
      }
    });
    const targetEl = document.body || document.documentElement;
    if (targetEl) scrollObserver.observe(targetEl, { childList: true, subtree: true });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initColoristia);
  } else {
    initColoristia();
  }
}
