/**
 * @file colorViews.js
 * @description Renderizadores de las 5 vistas de paleta de Coloristia:
 * 1. Columnas (en coloristia.js)
 * 2. Tiras Verticales Full-Height con Lock y reordenamiento drag & drop (sortableContent.js)
 * 3. Rueda Cromática SVG Interactiva (Premium)
 * 4. Live UI Mockup Claro/Oscuro (Premium)
 * 5. Matriz WCAG N×N + Simulador de Daltonismo (Premium)
 */

const VIEW_CAPABILITIES = {
  columns: "palette.view.columns",
  strips: "palette.view.strips",
  wheel: "palette.view.wheel",
  mockup: "palette.view.mockup",
  matrix: "palette.view.matrix"
};

/**
 * Cambia la vista activa de paletas validando capacidades del usuario.
 *
 * @param {string} viewMode 'columns' | 'strips' | 'wheel' | 'mockup' | 'matrix'
 */
export async function setViewMode(viewMode) {
  const reqCap = VIEW_CAPABILITIES[viewMode] || "palette.view.columns";
  if (reqCap !== "palette.view.columns" && reqCap !== "palette.view.strips" && !can(reqCap)) {
    if (isStudioExtendedVisible()) {
      showToast("Esta vista interactiva forma parte del Estudio Pro.", "info");
      if (typeof openPremiumTeaserModal === "function") {
        openPremiumTeaserModal("Vistas Avanzadas (Rueda Cromática SVG, Live UI Mockup y Matriz WCAG)");
      }
    }
    return;
  }

  state.viewMode = viewMode;
  renderHarmonies({ skipHistory: true });

  if (state.isLoggedIn && can("preferences.save")) {
    try {
      const formData = new FormData();
      formData.set("preferred_view", viewMode);
      formData.set("_token", getCsrfToken());
      await apiRequest("/usuario/preferencias", { method: "POST", body: formData });
    } catch (_) {}
  }
}

/**
 * Alterna el bloqueo (Lock) individual de un swatch por armonía e índice.
 *
 * @param {string} harmonyKey Clave de armonía.
 * @param {number} index Índice del swatch.
 * @param {Object} colorObj Objeto de color a fijar.
 */
export function toggleSwatchLock(harmonyKey, index, colorObj) {
  const lockKey = `${harmonyKey}:${index}`;
  if (state.lockedSwatches[lockKey]) {
    delete state.lockedSwatches[lockKey];
    showToast("Tono desbloqueado.", "info");
  } else {
    state.lockedSwatches[lockKey] = { ...colorObj };
    showToast(`Tono ${colorObj.hex} bloqueado.`, "success");
  }
  saveWorkspaceToStorage();
  renderHarmonies({ skipHistory: true });
}

/**
 * Devuelve los colores efectivos de la armonía activa (aplicando bloqueos y combinaciones).
 *
 * @param {Object} harmonyData Resultado de generateAllHarmonies.
 * @returns {{key: string, name: string, colors: Array<Object>}}
 */
function getActivePaletteForView(harmonyData) {
  if (state.seeds.length > 1 && state.combineMode !== "single" && typeof generateCombinedPalette === "function") {
    const combined = generateCombinedPalette(state.seeds, state.combineMode, state.variations, state.colorEngine);
    return {
      key: state.combineMode,
      name: combined.title,
      colors: combined.colors
    };
  }

  const key = state.activeHarmony || "monochromatic";
  const item = harmonyData.harmonies[key] || harmonyData.harmonies.monochromatic;
  const resolved = item.colors.map((c, idx) => state.lockedSwatches[`${key}:${idx}`] || c);
  return {
    key,
    name: item.rule.name,
    colors: resolved
  };
}

/**
 * Renderiza la vista 2: Tiras Verticales Full-Height con Lock y reordenamiento Drag & Drop.
 *
 * @param {Object} paletteInfo { key, name, colors }.
 */
