/**
 * @file colorViews.js
 * @module colorViews
 * @description Renderizadores de las 5 vistas de paleta de Coloristia:
 * 1. Columnas (en coloristia.js)
 * 2. Tiras Verticales Full-Height con Lock y reordenamiento drag & drop (sortableContent.js)
 * 3. Rueda Cromática SVG Interactiva (Premium)
 * 4. Live UI Mockup Claro/Oscuro (Premium)
 * 5. Matriz WCAG N×N + Simulador de Daltonismo (Premium)
 */

const VIEW_CAPABILITIES = {
  composer: "palette.view.columns",
  columns: "palette.view.columns",
  strips: "palette.view.strips",
  wheel: "palette.view.wheel",
  mockup: "palette.view.mockup",
  matrix: "palette.view.matrix"
};

/**
 * Cambia la vista activa respetando el estudio actual y las capacidades del usuario.
 * - Estudio de Paletas: columns | strips | wheel | mockup | matrix
 * - Estudio Multi-Semilla: composer | strips | mockup | matrix (sin columns ni wheel)
 *
 * @param {string} viewMode Vista objetivo.
 */
export async function setViewMode(viewMode) {
  if (typeof viewMode !== "string" || !Object.prototype.hasOwnProperty.call(VIEW_CAPABILITIES, viewMode)) {
    return;
  }

  let targetView = viewMode;
  if (state.activeWorkspace === "multi-seed") {
    if (targetView === "columns" || targetView === "wheel") {
      targetView = "composer";
    }
  } else {
    if (targetView === "composer" || targetView === "columns" || targetView === "wheel") {
      targetView = "strips";
    }
  }

  const reqCap = VIEW_CAPABILITIES[targetView];
  if (reqCap !== "palette.view.columns" && reqCap !== "palette.view.strips" && !can(reqCap)) {
    if (isStudioExtendedVisible() && typeof openPremiumTeaserModal === "function") {
      openPremiumTeaserModal("Vistas Avanzadas (Rueda Cromática SVG, Live UI Mockup y Matriz WCAG)");
    }
    return;
  }

  if (state.activeWorkspace === "multi-seed") {
    state.multi.viewMode = targetView;
  } else {
    state.single.viewMode = targetView;
  }
  syncWorkspaceMirrors();
  renderHarmonies({ skipHistory: true });

  if (state.isLoggedIn && can("preferences.save") && targetView !== "composer") {
    try {
      const formData = new FormData();
      formData.set("preferred_view", targetView);
      formData.set("_token", getCsrfToken());
      await apiRequest("/usuario/preferencias", { method: "POST", body: formData });
    } catch (_) {}
  }
}

/**
 * Alterna el bloqueo (Lock) individual de un swatch por clave e índice dentro del estudio activo.
 *
 * @param {string} scopeKey Clave de armonía o estrategia.
 * @param {number} index Índice del swatch.
 * @param {Object} colorObj Objeto de color a fijar.
 */
export function toggleSwatchLock(scopeKey, index, colorObj) {
  const lockMap = state.activeWorkspace === "multi-seed"
    ? state.multi.lockedSwatches
    : state.single.lockedSwatches;
  const lockKey = `${scopeKey}:${index}`;
  if (lockMap[lockKey]) {
    delete lockMap[lockKey];
  } else {
    lockMap[lockKey] = { ...colorObj };
  }
  syncWorkspaceMirrors();
  saveWorkspaceToStorage();
  renderHarmonies({ skipHistory: true });
}

/**
 * Contrato unificado `ActiveColorSystem`: única fuente de verdad para
 * Tiras, UI Mockup, Matriz WCAG/Daltonismo, Tarjeta Texto/Body, Extendidas y Exportador.
 *
 * @param {Object|null} [harmonyData=null] Datos precalculados de generateAllHarmonies.
 * @returns {Object} Sistema cromático normalizado del estudio activo.
 */
export function getActiveColorSystem(harmonyData = null) {
  if (state.activeWorkspace === "multi-seed") {
    ensureMultiSeedsMinimum(state.single.hex);
    const seeds = state.multi.seeds;
    const anchorHex = seeds[0].hex; // SIEMPRE fijado a Semilla 1 (Primario)
    const strategy = state.multi.activeStrategy || "roles";
    const combined = typeof generateCombinedPalette === "function"
      ? generateCombinedPalette(seeds, strategy, getEffectiveVariations(), state.colorEngine)
      : { title: "Sistema Multi-Semilla", description: "", colors: [] };

    const colors = combined.colors.map((c, idx) => state.multi.lockedSwatches[`${strategy}:${idx}`] || c);
    const roles = seeds.map((s, idx) => {
      const meta = getSeedRoleMeta(idx);
      return {
        hex: s.hex,
        name: meta.name,
        role: meta.role,
        index: idx,
        isFocused: idx === state.multi.activeSeedIndex
      };
    });

    return {
      workspace: "multi-seed",
      key: strategy,
      name: combined.title,
      description: combined.description || "",
      anchorHex,
      neutralsAnchorHex: anchorHex,
      roles,
      colors,
      neutrals: generateTintedNeutrals(anchorHex),
      semantics: generateSemanticColors(anchorHex),
      surfaceText: computeSystemSurfaceAndTextTokens(anchorHex, colors)
    };
  }

  const key = HARMONY_RULES[state.single.activeHarmony] ? state.single.activeHarmony : "monochromatic";
  const data = (harmonyData && harmonyData.harmonies && harmonyData.harmonies[key])
    ? harmonyData
    : (typeof generateSingleHarmony === "function"
        ? generateSingleHarmony(state.single.hex, key, getEffectiveVariations(), "family", state.colorEngine)
        : generateAllHarmonies(state.single.hex, getEffectiveVariations(), "family", state.colorEngine));
  const item = data.harmonies[key] || data.harmonies.monochromatic || Object.values(data.harmonies)[0];
  const anchorHex = data.seed.hex;
  const colors = item.colors.map((c, idx) => state.single.lockedSwatches[`${key}:${idx}`] || c);
  const harmonyAnchors = extractHarmonyAnchorHexes(anchorHex, key, state.colorEngine, 3);
  const roleLabels = ["Base", "Armonía 2", "Armonía 3"];
  const roles = harmonyAnchors.map((hex, idx) => ({
    hex,
    name: roleLabels[idx] || `Armonía ${idx + 1}`,
    role: idx === 0 ? "primary" : (idx === 1 ? "secondary" : "accent"),
    index: idx,
    isFocused: idx === 0
  }));

  return {
    workspace: "palettes",
    key,
    name: item.rule.name,
    description: item.rule.description || "",
    anchorHex,
    neutralsAnchorHex: anchorHex,
    roles,
    colors,
    neutrals: generateTintedNeutrals(anchorHex),
    semantics: generateSemanticColors(anchorHex),
    surfaceText: computeSystemSurfaceAndTextTokens(anchorHex, colors)
  };
}

