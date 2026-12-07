/**
 * @file colorCombiner.js
 * @description Compositor Multi-Semilla de Coloristia (Puente Perceptual OKLCH,
 * Sistema UI 60-30-10, Armonización Cruzada 3+ semillas y gestión de semillas en HeroSeed).
 */

const SEED_ROLE_LABELS = {
  primary: "Primario · 60%",
  secondary: "Secundario · 30%",
  accent: "Acento · 10%"
};

/**
 * Devuelve el límite máximo de semillas permitidas en HeroSeed según rol/capacidad.
 *
 * @returns {number}
 */
export function getMaxHeroSeedsAllowed() {
  if (can("seeds.multi.pro")) return 10;
  if (can("seeds.multi.basic")) return 8;
  return 3;
}

/**
 * Devuelve el límite de semillas combinables en el compositor según capacidad.
 *
 * @returns {number}
 */
export function getMaxCombinerSeedsAllowed() {
  return can("seeds.multi.pro") ? 6 : 2;
}

/**
 * Calcula un color armónico sugerido para una nueva semilla según las existentes.
 *
 * @returns {string}
 */
function suggestNextSeedHex() {
  const baseHex = state.seeds[0]?.hex || state.currentColor || "#C42127";
  const lch = hexToOklch(baseHex) || { L: 0.58, C: 0.18, h: 15 };
  const shift = state.seeds.length === 1 ? 150 : state.seeds.length * 110;
  return oklchToHex(Math.max(0.45, Math.min(0.75, lch.L)), Math.max(0.14, lch.C), normHue(lch.h + shift));
}

/**
 * Agrega una nueva semilla al compositor multi-semilla respetando límites por rol.
 *
 * @param {string|null} [hex=null] Color HEX opcional.
 */
export function addStudioSeed(hex = null) {
  const maxHero = getMaxHeroSeedsAllowed();
  const maxComb = getMaxCombinerSeedsAllowed();

  if (state.seeds.length >= maxHero) {
    showToast(`Has alcanzado el máximo de ${maxHero} semillas en esta composición.`, "info");
    return;
  }

  if (state.seeds.length >= maxComb && !can("seeds.multi.pro")) {
    if (isStudioExtendedVisible()) {
      showToast("Combinar 3 o más semillas está disponible en Modo Premium.", "info");
      if (typeof openPremiumTeaserModal === "function") {
        openPremiumTeaserModal("Compositor Multi-Semilla de 3+ Colores y Armonización Cruzada");
      }
    } else {
      showToast("Puedes combinar hasta 2 semillas simultáneamente en el compositor.", "info");
    }
    return;
  }

  const nextHex = normalizeHex6(hex) || suggestNextSeedHex();
  const idx = state.seeds.length;
  const role = idx === 0 ? "primary" : (idx === 1 ? "secondary" : "accent");
  const name = idx === 0 ? "Primario" : (idx === 1 ? "Secundario" : `Acento ${idx - 1}`);

  state.seeds.push({
    id: `seed-${Date.now()}-${idx}`,
    hex: nextHex,
    name,
    role,
    locked: false
  });
  state.activeSeedIndex = state.seeds.length - 1;
  state.currentColor = nextHex;

  if (state.combineMode === "single" && state.seeds.length >= 2) {
    state.combineMode = "roles";
  }

  syncPickerFromColor(nextHex);
  renderHarmonies();
}

/**
 * Elimina una semilla del compositor (mínimo 1 semilla activa).
 *
 * @param {number} index Índice de semilla.
 */
export function removeStudioSeed(index) {
  if (state.seeds.length <= 1 || index < 0 || index >= state.seeds.length) return;
  closeColorPicker();
  state.seeds.splice(index, 1);

  if (state.activeSeedIndex >= state.seeds.length) {
    state.activeSeedIndex = state.seeds.length - 1;
  }
  state.currentColor = state.seeds[state.activeSeedIndex]?.hex || state.defaultColor;
  if (state.seeds.length <= 1) {
    state.combineMode = "single";
  }

  syncPickerFromColor(state.currentColor);
  renderHarmonies();
}

/**
 * Alterna el bloqueo (Lock) de una semilla para que no cambie al generar colores aleatorios.
 *
 * @param {number} index Índice de la semilla.
 */
export function toggleSeedLock(index) {
  const seed = state.seeds[index];
  if (!seed) return;
  seed.locked = !seed.locked;
  renderHeroSeed();
  saveWorkspaceToStorage();
  showToast(seed.locked ? `Semilla ${seed.hex} bloqueada.` : `Semilla ${seed.hex} desbloqueada.`, "info");
}