function renderStripsView(paletteInfo) {
  const container = document.getElementById("stripsViewContainer");
  if (!container) return;

  const colors = paletteInfo.colors.slice(0, 12);
  container.innerHTML = "";

  const list = document.createElement("div");
  list.className = "strips-sortable-grid sortable-list";
  list.setAttribute("data-sortable", "true");
  list.setAttribute("data-axis", "horizontal");

  colors.forEach((c, idx) => {
    const lockKey = `${paletteInfo.key}:${idx}`;
    const isLocked = !!state.lockedSwatches[lockKey];
    const formatted = formatColorValue(c, state.colorSystem);
    const wcag = getWcagContrast(c.r, c.g, c.b, c.textColor);

    const strip = document.createElement("div");
    strip.className = `palette-strip-card sortable-item ${isLocked ? "is-locked" : ""}`;
    strip.style.backgroundColor = c.hex;
    strip.style.color = c.textColor;
    strip.setAttribute("draggable", "true");
    strip.dataset.index = String(idx);

    strip.innerHTML = `
      <div class="strip-top-actions">
        <span class="strip-drag-handle sortable-handle" title="Arrastra para reordenar">⋮⋮</span>
        <button type="button" class="strip-lock-btn ${isLocked ? "is-active" : ""}" title="${isLocked ? "Soltar tono" : "Fijar tono al regenerar"}" aria-label="Fijar tono">
          ${getPinIconSvg(isLocked)}
        </button>
      </div>
      <div class="strip-bottom-meta">
        <span class="strip-color-name">${escapeHtml(c.name || getApproximateColorName(c.hex))}</span>
        <button type="button" class="strip-copy-btn font-mono" title="Copiar código">${formatted}</button>
        <span class="strip-wcag-pill font-mono">${wcag.ratio}:1 ${wcag.level}</span>
      </div>
    `;

    strip.querySelector(".strip-lock-btn").addEventListener("click", (e) => {
      e.stopPropagation();
      toggleSwatchLock(paletteInfo.key, idx, c);
    });

    strip.querySelector(".strip-copy-btn").addEventListener("click", (e) => {
      e.stopPropagation();
      copyToClipboard(formatted);
    });

    // Fallback HTML5 Drag & Drop para reordenamiento instantáneo si sortableContent aún no capturó el nodo
    strip.addEventListener("dragstart", (e) => {
      e.dataTransfer.effectAllowed = "move";
      e.dataTransfer.setData("text/plain", String(idx));
      strip.classList.add("is-dragging");
    });
    strip.addEventListener("dragend", () => strip.classList.remove("is-dragging"));
    strip.addEventListener("dragover", (e) => {
      e.preventDefault();
      e.dataTransfer.dropEffect = "move";
    });
    strip.addEventListener("drop", (e) => {
      e.preventDefault();
      const fromIdx = Number(e.dataTransfer.getData("text/plain"));
      if (isNaN(fromIdx) || fromIdx === idx) return;
      const items = Array.from(list.children);
      const moving = items[fromIdx];
      if (!moving) return;
      if (fromIdx < idx) {
        list.insertBefore(moving, strip.nextSibling);
      } else {
        list.insertBefore(moving, strip);
      }
      showToast("Orden de tiras actualizado.", "info");
    });

    list.appendChild(strip);
  });

  container.appendChild(list);

  // Activar módulo nativo sortableContent.js del framework si está disponible
  if (typeof window !== "undefined" && typeof window.sortableContent === "function") {
    try {
      window.sortableContent();
    } catch (_) {}
  }
}

/**
 * Renderiza la vista 3: Rueda Cromática SVG Interactiva con nodos arrastrables.
 *
 * @param {Object} harmonyData Resultado completo de armonías.
 */