/**
 * Alias de compatibilidad hacia `getActiveColorSystem`.
 */
function getActivePaletteForView(harmonyData) {
  return getActiveColorSystem(harmonyData);
}

/**
 * Renderiza la vista 2: Tiras Verticales Full-Height con Lock y reordenamiento Drag & Drop.
 *
 * @param {Object} paletteInfo { key, name, colors }.
 */
function renderStripsView(system) {
  const container = document.getElementById("stripsViewContainer");
  if (!container) return;

  const colors = Array.isArray(system.colors) ? system.colors.slice(0, 20) : [];
  const lockMap = system.workspace === "multi-seed" ? state.multi.lockedSwatches : state.single.lockedSwatches;
  const existingList = container.firstElementChild;

  if (existingList && existingList.classList.contains("strips-sortable-grid") && existingList.children.length === colors.length && colors.length > 0) {
    existingList.dataset.systemKey = system.key;
    const cards = existingList.children;
    for (let idx = 0; idx < colors.length; idx += 1) {
      const c = colors[idx];
      const strip = cards[idx];
      const lockKey = `${system.key}:${idx}`;
      const isLocked = !!lockMap[lockKey];
      const formatted = formatColorValue(c, state.colorSystem);
      const wcag = getWcagContrast(c.r, c.g, c.b, c.textColor);

      strip._colorObj = c;
      strip._systemKey = system.key;
      strip._formattedValue = formatted;
      strip.style.backgroundColor = c.hex;
      strip.style.color = c.textColor;
      strip.classList.toggle("is-locked", isLocked);
      strip.dataset.index = String(idx);

      if (strip._lockBtn) {
        strip._lockBtn.classList.toggle("is-active", isLocked);
        strip._lockBtn.title = isLocked ? "Soltar tono" : "Fijar tono al regenerar";
        strip._lockBtn.setAttribute("aria-pressed", isLocked ? "true" : "false");
        if (strip._wasLocked !== isLocked) {
          strip._lockBtn.innerHTML = getPinIconSvg(isLocked);
          strip._wasLocked = isLocked;
        }
      }
      if (strip._nameEl) {
        strip._nameEl.textContent = c.roleTag || c.name || getApproximateColorName(c.hex);
      }
      if (strip._valEl) {
        strip._valEl.textContent = formatted;
      }
      if (strip._wcagEl) {
        strip._wcagEl.textContent = `${wcag.ratio}:1 ${wcag.level}`;
      }
    }
    return;
  }

  if (existingList && typeof existingList.__scDestroy === "function") {
    try { existingList.__scDestroy(); } catch (_) {}
  }
  container.innerHTML = "";

  const list = document.createElement("div");
  list.className = "strips-sortable-grid sortable-list";
  list.setAttribute("data-sortable", "true");
  list.setAttribute("data-axis", "horizontal");
  list.dataset.systemKey = system.key;

  const frag = document.createDocumentFragment();
  colors.forEach((c, idx) => {
    const lockKey = `${system.key}:${idx}`;
    const isLocked = !!lockMap[lockKey];
    const formatted = formatColorValue(c, state.colorSystem);
    const wcag = getWcagContrast(c.r, c.g, c.b, c.textColor);

    const strip = document.createElement("div");
    strip.className = `palette-strip-card sortable-item ${isLocked ? "is-locked" : ""}`;
    strip.style.backgroundColor = c.hex;
    strip.style.color = c.textColor;
    strip.setAttribute("draggable", "true");
    strip.dataset.index = String(idx);
    strip._colorObj = c;
    strip._systemKey = system.key;
    strip._formattedValue = formatted;
    strip._wasLocked = isLocked;

    strip.innerHTML = `
      <div class="strip-top-actions">
        <span class="strip-drag-handle sortable-handle" aria-hidden="true" title="Arrastra para reordenar">⋮⋮</span>
        <button type="button" class="strip-lock-btn ${isLocked ? "is-active" : ""}" title="${isLocked ? "Soltar tono" : "Fijar tono al regenerar"}" aria-label="Fijar tono" aria-pressed="${isLocked ? "true" : "false"}">
          ${getPinIconSvg(isLocked)}
        </button>
      </div>
      <div class="strip-bottom-meta">
        <span class="strip-color-name">${escapeHtml(c.roleTag || c.name || getApproximateColorName(c.hex))}</span>
        <button type="button" class="strip-copy-btn font-mono" title="Copiar código">
          <span class="strip-copy-val">${formatted}</span>
          <span class="copy-hint bold600">Copiar</span>
        </button>
        <span class="strip-wcag-pill font-mono">${wcag.ratio}:1 ${wcag.level}</span>
      </div>
    `;

    strip._lockBtn = strip.querySelector(".strip-lock-btn");
    strip._nameEl = strip.querySelector(".strip-color-name");
    strip._valEl = strip.querySelector(".strip-copy-val");
    strip._wcagEl = strip.querySelector(".strip-wcag-pill");

    strip._lockBtn.addEventListener("click", (e) => {
      e.stopPropagation();
      toggleSwatchLock(strip._systemKey || system.key, Number(strip.dataset.index), strip._colorObj || c);
    });

    bindCopyFeedback(strip, () => strip._formattedValue || formatted, {
      stateTarget: strip,
      ignoreSelector: ".strip-lock-btn, .strip-drag-handle"
    });

    // Fallback HTML5 Drag & Drop para reordenamiento instantáneo si sortableContent aún no capturó el nodo
    strip.addEventListener("dragstart", (e) => {
      e.dataTransfer.effectAllowed = "move";
      e.dataTransfer.setData("text/plain", String(strip.dataset.index));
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
      const toIdx = Number(strip.dataset.index);
      if (isNaN(fromIdx) || fromIdx === toIdx) return;
      const items = Array.from(list.children);
      const moving = items[fromIdx];
      if (!moving) return;
      if (fromIdx < toIdx) {
        list.insertBefore(moving, strip.nextSibling);
      } else {
        list.insertBefore(moving, strip);
      }
      Array.from(list.children).forEach((child, i) => {
        child.dataset.index = String(i);
      });
    });

    frag.appendChild(strip);
  });

  list.appendChild(frag);
  container.appendChild(list);

  // Activar módulo nativo sortableContent.js del framework si está disponible (sin reinicializar listeners globales)
  if (typeof window !== "undefined") {
    try {
      if (window.SortableContent && typeof window.SortableContent.initContainer === "function") {
        list.dataset.sortableBound = "true";
        window.SortableContent.initContainer(list);
      } else if (typeof window.sortableContent === "function") {
        window.sortableContent();
      }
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

  let dynamicLayer = svg.querySelector("[data-wheel-dynamic]");
  if (!dynamicLayer) {
    // Anillo estático de 36 segmentos cromáticos (se construye una única vez)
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
    svg.innerHTML = `
      <g data-wheel-static="1">
        <circle cx="${cx}" cy="${cy}" r="146" fill="var(--back-color, #12151F)" stroke="var(--back-color4, #262C3D)" stroke-width="1" />
        ${ringSegments.join("")}
        <circle cx="${cx}" cy="${cy}" r="114" fill="var(--back-color, #12151F)" />
      </g>
      <g data-wheel-dynamic="1"></g>
    `;
    dynamicLayer = svg.querySelector("[data-wheel-dynamic]");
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

  if (dynamicLayer) {
    dynamicLayer.innerHTML = `
      ${points.length > 1 ? `<polygon points="${polygonPoints}" fill="color-mix(in srgb, var(--text-primary, #F8FAFC) 7%, transparent)" stroke="color-mix(in srgb, var(--text-primary, #F8FAFC) 55%, transparent)" stroke-width="1.8" />` : ""}
      ${linesSvg}
      <circle cx="${cx}" cy="${cy}" r="5" fill="var(--text-primary, #F8FAFC)" opacity="0.65" />
      ${nodesSvg}
    `;
  }

  if (infoList) {
    const existingChips = infoList.children;
    if (existingChips.length === points.length && points.length > 0) {
      points.forEach((p, idx) => {
        const btn = existingChips[idx];
        btn.dataset.copyHex = p.hex;
        if (btn._dotEl) btn._dotEl.style.background = p.hex;
        if (btn._valEl) btn._valEl.textContent = p.hex;
        if (btn._degEl) btn._degEl.textContent = `${p.angleDeg}°`;
      });
    } else {
      infoList.innerHTML = "";
      const frag = document.createDocumentFragment();
      points.forEach((p) => {
        const btn = document.createElement("button");
        btn.type = "button";
        btn.className = "wheel-angle-chip back2 border4 texto br10";
        btn.dataset.copyHex = p.hex;
        btn.innerHTML = `
          <span class="wheel-angle-dot" style="background:${p.hex};"></span>
          <span class="wheel-angle-val font-mono bold600">${p.hex}</span>
          <span class="wheel-angle-deg textc">${p.angleDeg}°</span>
          <span class="copy-hint bold600">Copiar</span>
        `;
        btn._dotEl = btn.querySelector(".wheel-angle-dot");
        btn._valEl = btn.querySelector(".wheel-angle-val");
        btn._degEl = btn.querySelector(".wheel-angle-deg");
        bindCopyFeedback(btn, () => btn.dataset.copyHex);
        frag.appendChild(btn);
      });
      infoList.appendChild(frag);
    }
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

const mockupInteractiveState = {
  billing: "monthly",
  syncTokens: true,
  contrastAlerts: true,
  includeNeutrals: true,
  activeNav: "resumen",
  selectedTags: new Set(["OKLCH", "AA+"])
};

/**
 * Vincula interacciones locales dentro del Live UI Mockup una sola vez.
 *
 * @param {HTMLElement} preview Contenedor #uiMockupCanvas.
 */
function bindUiMockupInteractions(preview) {
  if (!preview || preview.dataset.mockupInteractiveBound === "1") return;
  preview.dataset.mockupInteractiveBound = "1";

  preview.addEventListener("click", (e) => {
    const navBtn = e.target.closest("[data-mockup-nav]");
    if (navBtn) {
      mockupInteractiveState.activeNav = navBtn.dataset.mockupNav || "resumen";
      refreshUiMockupOnly();
      return;
    }

    const segBtn = e.target.closest("[data-mockup-billing]");
    if (segBtn) {
      mockupInteractiveState.billing = segBtn.dataset.mockupBilling === "yearly" ? "yearly" : "monthly";
      refreshUiMockupOnly();
      return;
    }

    const tagBtn = e.target.closest("[data-mockup-tag]");
    if (tagBtn) {
      const tag = tagBtn.dataset.mockupTag;
      if (mockupInteractiveState.selectedTags.has(tag)) {
        if (mockupInteractiveState.selectedTags.size > 1) {
          mockupInteractiveState.selectedTags.delete(tag);
        }
      } else {
        mockupInteractiveState.selectedTags.add(tag);
      }
      refreshUiMockupOnly();
      return;
    }

    const switchBtn = e.target.closest("[data-mockup-toggle]");
    if (switchBtn) {
      const key = switchBtn.dataset.mockupToggle;
      if (key && Object.prototype.hasOwnProperty.call(mockupInteractiveState, key)) {
        mockupInteractiveState[key] = !mockupInteractiveState[key];
        refreshUiMockupOnly();
      }
    }
  });
}

function refreshUiMockupOnly() {
  if (typeof renderHarmonies === "function") {
    renderHarmonies({ skipHistory: true });
    return;
  }
  const data = generateAllHarmonies(state.currentColor, getEffectiveVariations(), "family", state.colorEngine);
  renderUiMockupView(getActivePaletteForView(data));
}

/**
 * Devuelve una tupla de colores y tokens accesibles para cualquier color HEX sobre una superficie.
 *
 * @param {string} hex Color HEX base.
 * @param {string} surfaceHex Superficie donde se renderizan textos o bordes.
 * @param {string} fallbackText Color fallback legible.
 * @returns {{hex: string, fg: string, readable: string}}
 */
function buildMockupRoleToken(hex, surfaceHex, fallbackText) {
  const safeHex = hex || "#0009B3";
  const rgb = hexToRgb(safeHex) || { r: 0, g: 9, b: 179 };
  return {
    hex: safeHex,
    fg: getAccessibleTextColor(rgb.r, rgb.g, rgb.b),
    readable: pickReadableAccent(safeHex, surfaceHex, 4.5, fallbackText)
  };
}

/**
 * Renderiza la vista 4: Live UI Mockup interactivo adaptado al contrato ActiveColorSystem.
 * - En Estudio de Paletas: usa los anclas reales de la armonía activa (actualizándose al instante al cambiar armonía).
 * - En Estudio Multi-Semilla: combina todas las semillas (S1..SN) con neutrales/semánticos siempre anclados a S1.
 *
 * @param {Object} system Contrato ActiveColorSystem.
 */
function renderUiMockupView(system) {
  const preview = document.getElementById("uiMockupCanvas");
  if (!preview) return;
  bindUiMockupInteractions(preview);

  const colors = Array.isArray(system.colors) ? system.colors : [];
  const sampled = sampleDistributedColors(colors, 8);
  const isMultiSeed = system.workspace === "multi-seed";
  const roleEntries = Array.isArray(system.roles) && system.roles.length > 0
    ? system.roles
    : [{ hex: system.anchorHex || "#0009B3", name: "Primario", role: "primary", index: 0, isFocused: true }];

  const primaryHex = roleEntries[0]?.hex || system.anchorHex || "#0009B3";
  const bridgeMidHex = sampled[Math.floor(sampled.length * 0.5)]?.hex || primaryHex;
  const secondaryHex = roleEntries[1]?.hex || sampled[Math.floor(sampled.length * 0.45)]?.hex || primaryHex;
  const accentHex = roleEntries[2]?.hex || (isMultiSeed ? bridgeMidHex : (sampled[sampled.length - 1]?.hex || secondaryHex));

  const neutrals = Array.isArray(system.neutrals) ? system.neutrals : generateTintedNeutrals(system.neutralsAnchorHex || primaryHex);
  const semantics = Array.isArray(system.semantics) ? system.semantics : generateSemanticColors(system.neutralsAnchorHex || primaryHex);
  const surfaceText = system.surfaceText || computeSystemSurfaceAndTextTokens(system.neutralsAnchorHex || primaryHex, colors);

  const isDark = preview.dataset.mockupTheme === "dark";
  const themeTokens = isDark ? surfaceText.dark : surfaceText.light;
  const bg = themeTokens.body;
  const surface = themeTokens.surface;
  const surfaceAlt = isDark ? (neutrals[8]?.hex || "#273549") : (neutrals[1]?.hex || "#f1f5f9");
  const textMain = themeTokens.textPrimary;
  const textMuted = themeTokens.textSecondary;
  const borderCol = isDark ? "rgba(255,255,255,0.14)" : "rgba(15,23,42,0.13)";

  const primaryTok = buildMockupRoleToken(primaryHex, surface, textMain);
  const secondaryTok = buildMockupRoleToken(secondaryHex, surface, textMain);
  const accentTok = buildMockupRoleToken(accentHex, surface, textMain);

  const primary = primaryTok.hex;
  const primaryText = primaryTok.fg;
  const readablePrimary = primaryTok.readable;

  const secondary = secondaryTok.hex;
  const secondaryText = secondaryTok.fg;
  const readableSecondary = secondaryTok.readable;

  const accent = accentTok.hex;
  const accentText = accentTok.fg;
  const readableAccent = accentTok.readable;

  const seedTokens = roleEntries.map((s, idx) => ({
    ...buildMockupRoleToken(s.hex, surface, textMain),
    index: idx,
    roleName: s.name || `Color ${idx + 1}`,
    isFocused: Boolean(s.isFocused)
  }));

  const combinedHexPool = seedTokens.map((t) => t.hex);
  const combinedTokenPool = seedTokens;

  const gradientStops = combinedHexPool.join(", ");
  const multiBlendGradient = combinedHexPool.length > 1
    ? `linear-gradient(90deg, ${gradientStops})`
    : primary;

  const semSuccess = semantics[0]?.hex || "#16a34a";
  const semWarning = semantics[1]?.hex || "#d97706";
  const semDanger = semantics[2]?.hex || "#dc2626";
  const semInfo = semantics[3]?.hex || "#0284c7";

  const readableSuccess = pickReadableAccent(semSuccess, surface, 4.5, textMain);
  const readableWarning = pickReadableAccent(semWarning, surface, 4.5, textMain);
  const readableDanger = pickReadableAccent(semDanger, surface, 4.5, textMain);
  const readableInfo = pickReadableAccent(semInfo, surface, 4.5, textMain);

  // Barra de proporciones UI según estudio activo
  let ratioSegments = [];
  if (!isMultiSeed) {
    ratioSegments = [
      { hex: primary, flex: 60, label: `60% Base (${system.name})` },
      { hex: secondary, flex: 30, label: `30% Armonía 2 (${system.name})` },
      { hex: accent, flex: 10, label: `10% Acento (${system.name})` }
    ];
  } else if (roleEntries.length === 2) {
    ratioSegments = [
      { hex: primary, flex: 55, label: "55% Primario" },
      { hex: bridgeMidHex, flex: 15, label: "15% Puente OKLCH" },
      { hex: secondary, flex: 30, label: "30% Secundario" }
    ];
  } else if (roleEntries.length === 3) {
    ratioSegments = [
      { hex: seedTokens[0].hex, flex: 60, label: "60% Primario" },
      { hex: seedTokens[1].hex, flex: 30, label: "30% Secundario" },
      { hex: seedTokens[2].hex, flex: 10, label: "10% Acento" }
    ];
  } else {
    const extraWeights = [34, 24, 16, 10, 9, 7];
    ratioSegments = seedTokens.map((tok, i) => ({
      hex: tok.hex,
      flex: extraWeights[i] || 8,
      label: `${tok.roleName}`
    }));
  }

  const seedStripPillsHtml = seedTokens.map((tok) => {
    const borderStyle = tok.isFocused && isMultiSeed
      ? `border:1.5px solid ${tok.readable}; background:${tok.hex}1a;`
      : `border:1px solid ${borderCol}; background:${surfaceAlt};`;
    const focusTag = tok.isFocused && isMultiSeed
      ? `<span class="mockup-micro-pill" style="background:${tok.hex}; color:${tok.fg};">En foco</span>`
      : "";
    return `
      <span class="mockup-seed-pill${tok.isFocused && isMultiSeed ? " is-focused" : ""}" style="${borderStyle} color:${textMain};">
        <span class="mockup-seed-swatch-dot" style="background:${tok.hex}; border:1px solid ${borderCol};"></span>
        <span class="mockup-seed-role">${escapeHtml(tok.roleName)}</span>
        <code class="font-mono">${escapeHtml(tok.hex)}</code>
        ${focusTag}
      </span>
    `;
  }).join("");

  const ratioBarHtml = ratioSegments.map((seg) =>
    `<span class="mockup-ratio-seg" title="${escapeHtml(seg.label)} (${seg.hex})" style="flex:${seg.flex}; background:${seg.hex};"></span>`
  ).join("");

  const navItems = [
    { id: "resumen", label: "Resumen" },
    { id: "analitica", label: "Analítica" },
    { id: "componentes", label: "Componentes" },
    { id: "tokens", label: "Tokens" }
  ];

  const navHtml = navItems.map((item, idx) => {
    const active = mockupInteractiveState.activeNav === item.id;
    const navTok = combinedTokenPool[idx % combinedTokenPool.length] || primaryTok;
    const style = active
      ? `background:${navTok.hex}1f; color:${navTok.readable}; border-color:${navTok.readable}55;`
      : `background:transparent; color:${textMuted}; border-color:transparent;`;
    return `<button type="button" class="mockup-nav-pill${active ? " is-active" : ""}" data-mockup-nav="${item.id}" style="${style}">${item.label}</button>`;
  }).join("");

  const barHeights = [42, 66, 52, 86, 62, 95, 76];
  const barColors = barHeights.map((_, i) => {
    if (isMultiSeed) {
      return seedTokens[i % seedTokens.length]?.hex || primary;
    }
    if (i === 5) return primary;
    if (i === 3) return secondary;
    if (i === 1) return accent;
    return sampled[i % Math.max(1, sampled.length)]?.hex || accent;
  });
  const svgBars = barHeights.map((h, i) => {
    const x = i * 22 + 4;
    const y = 52 - Math.round((h / 100) * 46);
    const barH = 52 - y;
    return `<rect x="${x}" y="${y}" width="14" height="${barH}" rx="4" fill="${barColors[i]}" opacity="${i >= 4 ? "1" : "0.86"}"></rect>`;
  }).join("");

  const kpiValue = mockupInteractiveState.billing === "yearly" ? "+42.4%" : "+34.8%";
  const kpiSub = mockupInteractiveState.billing === "yearly" ? "Proyección anual" : "Últimos 30 días";

  const dotPool = isMultiSeed
    ? seedTokens.map((t) => t.hex)
    : sampled.slice(0, 6).map((c) => c.hex);
  const tokenDotsHtml = dotPool.slice(0, 6).map((hex) =>
    `<span class="mockup-token-dot" title="${escapeHtml(hex)}" style="background:${hex}; border:2px solid ${surface};"></span>`
  ).join("");

  const moduleBlueprints = [
    { initials: "DS", title: "Sistema de Diseño Core", meta: "Jerarquía Primaria • OKLCH", status: "Activo", statusColor: semSuccess, statusText: readableSuccess },
    { initials: "UI", title: "Navegación & Superficies", meta: "Soporte Secundario combinable", status: "Sincronizado", statusColor: secondary, statusText: readableSecondary },
    { initials: "AC", title: "Acciones & Acento Focal", meta: "Badges, foco y alertas clave", status: "Destacado", statusColor: accent, statusText: readableAccent },
    { initials: "DT", title: "Visualización & Métricas", meta: "Series de datos y reportes", status: "Estable", statusColor: semInfo, statusText: readableInfo },
    { initials: "TG", title: "Etiquetas & Micro-estados", meta: "Semilla 5 aplicada en UI", status: "Extra 5", statusColor: semSuccess, statusText: readableSuccess },
    { initials: "PX", title: "Gradientes & Onboarding", meta: "Semilla 6 aplicada en tarjetas", status: "Extra 6", statusColor: semWarning, statusText: readableWarning }
  ];

  const rowCount = isMultiSeed ? Math.max(4, seedTokens.length) : 4;
  const activityRows = moduleBlueprints.slice(0, rowCount).map((bp, idx) => {
    const tok = isMultiSeed
      ? (seedTokens[idx] || combinedTokenPool[idx % combinedTokenPool.length])
      : (idx === 0 ? primaryTok : (idx === 1 ? secondaryTok : (idx === 2 ? accentTok : buildMockupRoleToken(semInfo, surface, textMain))));
    return {
      initials: bp.initials,
      dotBg: tok.hex,
      dotFg: tok.fg,
      title: bp.title,
      meta: `${bp.meta} · ${tok.hex}`,
      status: isMultiSeed && idx < seedTokens.length ? seedTokens[idx].roleName : bp.status,
      statusColor: isMultiSeed ? tok.hex : bp.statusColor,
      statusText: isMultiSeed ? tok.readable : bp.statusText
    };
  });

  const tableRowsHtml = activityRows.map((row) => `
    <div class="mockup-list-row" style="border-top: 1px solid ${borderCol};">
      <div class="flex-row center-start gap10 w-min-0">
        <span class="mockup-avatar-sm bold700" style="background:${row.dotBg}; color:${row.dotFg};">${row.initials}</span>
        <div class="mockup-row-text">
          <div class="mockup-row-title bold600" style="color:${textMain};">${row.title}</div>
          <div class="mockup-row-meta" style="color:${textMuted};">${escapeHtml(row.meta)}</div>
        </div>
      </div>
      <span class="mockup-status-pill bold600" style="background:${row.statusColor}1c; color:${row.statusText}; border:1px solid ${row.statusColor}44;">
        ${escapeHtml(row.status)}
      </span>
    </div>
  `).join("");

  const tagsList = seedTokens.length >= 5
    ? ["OKLCH", "AA+", "Dark Ready", "Tokens", "60-30-10", "Multi-Seed"]
    : ["OKLCH", "AA+", "Dark Ready", "Tokens"];
  const tagsHtml = tagsList.map((tag, idx) => {
    const selected = mockupInteractiveState.selectedTags.has(tag) || (isMultiSeed && idx < seedTokens.length);
    const chipTok = combinedTokenPool[idx % combinedTokenPool.length] || primaryTok;
    const style = selected
      ? `background:${chipTok.hex}; color:${chipTok.fg}; border-color:${chipTok.hex};`
      : `background:${surfaceAlt}; color:${textMain}; border-color:${borderCol};`;
    return `<button type="button" class="mockup-chip-btn${selected ? " is-selected" : ""}" data-mockup-tag="${tag}" style="${style}">${tag}</button>`;
  }).join("");

  const renderToggle = (key, label, active, toggleTok = primaryTok) => `
    <button type="button" class="mockup-switch-row" data-mockup-toggle="${key}" aria-pressed="${active ? "true" : "false"}" style="color:${textMain};">
      <span class="mockup-switch-label">${label}</span>
      <span class="mockup-switch-track" style="background:${active ? toggleTok.hex : surfaceAlt}; border:1px solid ${active ? toggleTok.hex : borderCol};">
        <span class="mockup-switch-thumb" style="transform:translateX(${active ? "16px" : "0px"}); background:${active ? toggleTok.fg : textMuted};"></span>
      </span>
    </button>
  `;

  const modeSummaryText = isMultiSeed
    ? `${escapeHtml(system.name)} · ${roleEntries.length} semillas combinadas`
    : `Armonía ${escapeHtml(system.name)}`;

  preview.style.backgroundColor = bg;
  preview.style.color = textMain;
  preview.style.borderColor = borderCol;

  preview.innerHTML = `
    <div class="mockup-navbar" style="background:${surface}; border-bottom: 1px solid ${borderCol};">
      <div class="flex-row center-start gap12 wrap">
        <div class="flex-row center-start gap8">
          <span class="mockup-brand-dot" style="background:${multiBlendGradient};"></span>
          <strong class="bold700" style="color:${textMain};">Marca Studio</strong>
          <span class="mockup-micro-pill" style="background:${accent}1f; color:${readableAccent}; border:1px solid ${accent}44;">${isMultiSeed ? `${roleEntries.length} Semillas` : escapeHtml(system.name)}</span>
        </div>
        <nav class="mockup-nav-pills" aria-label="Navegación simulada">
          ${navHtml}
        </nav>
      </div>
      <div class="flex-row center-start gap10 wrap">
        <div class="mockup-search-fake" style="background:${surfaceAlt}; border:1px solid ${borderCol}; color:${textMuted};">
          <span>Buscar...</span>
          <kbd class="mockup-kbd" style="background:${surface}; border:1px solid ${borderCol}; color:${textMuted};">⌘K</kbd>
        </div>
        <span class="mockup-bell-btn" title="Notificaciones" style="background:${surfaceAlt}; border:1px solid ${borderCol}; color:${textMain};">
          <span class="mockup-bell-dot" style="background:${accent};"></span>
          🔔
        </span>
        <span class="mockup-avatar-sm bold700" style="background:${secondary}; color:${secondaryText};">EA</span>
        <span class="mockup-btn-sm bold600" style="background:${primary}; color:${primaryText};">Publicar</span>
      </div>
    </div>

    <div class="mockup-seed-strip" style="background:${surface}; border-bottom:1px solid ${borderCol};">
      <div class="mockup-seed-strip-top">
        <div class="flex-row center-start gap8 wrap">
          <strong style="font-size:12px; color:${textMain};">${isMultiSeed ? "Combinación Activa de Semillas:" : `Anclas de ${escapeHtml(system.name)}:`}</strong>
          <div class="mockup-seed-pills-list">${seedStripPillsHtml}</div>
        </div>
        <span class="mockup-micro-pill" style="background:${surfaceAlt}; color:${textMuted}; border:1px solid ${borderCol};">
          ${modeSummaryText}
        </span>
      </div>
      <div class="mockup-ratio-bar" style="background:${surfaceAlt};" aria-label="Proporción cromática sugerida en interfaz">
        ${ratioBarHtml}
      </div>
    </div>

    <div class="mockup-kpi-grid">
      <div class="mockup-mini-stat" style="background:${surface}; border: 1px solid ${borderCol}; border-top: 3px solid ${primary};">
        <div class="flex-row center-between gap8">
          <span class="mockup-stat-label" style="color:${textMuted};">Ejemplo conversión (${isMultiSeed ? "S1" : "Base"})</span>
          ${/* unslop-anything-ignore invented-stat */""}<span class="mockup-status-pill medium font-mono tabular-nums" style="background:${semSuccess}1c; color:${readableSuccess};">+6.2%</span>
        </div>
        <strong class="mockup-metric-val semibold font-mono tabular-nums" style="color:${readablePrimary};">${kpiValue}</strong>
        <span class="mockup-kpi-sub" style="color:${textMuted};">${kpiSub}</span>
        <div class="mockup-bar-track" style="background:${surfaceAlt};">
          <div style="width:${mockupInteractiveState.billing === "yearly" ? "84%" : "72%"}; height:100%; background:${multiBlendGradient}; border-radius:999px;"></div>
        </div>
      </div>

      <div class="mockup-mini-stat" style="background:${surface}; border: 1px solid ${borderCol}; border-top: 3px solid ${secondary};">
        <div class="flex-row center-between gap8">
          <span class="mockup-stat-label" style="color:${textMuted};">Actividad 7d (${isMultiSeed ? "Todas" : escapeHtml(system.name)})</span>
          <span class="mockup-kpi-sub bold600" style="color:${readableSecondary};">1,420</span>
        </div>
        <svg viewBox="0 0 158 56" class="mockup-spark-svg" role="img" aria-label="Gráfico semanal con el sistema de color activo">
          ${svgBars}
        </svg>
      </div>

      <div class="mockup-mini-stat" style="background:${surface}; border: 1px solid ${borderCol}; border-top: 3px solid ${accent};">
        <div class="flex-row center-between gap8">
          <span class="mockup-stat-label" style="color:${textMuted};">Tokens Activos</span>
          <span class="mockup-status-pill bold600" style="background:${accent}1c; color:${readableAccent};">${isMultiSeed ? `${roleEntries.length} seeds` : escapeHtml(system.name)}</span>
        </div>
        <strong class="mockup-metric-val bold800" style="color:${textMain};">${colors.length} tonos</strong>
        <div class="mockup-token-dots-row">
          ${tokenDotsHtml}
        </div>
      </div>
    </div>

    <div class="mockup-body-grid">
      <div class="mockup-main-col">
        <div class="mockup-hero-card" style="background:${surface}; border: 1px solid ${borderCol};">
          <div class="flex-row center-start gap8 wrap">
            <span class="mockup-badge" style="background:${secondary}1f; color:${readableSecondary}; border: 1px solid ${readableSecondary}44;">
              ${modeSummaryText}
            </span>
            <span class="mockup-badge" style="background:${accent}1c; color:${readableAccent}; border: 1px solid ${accent}44;">
              ✓ WCAG Verificado
            </span>
          </div>
          <h4 class="mockup-hero-heading bold800" style="color:${textMain};">Diseño coherente con ${isMultiSeed ? `tus ${roleEntries.length} semillas` : `tu armonía ${escapeHtml(system.name)}`}</h4>
          <p class="mockup-hero-desc" style="color:${textMuted};">
            ${isMultiSeed
              ? "Cada semilla cumple un rol fijo en botones, superficies, gráficos y tarjetas; los neutrales y semánticos permanecen anclados a la Semilla 1."
              : "Cambia la armonía activa arriba para previsualizar cómo se transforman botones, superficies, texto y acentos en tiempo real."}
          </p>
          <div class="flex-row gap10 wrap">
            <button type="button" class="mockup-btn-primary bold600" style="background:${primary}; color:${primaryText};">Acción Principal</button>
            <button type="button" class="mockup-btn-outline bold600" style="background:${secondary}1a; border-color:${readableSecondary}; color:${readableSecondary};">Secundaria</button>
            <button type="button" class="mockup-btn-ghost bold600" style="background:${accent}22; border:1px solid ${accent}55; color:${readableAccent};">Acento</button>
          </div>
          <div class="mockup-type-strip" style="background:${surfaceAlt}; border:1px solid ${borderCol};">
            <div>
              <span class="mockup-type-kicker" style="color:${textMuted};">Superficies & Texto</span>
              <div class="bold700" style="color:${textMain};">Body ${escapeHtml(bg)} · Texto ${escapeHtml(textMain)}</div>
            </div>
            <div class="flex-row center-start gap6 wrap">
              <span class="mockup-elevation-chip" style="background:${bg}; border:1px solid ${borderCol}; color:${textMain};">Body</span>
              <span class="mockup-elevation-chip" style="background:${primary}1c; border:1px solid ${readablePrimary}44; color:${readablePrimary};">Primario</span>
              <span class="mockup-elevation-chip" style="background:${secondary}1c; border:1px solid ${readableSecondary}44; color:${readableSecondary};">Secundario</span>
              <span class="mockup-elevation-chip" style="background:${accent}1c; border:1px solid ${readableAccent}44; color:${readableAccent};">Acento</span>
            </div>
          </div>
        </div>

        <div class="mockup-table-card" style="background:${surface}; border: 1px solid ${borderCol};">
          <div class="mockup-card-head">
            <strong class="bold700" style="color:${textMain};">Módulos por Rol Cromático</strong>
            <span class="mockup-micro-pill" style="background:${surfaceAlt}; color:${textMuted};">${activityRows.length} módulos</span>
          </div>
          <div class="mockup-list-body">
            ${tableRowsHtml}
          </div>
        </div>
      </div>

      <div class="mockup-side-cards">
        <div class="mockup-controls-card" style="background:${surface}; border: 1px solid ${borderCol};">
          <div class="mockup-card-head mb10">
            <strong class="bold700" style="color:${textMain};">Controles & Formulario</strong>
            <div class="mockup-segmented" style="background:${surfaceAlt}; border:1px solid ${borderCol};">
              <button type="button" class="mockup-seg-btn" data-mockup-billing="monthly" style="background:${mockupInteractiveState.billing === "monthly" ? primary : "transparent"}; color:${mockupInteractiveState.billing === "monthly" ? primaryText : textMuted};">Mensual</button>
              <button type="button" class="mockup-seg-btn" data-mockup-billing="yearly" style="background:${mockupInteractiveState.billing === "yearly" ? secondary : "transparent"}; color:${mockupInteractiveState.billing === "yearly" ? secondaryText : textMuted};">Anual</button>
            </div>
          </div>

          <div class="mockup-field-group">
            <label class="mockup-field-label bold600" style="color:${textMain};">Nombre del proyecto</label>
            <input type="text" class="mockup-input" value="Coloristia Design System" readonly aria-label="Ejemplo de campo de texto" style="background:${bg}; color:${textMain}; border:1.5px solid ${readablePrimary};" />
            <span class="mockup-field-hint" style="color:${readableSuccess};">✓ Listo para exportar en tokens CSS</span>
          </div>

          <div class="mockup-switches-stack">
            ${renderToggle("syncTokens", "Sincronizar neutros 50–950", mockupInteractiveState.syncTokens, primaryTok)}
            ${renderToggle("contrastAlerts", "Verificador WCAG automático", mockupInteractiveState.contrastAlerts, secondaryTok)}
          </div>

          <div class="mockup-tags-row">
            ${tagsHtml}
          </div>
        </div>

        <div class="mockup-alerts-stack">
          <div class="mockup-alert-row" style="background:${semSuccess}1a; border-left: 4px solid ${semSuccess}; color:${textMain};">
            <strong style="color:${readableSuccess};">✓ Éxito:</strong> ${escapeHtml(semSuccess)}
          </div>
          <div class="mockup-alert-row" style="background:${semWarning}1a; border-left: 4px solid ${semWarning}; color:${textMain};">
            <strong style="color:${readableWarning};">▲ Alerta:</strong> ${escapeHtml(semWarning)}
          </div>
          <div class="mockup-alert-row" style="background:${semDanger}1a; border-left: 4px solid ${semDanger}; color:${textMain};">
            <strong style="color:${readableDanger};">✕ Peligro:</strong> ${escapeHtml(semDanger)}
          </div>
          <div class="mockup-alert-row" style="background:${surface}; border: 1px solid ${borderCol}; border-left: 4px solid ${primary}; color:${textMain};">
            <div class="flex-row center-between gap8 wrap">
              <span><strong>Gradiente Activo</strong></span>
              <span style="display:inline-block; width:96px; height:8px; border-radius:999px; background:${multiBlendGradient};"></span>
            </div>
          </div>
        </div>
      </div>
    </div>
  `;
}

/**
 * Selecciona hasta maxSamples colores distribuidos uniformemente de principio a fin de la paleta.
 *
 * @param {Array<Object>} colors Lista completa de colores de la paleta activa.
 * @param {number} [maxSamples=7] Máximo de muestras para la matriz y el simulador.
 * @returns {Array<Object>}
 */
function sampleDistributedColors(colors, maxSamples = 7) {
  if (!Array.isArray(colors) || colors.length === 0) return [];

  const unique = [];
  const seenHex = new Set();
  for (const item of colors) {
    if (!item || !item.hex || seenHex.has(item.hex)) continue;
    seenHex.add(item.hex);
    unique.push(item);
  }

  if (unique.length <= maxSamples) return unique;

  const sampled = [];
  const lastIdx = unique.length - 1;
  for (let i = 0; i < maxSamples; i++) {
    const idx = Math.round((i * lastIdx) / (maxSamples - 1));
    sampled.push(unique[idx]);
  }
  return sampled;
}

/**
 * Renderiza la vista 5: Matriz WCAG N×N y Simulador de Daltonismo.
 *
 * @param {Object} paletteInfo { key, name, colors }.
 */
function renderWcagMatrixAndVisionView(system) {
  const matrixWrap = document.getElementById("wcagMatrixWrapper");
  const visionGrid = document.getElementById("visionSimGrid");

  let candidateColors = Array.isArray(system.colors) ? system.colors : [];
  if (system.workspace === "multi-seed" && Array.isArray(system.roles) && system.roles.length > 0) {
    const seedObjs = system.roles.map((r, i) => {
      const rgb = hexToRgb(r.hex) || { r: 196, g: 33, b: 39 };
      return buildColorObject(rgb.r, rgb.g, rgb.b, i, 0);
    });
    candidateColors = [...seedObjs, ...candidateColors];
  }
  const sampleColors = sampleDistributedColors(candidateColors, 7);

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
        <thead><tr><th class="matrix-axis-head textc">Fondo \\ Texto</th>${headerCells}</tr></thead>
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
export function renderActiveViewMode(harmonyData, precomputedSystem = null) {
  const isMulti = state.activeWorkspace === "multi-seed";
  let activeView = isMulti ? (state.multi.viewMode || "composer") : (state.single.viewMode || "strips");

  if (isMulti && (activeView === "columns" || activeView === "wheel")) {
    activeView = "composer";
    state.multi.viewMode = "composer";
  } else if (!isMulti && (activeView === "composer" || activeView === "columns" || activeView === "wheel")) {
    activeView = "strips";
    state.single.viewMode = "strips";
  }
  state.viewMode = activeView;

  // En Estudio de Paletas la rueda cromática SVG se mantiene siempre visible y sincronizada
  if (!isMulti && (isPremiumMode() || can("palette.view.wheel"))) {
    renderColorWheelView(harmonyData);
  }

  const isComposerView = isMulti && activeView === "composer";
  const harmoniesGrid = document.getElementById("harmoniesGrid");
  const viewModesRoot = document.getElementById("viewModesContainer");

  document.querySelectorAll("[data-view-mode]").forEach((btn) => {
    const isActive = btn.dataset.viewMode === activeView;
    btn.classList.toggle("is-active", isActive);
    btn.classList.toggle("back6", isActive);
    btn.classList.toggle("textw", isActive);
    btn.classList.toggle("bold600", isActive);
    btn.classList.toggle("textc", !isActive);
    btn.setAttribute("aria-selected", isActive ? "true" : "false");
    btn.setAttribute("tabindex", isActive ? "0" : "-1");
  });

  // En Estudio de Paletas la paleta seleccionada vive siempre visible en el menú lateral
  if (harmoniesGrid) {
    harmoniesGrid.hidden = isMulti;
    harmoniesGrid.classList.toggle("is-view-hidden", isMulti);
    harmoniesGrid.style.display = isMulti ? "none" : "";
  }

  if (!viewModesRoot) return;
  viewModesRoot.style.display = isComposerView ? "none" : "block";

  if (isComposerView) return;

  const panels = {
    strips: "viewPanelStrips",
    mockup: "viewPanelMockup",
    matrix: "viewPanelMatrix"
  };

  Object.entries(panels).forEach(([key, id]) => {
    const el = document.getElementById(id);
    if (!el) return;
    if (key === activeView) {
      el.style.display = key === "strips" ? "flex" : "block";
    } else {
      el.style.display = "none";
    }
  });

  const system = precomputedSystem || getActiveColorSystem(harmonyData);
  if (activeView === "strips") renderStripsView(system);
  else if (activeView === "mockup") renderUiMockupView(system);
  else if (activeView === "matrix") renderWcagMatrixAndVisionView(system);
}

/**
 * Inicializa eventos de conmutador de 5 vistas, arrastre en rueda SVG, mockup y daltonismo.
 */
export function initViewModesControls() {
  if (typeof window !== "undefined") {
    if (window.__colorViewsInitialized) return;
    window.__colorViewsInitialized = true;
  }

  const switcher = document.getElementById("viewModesSwitcher");
  document.querySelectorAll("[data-view-mode]").forEach((btn) => {
    btn.addEventListener("click", () => setViewMode(btn.dataset.viewMode));
  });

  // Navegación por teclado WAI-ARIA para tablist (#viewModesSwitcher)
  if (switcher) {
    switcher.addEventListener("keydown", (e) => {
      if (!["ArrowLeft", "ArrowRight", "Home", "End"].includes(e.key)) return;
      const visibleTabs = Array.from(switcher.querySelectorAll('[role="tab"]'))
        .filter((t) => !t.hidden && !t.classList.contains("hidden"));
      if (visibleTabs.length < 2) return;
      const idx = visibleTabs.indexOf(document.activeElement);
      if (idx === -1) return;
      e.preventDefault();
      let nextIdx = idx;
      if (e.key === "ArrowRight") nextIdx = (idx + 1) % visibleTabs.length;
      else if (e.key === "ArrowLeft") nextIdx = (idx - 1 + visibleTabs.length) % visibleTabs.length;
      else if (e.key === "Home") nextIdx = 0;
      else if (e.key === "End") nextIdx = visibleTabs.length - 1;
      const targetTab = visibleTabs[nextIdx];
      targetTab.focus();
      setViewMode(targetTab.dataset.viewMode);
    });
  }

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
      const nextHex = rgbToHex(newRgb.r, newRgb.g, newRgb.b);
      if (typeof scheduleLiveSeedColor === "function") {
        scheduleLiveSeedColor(nextHex, true, commit);
      } else {
        setSeedColor(nextHex, true, { skipHistory: !commit, isLiveDrag: !commit });
      }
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
      mockupToggle.textContent = next === "dark" ? "Tema claro" : "Tema oscuro";
      refreshUiMockupOnly();
    });
  }

  // Selector de Simulador de Daltonismo
  const visionSelect = document.getElementById("visionFilterSelect");
  if (visionSelect) {
    visionSelect.value = state.visionFilter || "none";
    visionSelect.addEventListener("change", (e) => {
      state.visionFilter = e.target.value;
      const data = generateAllHarmonies(state.currentColor, getEffectiveVariations(), "family", state.colorEngine);
      renderWcagMatrixAndVisionView(getActivePaletteForView(data));
    });
  }
}

/**
 * Punto de entrada del módulo `colorViews` para el cargador JS del framework.
 *
 * @function colorViews
 * @description Inicializa de forma idempotente los controles de vistas alternativas de Coloristia.
 * @returns {void}
 */
export function colorViews() {
  initViewModesControls();
}