/**
 * Cambia el modo de combinación multi-semilla.
 *
 * @param {string} mode 'single' | 'bridge' | 'roles' | 'cross'
 */
export function setCombineMode(mode) {
  if (mode === "cross" && !can("seeds.multi.pro")) {
    if (isStudioExtendedVisible()) {
      showToast("La Armonización Cruzada está disponible en Modo Premium.", "info");
      if (typeof openPremiumTeaserModal === "function") {
        openPremiumTeaserModal("Armonización Cruzada Multi-Semilla");
      }
    } else {
      showToast("Modo de combinación no disponible.", "info");
    }
    const sel = document.getElementById("combineModeSelect");
    if (sel) sel.value = state.combineMode;
    return;
  }

  if (mode !== "single" && state.seeds.length < 2) {
    if (can("seeds.multi.basic") || can("seeds.multi.pro")) {
      addStudioSeed();
    } else {
      showToast("Agrega una segunda semilla (o inicia sesión gratis) para combinar paletas.", "info");
      return;
    }
  }

  state.combineMode = mode;
  renderHarmonies();
}

/**
 * Genera una paleta combinada a partir de 2 o más semillas usando interpolación perceptual OKLCH,
 * sistema 60-30-10 o armonización cruzada.
 *
 * @param {Array<Object>} seeds Lista de semillas.
 * @param {string} combineMode 'single' | 'bridge' | 'roles' | 'cross'
 * @param {number} [variations=12] Cantidad total de tonos.
 * @param {string} [engine='hsv'] Motor cromático.
 * @returns {{title: string, description: string, colors: Array<Object>}}
 */
export function generateCombinedPalette(seeds, combineMode, variations = 12, engine = "hsv") {
  const activeSeeds = (seeds && seeds.length > 0)
    ? seeds
    : [{ hex: state.currentColor, role: "primary" }];
  const N = Math.max(6, Math.min(20, Math.round(variations)));

  if (activeSeeds.length === 1 || combineMode === "single") {
    const rgb = hexToRgb(activeSeeds[0].hex) || { r: 196, g: 33, b: 39 };
    const hsv = rgbToHsvNorm(rgb.r, rgb.g, rgb.b);
    return {
      title: "Semilla Única",
      description: "Escala armónica basada en el color primario activo.",
      colors: generatePalette(hsv.h, hsv.s, hsv.v, state.activeHarmony || "monochromatic", N, "family", engine, activeSeeds[0].hex)
    };
  }

  if (combineMode === "bridge") {
    const colors = [];
    const segCount = activeSeeds.length - 1;
    for (let i = 0; i < N; i++) {
      const globalT = N === 1 ? 0 : i / (N - 1);
      const scaled = globalT * segCount;
      const segIdx = Math.min(segCount - 1, Math.floor(scaled));
      const localT = scaled - segIdx;

      const lchA = hexToOklch(activeSeeds[segIdx].hex) || { L: 0.55, C: 0.16, h: 0 };
      const lchB = hexToOklch(activeSeeds[segIdx + 1].hex) || { L: 0.65, C: 0.16, h: 180 };

      // Interpolación por el arco de matiz más corto en OKLCH
      let dh = lchB.h - lchA.h;
      if (dh > 180) dh -= 360;
      if (dh < -180) dh += 360;

      const L = lchA.L + (lchB.L - lchA.L) * localT;
      const C = lchA.C + (lchB.C - lchA.C) * localT;
      const h = normHue(lchA.h + dh * localT);
      const rgb = oklchToRgb(L, C, h);
      const obj = buildColorObject(rgb.r, rgb.g, rgb.b, segIdx, i);
      obj.roleTag = localT < 0.35 ? activeSeeds[segIdx].role : (localT > 0.65 ? activeSeeds[segIdx + 1].role : "bridge");
      colors.push(obj);
    }

    return {
      title: "Puente Perceptual (OKLCH)",
      description: `Transición perceptual uniforme entre ${activeSeeds.length} semillas sin zonas grises apagadas.`,
      colors
    };
  }

  if (combineMode === "roles") {
    // Sistema UI 60-30-10
    const primaryCount = Math.max(2, Math.round(N * 0.6));
    const secondaryCount = Math.max(1, Math.round(N * 0.3));
    const accentCount = Math.max(1, N - primaryCount - secondaryCount);

    const s1 = activeSeeds[0];
    const s2 = activeSeeds[1] || activeSeeds[0];
    const s3 = activeSeeds[2] || activeSeeds[1] || activeSeeds[0];

    const sampleSeedScale = (seedHex, count, roleTag) => {
      const rgb = hexToRgb(seedHex) || { r: 196, g: 33, b: 39 };
      const hsv = rgbToHsvNorm(rgb.r, rgb.g, rgb.b);
      const scale = generatePalette(hsv.h, hsv.s, hsv.v, "monochromatic", Math.max(6, count), "family", engine, seedHex);
      const out = [];
      for (let i = 0; i < count; i++) {
        const pickIdx = count === 1 ? Math.floor(scale.length / 2) : Math.round((i / (count - 1)) * (scale.length - 1));
        const item = { ...scale[pickIdx], roleTag };
        out.push(item);
      }
      return out;
    };

    return {
      title: "Sistema UI 60–30–10",
      description: "Distribución arquitectónica: 60% Primario dominante, 30% Secundario de soporte y 10% Acento focal.",
      colors: [
        ...sampleSeedScale(s1.hex, primaryCount, "60% Primario"),
        ...sampleSeedScale(s2.hex, secondaryCount, "30% Secundario"),
        ...sampleSeedScale(s3.hex, accentCount, "10% Acento")
      ]
    };
  }

  // Modo 'cross': Armonización Cruzada (Pro)
  const colors = [];
  const perSeed = Math.max(2, Math.floor(N / activeSeeds.length));
  activeSeeds.forEach((seed, sIdx) => {
    const lch = hexToOklch(seed.hex) || { L: 0.58, C: 0.16, h: 0 };
    const nextSeedLch = hexToOklch(activeSeeds[(sIdx + 1) % activeSeeds.length].hex) || lch;
    for (let k = 0; k < perSeed && colors.length < N; k++) {
      const ratio = perSeed === 1 ? 0.5 : k / (perSeed - 1);
      const L = 0.28 + 0.64 * ratio;
      // Micro-atracción hacia el matiz de la siguiente semilla para coherencia cruzada
      let dh = nextSeedLch.h - lch.h;
      if (dh > 180) dh -= 360;
      if (dh < -180) dh += 360;
      const h = normHue(lch.h + dh * 0.14 * ratio);
      const C = Math.max(0.05, lch.C * (0.55 + 0.55 * Math.sin(Math.PI * (0.2 + 0.65 * ratio))));
      const rgb = oklchToRgb(L, C, h);
      const obj = buildColorObject(rgb.r, rgb.g, rgb.b, sIdx, k);
      obj.roleTag = SEED_ROLE_LABELS[seed.role] || seed.name;
      colors.push(obj);
    }
  });

  while (colors.length < N) {
    const lch0 = hexToOklch(activeSeeds[0].hex) || { L: 0.6, C: 0.16, h: 0 };
    const rgb = oklchToRgb(0.88, lch0.C * 0.35, lch0.h);
    const obj = buildColorObject(rgb.r, rgb.g, rgb.b, 0, colors.length);
    obj.roleTag = "Highlight";
    colors.push(obj);
  }

  return {
    title: "Armonización Cruzada",
    description: `Cohesión perceptual entre ${activeSeeds.length} semillas en espacio OKLCH.`,
    colors
  };
}