function renderColorWheelView(harmonyData) {
  const svg = document.getElementById("colorWheelSvg");
  const infoList = document.getElementById("wheelAnglesInfo");
  if (!svg) return;

  const activeKey = state.activeHarmony || "triad";
  const rule = HARMONY_RULES[activeKey] || HARMONY_RULES.monochromatic;
  const seedHsv = harmonyData.seed.hsv;
  const baseHue = seedHsv.h;
  const radius = Math.max(42, Math.min(126, Math.round(seedHsv.s * 126)));

  const cx = 160;
  const cy = 160;

  let shifts = rule.dynamic
    ? [0, 137.508, 275.016, 52.524]
    : (rule.shifts && rule.shifts.length ? rule.shifts : [0]);

  const points = shifts.map((shift, idx) => {
    const angleDeg = normHue(baseHue + shift);
    const rad = ((angleDeg - 90) * Math.PI) / 180;
    const x = cx + radius * Math.cos(rad);
    const y = cy + radius * Math.sin(rad);
    const rgb = hsvNormToRgb(angleDeg, Math.max(0.35, seedHsv.s), Math.max(0.45, seedHsv.v));
    const hex = rgbToHex(rgb.r, rgb.g, rgb.b);
    return { idx, shift, angleDeg: Math.round(angleDeg), x, y, hex };
  });

  // Anillo de 36 segmentos cromáticos
  const ringSegments = [];
  for (let d = 0; d < 360; d += 10) {
    const a1 = ((d - 90) * Math.PI) / 180;
    const a2 = ((d + 10.5 - 90) * Math.PI) / 180;
    const rOuter = 144;
    const rInner = 118;
    const x1 = cx + rOuter * Math.cos(a1);
    const y1 = cy + rOuter * Math.sin(a1);
    const x2 = cx + rOuter * Math.cos(a2);
    const y2 = cy + rOuter * Math.sin(a2);
    const x3 = cx + rInner * Math.cos(a2);
    const y3 = cy + rInner * Math.sin(a2);
    const x4 = cx + rInner * Math.cos(a1);
    const y4 = cy + rInner * Math.sin(a1);
    const segRgb = hsvNormToRgb(d, 0.9, 0.92);
    const segHex = rgbToHex(segRgb.r, segRgb.g, segRgb.b);
    ringSegments.push(
      `<path d="M ${x1.toFixed(1)} ${y1.toFixed(1)} A ${rOuter} ${rOuter} 0 0 1 ${x2.toFixed(1)} ${y2.toFixed(1)} L ${x3.toFixed(1)} ${y3.toFixed(1)} A ${rInner} ${rInner} 0 0 0 ${x4.toFixed(1)} ${y4.toFixed(1)} Z" fill="${segHex}" />`
    );
  }

  const polygonPoints = points.map((p) => `${p.x.toFixed(1)},${p.y.toFixed(1)}`).join(" ");
  const linesSvg = points.map((p) =>
    `<line x1="${cx}" y1="${cy}" x2="${p.x.toFixed(1)}" y2="${p.y.toFixed(1)}" stroke="rgba(255,255,255,0.28)" stroke-width="1.5" />`
  ).join("");

  const nodesSvg = points.map((p) => `
    <circle
      cx="${p.x.toFixed(1)}"
      cy="${p.y.toFixed(1)}"
      r="${p.idx === 0 ? 13 : 9}"
      fill="${p.hex}"
      stroke="#ffffff"
      stroke-width="${p.idx === 0 ? 3 : 2}"
      class="${p.idx === 0 ? "wheel-primary-node" : "wheel-secondary-node"}"
      style="cursor: ${p.idx === 0 ? "grab" : "pointer"};"
      data-wheel-hex="${p.hex}"
    />
  `).join("");

  svg.innerHTML = `
    <circle cx="${cx}" cy="${cy}" r="146" fill="rgba(15,17,26,0.9)" stroke="rgba(255,255,255,0.08)" stroke-width="1" />
    ${ringSegments.join("")}
    <circle cx="${cx}" cy="${cy}" r="114" fill="rgba(15,17,26,0.88)" />
    ${points.length > 1 ? `<polygon points="${polygonPoints}" fill="rgba(255,255,255,0.06)" stroke="rgba(255,255,255,0.55)" stroke-width="1.8" />` : ""}
    ${linesSvg}
    <circle cx="${cx}" cy="${cy}" r="5" fill="#ffffff" opacity="0.65" />
    ${nodesSvg}
  `;

  if (infoList) {
    infoList.innerHTML = points.map((p) => `
      <button type="button" class="wheel-angle-chip" data-copy-hex="${p.hex}">
        <span class="wheel-angle-dot" style="background:${p.hex};"></span>
        <span class="font-mono bold600">${p.hex}</span>
        <span class="wheel-angle-deg text-muted">${p.angleDeg}°</span>
      </button>
    `).join("");

    infoList.querySelectorAll(".wheel-angle-chip").forEach((btn) => {
      btn.addEventListener("click", () => copyToClipboard(btn.dataset.copyHex));
    });
  }
}

/**
 * Ajusta un color acento en HSL hasta alcanzar contraste AA (>= minRatio) sobre una superficie dada.
 *
 * @param {string} fgHex Color acento deseado.
 * @param {string} bgHex Superficie de fondo.
 * @param {number} [minRatio=4.5] Ratio WCAG mínimo.
 * @param {string} [fallbackHex='#ffffff'] Respaldo accesible.
 * @returns {string} HEX legible sobre bgHex.
 */
function pickReadableAccent(fgHex, bgHex, minRatio = 4.5, fallbackHex = "#ffffff") {
  const fgRgb = hexToRgb(fgHex);
  const bgRgb = hexToRgb(bgHex);
  if (!fgRgb || !bgRgb) return fallbackHex;
  if (getContrastBetween(fgRgb, bgRgb).ratio >= minRatio) return fgHex;

  const hsl = rgbToHsl(fgRgb.r, fgRgb.g, fgRgb.b);
  const bgLum = getContrastBetween({ r: 0, g: 0, b: 0 }, bgRgb).ratio;
  const goDarker = bgLum > 6;

  for (let step = 5; step <= 80; step += 5) {
    const nextL = goDarker ? Math.max(8, hsl.l - step) : Math.min(94, hsl.l + step);
    const candRgb = hslToRgb(hsl.h, hsl.s, nextL);
    if (getContrastBetween(candRgb, bgRgb).ratio >= minRatio) {
      return rgbToHex(candRgb.r, candRgb.g, candRgb.b);
    }
  }
  return fallbackHex;
}

/**
 * Renderiza la vista 4: Live UI Mockup interactivo (Tema Claro / Oscuro).
 *
 * @param {Object} paletteInfo { key, name, colors }.
 */