/**
 * Renderiza el riel de múltiples semillas dentro de HeroSeed con badges de rol y controles Lock/Remove.
 *
 * @param {HTMLElement} seedsTrack Contenedor #heroSeedsTrack.
 */
export function renderMultiSeedTrack(seedsTrack) {
  if (!seedsTrack) return;

  const canAddMore = state.seeds.length < getMaxHeroSeedsAllowed();
  const cardsHtml = state.seeds.map((seed, idx) => {
    const isAct = idx === state.activeSeedIndex;
    const roleLabel = idx === 0 ? "Primario" : (idx === 1 ? "Secundario" : `Acento ${idx - 1}`);
    return `
      <div class="hero-seed-item hero-multi-seed-item ${isAct ? "is-active-seed" : ""}" data-seed-index="${idx}">
        <div class="hero-seed-card-head">
          <span class="seed-role-badge">${escapeHtml(roleLabel)}</span>
          <div class="hero-seed-mini-actions">
            <button type="button"
                    class="seed-mini-btn ${seed.locked ? "is-locked" : ""}"
                    data-multi-action="lock"
                    data-seed-index="${idx}"
                    title="${seed.locked ? "Soltar semilla" : "Fijar semilla"}"
                    aria-label="Fijar semilla">
              ${getPinIconSvg(seed.locked)}
            </button>
            ${state.seeds.length > 1 ? `
              <button type="button"
                      class="seed-mini-btn seed-remove-btn"
                      data-multi-action="remove"
                      data-seed-index="${idx}"
                      title="Eliminar semilla"
                      aria-label="Eliminar semilla">&times;</button>
            ` : ""}
          </div>
        </div>
        <button type="button"
                class="hero-color-circle ${isAct ? "hero-circle-active" : ""}"
                data-multi-action="select"
                data-seed-index="${idx}"
                data-hex="${seed.hex}"
                style="background-color: ${seed.hex}; cursor: pointer;"
                title="${escapeHtml(roleLabel)} (${seed.hex})">
        </button>
        <div class="hero-seed-label-wrap">
          <button type="button"
                  class="hero-seed-hex-btn font-mono"
                  data-multi-action="select"
                  data-seed-index="${idx}">${seed.hex}</button>
          <div class="hero-seed-underline"></div>
        </div>
      </div>
    `;
  }).join("");

  const addHtml = canAddMore ? `
    <div class="hero-seed-item hero-add-seed-wrap">
      <button type="button" id="heroAddSeedBtn" class="hero-add-seed-circle" data-multi-action="add" title="Agregar nueva semilla al compositor">+</button>
      <span class="hero-add-seed-label text-muted">+ Seed</span>
    </div>
  ` : "";

  seedsTrack.innerHTML = cardsHtml + addHtml;
  seedsTrack.querySelectorAll(".hero-color-circle").forEach((circle) => {
    const hex = circle.dataset.hex;
    const isAct = circle.classList.contains("hero-circle-active");
    if (hex) applySwatchShadow(circle, hex, isAct);
  });
}