function renderUiMockupView(paletteInfo) {
  const preview = document.getElementById("uiMockupCanvas");
  if (!preview) return;

  const colors = paletteInfo.colors;
  const primary = state.currentColor;
  const secondary = colors[Math.floor(colors.length * 0.45)]?.hex || primary;
  const accent = colors[colors.length - 1]?.hex || primary;
  const neutrals = generateTintedNeutrals(primary);
  const semantics = generateSemanticColors(primary);

  const isDark = preview.dataset.mockupTheme === "dark";
  const bg = isDark ? neutrals[10]?.hex || "#0f172a" : neutrals[0]?.hex || "#f8fafc";
  const surface = isDark ? neutrals[9]?.hex || "#1e293b" : "#ffffff";
  const surfaceRgb = hexToRgb(surface) || { r: 255, g: 255, b: 255 };
  const textMain = getAccessibleTextColor(surfaceRgb.r, surfaceRgb.g, surfaceRgb.b);
  const textMuted = isDark ? "#cbd5e1" : "#334155";
  const borderCol = isDark ? "rgba(255,255,255,0.16)" : "rgba(15,23,42,0.16)";
  const primaryRgb = hexToRgb(primary) || { r: 196, g: 33, b: 39 };
  const primaryText = getAccessibleTextColor(primaryRgb.r, primaryRgb.g, primaryRgb.b);
  const readablePrimary = pickReadableAccent(primary, surface, 4.5, textMain);

  preview.style.backgroundColor = bg;
  preview.style.color = textMain;
  preview.style.borderColor = borderCol;

  preview.innerHTML = `
    <div class="mockup-navbar" style="background:${surface}; border-bottom: 1px solid ${borderCol};">
      <div class="flex-row items-center gap8">
        <span class="mockup-brand-dot" style="background:${primary};"></span>
        <strong class="bold600" style="color:${textMain};">Marca Studio</strong>
      </div>
      <div class="flex-row items-center gap12 flex-wrap">
        <span class="mockup-nav-link" style="color:${textMuted};">Inicio</span>
        <span class="mockup-nav-link" style="color:${textMuted};">Sistema</span>
        <span class="mockup-btn-sm bold600" style="background:${primary}; color:${primaryText};">Empezar</span>
      </div>
    </div>

    <div class="mockup-body-grid">
      <div class="mockup-hero-card" style="background:${surface}; border: 1px solid ${borderCol};">
        <span class="mockup-badge" style="background:${secondary}1f; color:${readablePrimary}; border: 1px solid ${readablePrimary}55;">
          Armonía ${escapeHtml(paletteInfo.name)}
        </span>
        <h4 class="mockup-hero-heading bold800" style="color:${textMain};">Diseño coherente con contraste verificado</h4>
        <p class="mockup-hero-desc" style="color:${textMuted};">
          Previsualiza jerarquía visual, botones de acción y superficies con tu paleta activa.
        </p>
        <div class="flex-row gap10 flex-wrap">
          <button type="button" class="mockup-btn-primary bold600" style="background:${primary}; color:${primaryText};">Acción Principal</button>
          <button type="button" class="mockup-btn-outline" style="border-color:${readablePrimary}; color:${readablePrimary};">Secundaria</button>
        </div>
      </div>

      <div class="mockup-side-cards">
        <div class="mockup-mini-stat" style="background:${surface}; border: 1px solid ${borderCol};">
          <span class="mockup-stat-label" style="color:${textMuted};">Conversión</span>
          <strong class="mockup-metric-val bold800" style="color:${readablePrimary};">+34.8%</strong>
          <div class="mockup-bar-track" style="background:${borderCol};">
            <div style="width:74%; height:100%; background:${primary}; border-radius:999px;"></div>
          </div>
        </div>
        <div class="mockup-alerts-stack">
          <div class="mockup-alert-row" style="background:${semantics[0].hex}1f; border-left: 4px solid ${semantics[0].hex}; color:${textMain};">
            ✓ Sistema semántico sincronizado
          </div>
          <div class="mockup-alert-row" style="background:${accent}1f; border-left: 4px solid ${accent}; color:${textMain};">
            ★ Acento focal aplicado (${accent})
          </div>
        </div>
      </div>
    </div>
  `;
}

/**
 * Renderiza la vista 5: Matriz WCAG N×N y Simulador de Daltonismo.
 *
 * @param {Object} paletteInfo { key, name, colors }.
 */