/**
 * Maneja eventos de clic dentro de #heroSeedsTrack para el modo multi-semilla.
 *
 * @param {Event} e Evento click.
 * @returns {boolean} True si el evento fue manejado.
 */
export function handleMultiSeedClick(e) {
  const target = e.target.closest("[data-multi-action]");
  if (!target) return false;

  e.stopPropagation();
  const action = target.dataset.multiAction;
  const idx = Number(target.dataset.seedIndex);

  if (action === "add") {
    addStudioSeed();
    return true;
  }
  if (action === "lock") {
    toggleSeedLock(idx);
    return true;
  }
  if (action === "remove") {
    removeStudioSeed(idx);
    return true;
  }
  if (action === "select" && state.seeds[idx]) {
    if (state.activeSeedIndex !== idx) {
      closeColorPicker();
      state.activeSeedIndex = idx;
      state.currentColor = state.seeds[idx].hex;
      syncPickerFromColor(state.currentColor);
      renderHarmonies();
    } else {
      toggleColorPicker(target);
    }
    return true;
  }

  return false;
}

/**
 * Renderiza el bloque del Compositor Multi-Semilla dentro de la sección de armonías.
 */
export function renderCombinedPalettePanel() {
  const panel = document.getElementById("multiSeedComposerPanel");
  const grid = document.getElementById("multiSeedResultGrid");
  const titleEl = document.getElementById("multiSeedResultTitle");
  const descEl = document.getElementById("multiSeedResultDesc");
  const modeSelect = document.getElementById("combineModeSelect");
  if (!panel || !grid) return;

  if (modeSelect && modeSelect.value !== state.combineMode) {
    modeSelect.value = state.combineMode;
  }

  if (state.seeds.length <= 1 && state.combineMode === "single") {
    panel.style.display = "none";
    return;
  }

  panel.style.display = "flex";
  const result = generateCombinedPalette(state.seeds, state.combineMode, state.variations, state.colorEngine);

  if (titleEl) titleEl.textContent = result.title;
  if (descEl) descEl.textContent = result.description;

  grid.innerHTML = "";
  result.colors.forEach((c, idx) => {
    const formatted = formatColorValue(c, state.colorSystem);
    const chip = document.createElement("button");
    chip.type = "button";
    chip.className = "color-card multi-seed-result-card";
    chip.style.backgroundColor = c.hex;
    chip.style.color = c.textColor;
    chip.innerHTML = `
      <span class="color-value font-mono">${formatted}</span>
      ${c.roleTag ? `<span class="multi-seed-role-tag">${escapeHtml(c.roleTag)}</span>` : ""}
    `;
    chip.title = `${c.name} (${formatted}) — Clic para copiar`;
    chip.addEventListener("click", () => copyToClipboard(formatted));
    grid.appendChild(chip);
  });
}

/**
 * Inicializa los controles de la barra multi-semilla (botón + Seed y selector de modo).
 */
export function initMultiSeedControls() {
  const addBtn = document.getElementById("toolbarAddSeedBtn");
  const modeSelect = document.getElementById("combineModeSelect");

  if (addBtn) {
    addBtn.addEventListener("click", () => addStudioSeed());
  }

  if (modeSelect) {
    modeSelect.value = state.combineMode;
    modeSelect.addEventListener("change", (e) => setCombineMode(e.target.value));
  }
}