function renderWcagMatrixAndVisionView(paletteInfo) {
  const matrixWrap = document.getElementById("wcagMatrixWrapper");
  const visionGrid = document.getElementById("visionSimGrid");
  const sampleColors = paletteInfo.colors.slice(0, 7);

  if (matrixWrap) {
    const headerCells = sampleColors.map((c) =>
      `<th><span class="matrix-chip" style="background:${c.hex}; color:${c.textColor};">${c.hex}</span></th>`
    ).join("");

    const rowsHtml = sampleColors.map((bg) => {
      const cells = sampleColors.map((fg) => {
        if (bg.hex === fg.hex) {
          return `<td class="matrix-cell is-same">—</td>`;
        }
        const res = getContrastBetween(bg, fg);
        const cls = res.ratio >= 7 ? "is-aaa" : (res.ratio >= 4.5 ? "is-aa" : (res.ratio >= 3 ? "is-aap" : "is-fail"));
        return `<td class="matrix-cell ${cls}" style="background:${bg.hex}; color:${bg.textColor};" title="Fondo ${bg.hex} / Texto ${fg.hex}: ${res.ratio}:1 (${res.level})">
          <span class="matrix-cell-top">
            <span class="matrix-fg-dot" style="background:${fg.hex}; border-color:${bg.textColor};" aria-hidden="true"></span>
            <span class="matrix-ratio-num font-mono bold600">${res.ratio}</span>
          </span>
          <small>${res.level}</small>
        </td>`;
      }).join("");

      return `<tr><th><span class="matrix-chip" style="background:${bg.hex}; color:${bg.textColor};">${bg.hex}</span></th>${cells}</tr>`;
    }).join("");

    matrixWrap.innerHTML = `
      <table class="wcag-matrix-table">
        <thead><tr><th class="matrix-axis-head text-muted">Fondo \\ Texto</th>${headerCells}</tr></thead>
        <tbody>${rowsHtml}</tbody>
      </table>
    `;
  }

  if (visionGrid) {
    const mode = state.visionFilter || "none";
    visionGrid.innerHTML = sampleColors.map((c) => {
      const sim = simulateColorBlindness(c.r, c.g, c.b, mode);
      const simRgb = hexToRgb(sim.hex) || c;
      const simText = getAccessibleTextColor(simRgb.r, simRgb.g, simRgb.b);
      return `
        <div class="vision-compare-card">
          <div class="vision-half" style="background:${c.hex}; color:${c.textColor};">
            <span class="vision-half-label">Original</span>
            <strong class="vision-half-hex font-mono bold600">${c.hex}</strong>
          </div>
          <div class="vision-half" style="background:${sim.hex}; color:${simText};">
            <span class="vision-half-label">${escapeHtml(mode === "none" ? "Normal" : mode)}</span>
            <strong class="vision-half-hex font-mono bold600">${sim.hex}</strong>
          </div>
        </div>
      `;
    }).join("");
  }
}

/**
 * Sincroniza la visibilidad y renderizado de la vista activa (1..5).
 *
 * @param {Object} harmonyData Resultado completo de generateAllHarmonies.
 */
export function renderActiveViewMode(harmonyData) {
  const activeView = state.viewMode || "columns";
  const isColumnsView = activeView === "columns";
  const harmoniesGrid = document.getElementById("harmoniesGrid");
  const viewModesRoot = document.getElementById("viewModesContainer");
  const filterGroup = document.getElementById("paletteFilterGroup");
  const mobileHarmonyBar = document.getElementById("mobileHarmonyBar");

  document.querySelectorAll("[data-view-mode]").forEach((btn) => {
    btn.classList.toggle("is-active", btn.dataset.viewMode === activeView);
  });

  if (filterGroup) {
    filterGroup.style.display = isColumnsView ? "" : "none";
  }

  if (mobileHarmonyBar) {
    mobileHarmonyBar.style.display = isColumnsView ? "" : "none";
  }

  if (harmoniesGrid) {
    harmoniesGrid.style.display = isColumnsView ? "" : "none";
  }

  if (!viewModesRoot) return;
  viewModesRoot.style.display = isColumnsView ? "none" : "block";

  if (isColumnsView) return;

  const panels = {
    strips: "viewPanelStrips",
    wheel: "viewPanelWheel",
    mockup: "viewPanelMockup",
    matrix: "viewPanelMatrix"
  };

  Object.entries(panels).forEach(([key, id]) => {
    const el = document.getElementById(id);
    if (el) el.style.display = key === activeView ? "block" : "none";
  });

  const paletteInfo = getActivePaletteForView(harmonyData);
  if (activeView === "strips") renderStripsView(paletteInfo);
  else if (activeView === "wheel") renderColorWheelView(harmonyData);
  else if (activeView === "mockup") renderUiMockupView(paletteInfo);
  else if (activeView === "matrix") renderWcagMatrixAndVisionView(paletteInfo);
}

/**
 * Inicializa eventos de conmutador de 5 vistas, arrastre en rueda SVG, mockup y daltonismo.
 */
export function initViewModesControls() {
  document.querySelectorAll("[data-view-mode]").forEach((btn) => {
    btn.addEventListener("click", () => setViewMode(btn.dataset.viewMode));
  });

  // Arrastrar nodo principal en la Rueda Cromática SVG
  const wheelSvg = document.getElementById("colorWheelSvg");
  if (wheelSvg) {
    let wheelDragging = false;
    const updateFromWheel = (clientX, clientY, commit = false) => {
      const rect = wheelSvg.getBoundingClientRect();
      if (rect.width <= 0) return;
      const dx = clientX - (rect.left + rect.width / 2);
      const dy = clientY - (rect.top + rect.height / 2);
      const angle = normHue((Math.atan2(dy, dx) * 180) / Math.PI + 90);
      const rgb = hexToRgb(state.currentColor) || { r: 196, g: 33, b: 39 };
      const hsv = rgbToHsvNorm(rgb.r, rgb.g, rgb.b);
      const distRatio = Math.min(1, Math.max(0.25, Math.hypot(dx, dy) / (rect.width * 0.42)));
      const newRgb = hsvNormToRgb(angle, distRatio, Math.max(0.45, hsv.v));
      setSeedColor(rgbToHex(newRgb.r, newRgb.g, newRgb.b), true, { skipHistory: !commit });
    };

    wheelSvg.addEventListener("pointerdown", (e) => {
      wheelDragging = true;
      if (wheelSvg.setPointerCapture) {
        try { wheelSvg.setPointerCapture(e.pointerId); } catch (_) {}
      }
      updateFromWheel(e.clientX, e.clientY, false);
      e.preventDefault();
    });
    wheelSvg.addEventListener("pointermove", (e) => {
      if (!wheelDragging) return;
      updateFromWheel(e.clientX, e.clientY, false);
      e.preventDefault();
    });
    wheelSvg.addEventListener("pointerup", (e) => {
      if (!wheelDragging) return;
      wheelDragging = false;
      updateFromWheel(e.clientX, e.clientY, true);
    });
    wheelSvg.addEventListener("pointercancel", () => { wheelDragging = false; });
  }

  // Tema Claro / Oscuro en Live UI Mockup
  const mockupToggle = document.getElementById("mockupThemeToggleBtn");
  const mockupCanvas = document.getElementById("uiMockupCanvas");
  if (mockupToggle && mockupCanvas) {
    mockupToggle.addEventListener("click", () => {
      const next = mockupCanvas.dataset.mockupTheme === "dark" ? "light" : "dark";
      mockupCanvas.dataset.mockupTheme = next;
      mockupToggle.textContent = next === "dark" ? "Cambiar a Tema Claro" : "Cambiar a Tema Oscuro";
      const data = generateAllHarmonies(state.currentColor, state.variations, "family", state.colorEngine);
      renderUiMockupView(getActivePaletteForView(data));
    });
  }

  // Selector de Simulador de Daltonismo
  const visionSelect = document.getElementById("visionFilterSelect");
  if (visionSelect) {
    visionSelect.value = state.visionFilter || "none";
    visionSelect.addEventListener("change", (e) => {
      state.visionFilter = e.target.value;
      const data = generateAllHarmonies(state.currentColor, state.variations, "family", state.colorEngine);
      renderWcagMatrixAndVisionView(getActivePaletteForView(data));
    });
  }
}
