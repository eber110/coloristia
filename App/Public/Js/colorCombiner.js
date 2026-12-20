/**
 * @file colorCombiner.js
 * @module colorCombiner
 * @description Compositor Multi-Semilla de Coloristia (Puente Perceptual OKLCH,
 * Sistema UI 60-30-10, Armonización Cruzada 3+ semillas y gestión de semillas en HeroSeed).
 */

const SEED_ROLE_LABELS = {
  primary: "Primario · 60%",
  secondary: "Secundario · 30%",
  accent: "Acento · 10%"
};

/**
 * Devuelve el límite máximo de semillas visuales permitidas en HeroSeed (3 normal, 6 Pro).
 *
 * @returns {number}
 */
export function getMaxHeroSeedsAllowed() {
  return getMaxSeedsLimit();
}

/**
 * Devuelve el límite máximo de semillas combinables en el compositor (3 normal, 6 Pro).
 *
 * @returns {number}
 */
export function getMaxCombinerSeedsAllowed() {
  return getMaxSeedsLimit();
}

/**
 * Calcula un color armónico sugerido para una nueva semilla según las existentes.
 *
 * @returns {string}
 */
function suggestNextSeedHex() {
  const list = state.multi?.seeds?.length ? state.multi.seeds : state.seeds;
  const baseHex = list[0]?.hex || state.currentColor || "#C42127";
  const lch = hexToOklch(baseHex) || { L: 0.58, C: 0.18, h: 15 };
  const shift = list.length === 1 ? 150 : list.length * 110;
  return oklchToHex(Math.max(0.45, Math.min(0.75, lch.L)), Math.max(0.14, lch.C), normHue(lch.h + shift));
}

/**
 * Agrega una nueva semilla al Estudio Multi-Semilla respetando los límites:
 * máximo 3 para usuarios normales y máximo 6 para usuarios Premium.
 *
 * @param {string|null} [hex=null] Color HEX opcional.
 */
export function addStudioSeed(hex = null) {
  if (state.activeWorkspace !== "multi-seed") return;
  ensureMultiSeedsMinimum(state.single.hex);
  const maxSeeds = getMaxSeedsLimit();

  if (state.multi.seeds.length >= maxSeeds) {
    if (!can("seeds.multi.pro")) {
      if (isStudioExtendedVisible() && typeof openPremiumTeaserModal === "function") {
        openPremiumTeaserModal(`Estudio Multi-Semilla de hasta ${MAX_SEEDS_PREMIUM} colores y Armonización Cruzada`);
      }
    }
    return;
  }

  closeColorPicker();
  const nextHex = normalizeHex6(hex) || suggestNextSeedHex();
  const idx = state.multi.seeds.length;
  const meta = getSeedRoleMeta(idx);

  state.multi.seeds.push({
    id: `seed-${Date.now()}-${idx}`,
    hex: nextHex,
    name: meta.name,
    role: meta.role,
    locked: false
  });
  state.multi.activeSeedIndex = state.multi.seeds.length - 1;
  syncWorkspaceMirrors();

  syncPickerFromColor(nextHex);
  renderHarmonies();
}

/**
 * Elimina una semilla del Estudio Multi-Semilla (mínimo 2 semillas activas).
 *
 * @param {number} index Índice de semilla.
 */
export function removeStudioSeed(index) {
  if (state.activeWorkspace !== "multi-seed") return;
  if (state.multi.seeds.length <= 2 || index < 0 || index >= state.multi.seeds.length) return;
  closeColorPicker();
  state.multi.seeds.splice(index, 1);

  // Renormalizar nombres/roles tras eliminar
  state.multi.seeds = state.multi.seeds.map((s, idx) => {
    const meta = getSeedRoleMeta(idx);
    return { ...s, name: meta.name, role: meta.role };
  });

  if (state.multi.activeSeedIndex >= state.multi.seeds.length) {
    state.multi.activeSeedIndex = state.multi.seeds.length - 1;
  }
  syncWorkspaceMirrors();

  syncPickerFromColor(state.currentColor);
  renderHarmonies();
}

/**
 * Alterna el bloqueo (Lock) de una semilla en Estudio Multi-Semilla para protegerla al aleatorizar.
 *
 * @param {number} index Índice de la semilla.
 */
export function toggleSeedLock(index) {
  if (state.activeWorkspace !== "multi-seed") return;
  const seed = state.multi.seeds[index];
  if (!seed) return;
  seed.locked = !seed.locked;
  syncWorkspaceMirrors();
  renderHeroSeed();
  saveWorkspaceToStorage();
}

/**
 * Cambia explícitamente la estrategia activa del Estudio Multi-Semilla ('roles' | 'bridge' | 'cross').
 *
 * @param {string} strategy Estrategia elegida.
 */
export function setActiveMultiStrategy(strategy) {
  const valid = ["roles", "bridge", "cross"].includes(strategy) ? strategy : "roles";
  if (valid === "cross" && !can("seeds.multi.pro")) {
    const select = document.getElementById("activeMultiStrategySelect");
    if (select) select.value = state.multi.activeStrategy;
    if (isStudioExtendedVisible() && typeof openPremiumTeaserModal === "function") {
      openPremiumTeaserModal("Armonización Cruzada Multi-Semilla (Pro)");
    }
    return;
  }

  state.multi.activeStrategy = valid;
  syncWorkspaceMirrors();
  const select = document.getElementById("activeMultiStrategySelect");
  if (select && select.value !== valid) {
    select.value = valid;
  }
  renderHarmonies();
}

/**
 * Compatibilidad: actualiza la estrategia activa en Multi-Semilla.
 */
export function setCombineMode(strategy = null) {
  if (state.activeWorkspace === "multi-seed") {
    setActiveMultiStrategy(strategy || state.multi.activeStrategy);
  }
}

/**
 * Genera nuevos colores aleatorios armónicos para TODAS las semillas no bloqueadas
 * del Estudio Multi-Semilla.
 */
export function randomizeMultiSeeds() {
  ensureMultiSeedsMinimum(state.single.hex);
  const baseHue = Math.floor(Math.random() * 360);
  const stepAngle = Math.round(360 / Math.max(2, state.multi.seeds.length));

  state.multi.seeds.forEach((seed, idx) => {
    if (seed.locked) return;
    const jitter = Math.floor((Math.random() - 0.5) * 34);
    const h = normHue(baseHue + idx * stepAngle + jitter);
    const s = Math.floor(62 + Math.random() * 30);
    const l = Math.floor(38 + Math.random() * 26);
    const rgb = hslToRgb(h, s, l);
    seed.hex = rgbToHex(rgb.r, rgb.g, rgb.b);
  });

  syncWorkspaceMirrors();
  syncPickerFromColor(state.currentColor);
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
    // Sistema UI 60-30-10 (suma exacta = N para cualquier valor de 6 a 20)
    const accentCount = Math.max(1, Math.round(N * 0.1));
    const secondaryCount = Math.max(1, Math.round(N * 0.3));
    const primaryCount = Math.max(1, N - secondaryCount - accentCount);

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
 * Renderiza el track de semillas en HeroSeed de forma estrictamente aislada por estudio:
 * - Estudio de Paletas: 1 sola esfera limpia (sin botón +, sin borrar).
 * - Estudio Multi-Semilla: 2–6 esferas con etiqueta de rol, pin de bloqueo, borrar solo si > 2 y botón +.
 *
 * @param {HTMLElement} seedsTrack Contenedor #heroSeedsTrack.
 */
export function renderHeroTrackForWorkspace(seedsTrack) {
  if (!seedsTrack) return;

  if (state.activeWorkspace !== "multi-seed") {
    const hex = state.single.hex || state.currentColor || "#C42127";
    seedsTrack.innerHTML = `
      <div id="heroDefaultSeedItem" class="hero-seed-item is-active-seed" data-seed-index="0">
        <button type="button"
                class="hero-color-circle hero-circle-active border-none focus-ring6"
                id="heroColorSwatch"
                data-multi-action="select"
                data-seed-index="0"
                data-hex="${hex}"
                style="background-color: ${hex};"
                title="Semilla principal ${hex} — Haz clic para abrir el selector"
                aria-label="Seleccionar color base ${hex}"></button>
        <div class="hero-seed-label-wrap">
          <button type="button"
                  id="heroColorLabel"
                  class="hero-seed-hex-btn font-mono texto pointer focus-ring6"
                  data-multi-action="select"
                  data-seed-index="0">${hex}</button>
          <div class="hero-seed-underline back5"></div>
        </div>
      </div>
    `;
    const circle = seedsTrack.querySelector(".hero-color-circle");
    if (circle) applySwatchShadow(circle, hex, true);
    return;
  }

  ensureMultiSeedsMinimum(state.single.hex);
  const seeds = state.multi.seeds;
  const canAddMore = seeds.length < getMaxSeedsLimit();
  const safeActiveIdx = (state.multi.activeSeedIndex >= 0 && state.multi.activeSeedIndex < seeds.length)
    ? state.multi.activeSeedIndex
    : 0;

  const spheresHtml = seeds.map((seed, idx) => {
    const isAct = idx === safeActiveIdx;
    const lockTitle = seed.locked ? "Desbloquear semilla" : "Fijar semilla";
    const meta = getSeedRoleMeta(idx);
    const canRemove = seeds.length > 2;
    return `
      <div class="hero-seed-item ${isAct ? "is-active-seed" : ""}" data-seed-index="${idx}">
        <span class="x12 bold600 textc mb4">${escapeHtml(meta.name)}</span>
        <div class="hero-color-circle ${isAct ? "hero-circle-active" : ""} ${seed.locked ? "is-seed-locked" : ""}"
             data-seed-index="${idx}"
             data-hex="${seed.hex}"
             style="background-color: ${seed.hex};">
          <button type="button"
                  class="hero-circle-hitarea focus-ring6"
                  ${isAct ? 'id="heroColorSwatch"' : ""}
                  data-multi-action="select"
                  data-seed-index="${idx}"
                  data-hex="${seed.hex}"
                  title="${escapeHtml(meta.name)} (${seed.hex}): clic para editar"
                  aria-label="Seleccionar semilla ${escapeHtml(meta.name)} ${seed.hex}"></button>
          <div class="hero-sphere-controls">
            <button type="button"
                    class="sphere-action-btn sphere-lock-btn ${seed.locked ? "is-locked" : ""}"
                    data-multi-action="lock"
                    data-seed-index="${idx}"
                    title="${lockTitle}"
                    aria-label="${lockTitle}"
                    aria-pressed="${seed.locked ? "true" : "false"}">
              ${getPinIconSvg(seed.locked)}
            </button>
            ${canRemove ? `
              <button type="button"
                      class="sphere-action-btn sphere-remove-btn"
                      data-multi-action="remove"
                      data-seed-index="${idx}"
                      title="Eliminar semilla"
                      aria-label="Eliminar semilla ${seed.hex}">&times;</button>
            ` : ""}
          </div>
        </div>
        <div class="hero-seed-label-wrap">
          <button type="button"
                  ${isAct ? 'id="heroColorLabel"' : ""}
                  class="hero-seed-hex-btn font-mono texto pointer focus-ring6"
                  data-multi-action="select"
                  data-seed-index="${idx}">${seed.hex}</button>
          <div class="hero-seed-underline back5"></div>
        </div>
      </div>
    `;
  }).join("");

  const addHtml = canAddMore ? `
    <div class="hero-seed-item hero-add-seed-item">
      <span class="x12 textc mb4">&nbsp;</span>
      <button type="button"
              id="heroAddSeedBtn"
              class="hero-add-seed-circle back3 border4 texto pointer"
              data-multi-action="add"
              title="Agregar nueva semilla al Estudio Multi-Semilla"
              aria-label="Agregar semilla">
        <span aria-hidden="true">+</span>
      </button>
      <div class="hero-seed-label-wrap">
        <button type="button"
                class="hero-seed-hex-btn hero-add-seed-caption textc pointer"
                data-multi-action="add"
                title="Agregar nueva semilla">Agregar</button>
        <div class="hero-seed-underline back5"></div>
      </div>
    </div>
  ` : "";

  seedsTrack.innerHTML = spheresHtml + addHtml;
  seedsTrack.querySelectorAll(".hero-color-circle").forEach((circle) => {
    const hex = circle.dataset.hex;
    const isAct = circle.classList.contains("hero-circle-active");
    if (hex) applySwatchShadow(circle, hex, isAct);
  });
}

/**
 * Alias de compatibilidad hacia `renderHeroTrackForWorkspace`.
 *
 * @param {HTMLElement} seedsTrack Contenedor #heroSeedsTrack.
 */
export function renderMultiSeedTrack(seedsTrack) {
  renderHeroTrackForWorkspace(seedsTrack);
}

/**
 * Maneja eventos de clic dentro de #heroSeedsTrack para ambos estudios.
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

  if (state.activeWorkspace !== "multi-seed") {
    if (action === "select") {
      toggleColorPicker(target);
      return true;
    }
    return false;
  }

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
  if (action === "select" && state.multi.seeds[idx]) {
    if (state.multi.activeSeedIndex !== idx) {
      closeColorPicker();
      state.multi.activeSeedIndex = idx;
      syncWorkspaceMirrors();
      syncPickerFromColor(state.currentColor);
      renderHarmonies({ skipHistory: true });
    } else {
      toggleColorPicker(target);
    }
    return true;
  }

  return false;
}

/**
 * Renderiza una grilla de tarjetas combinadas dentro del Compositor Multi-Semilla.
 *
 * @param {HTMLElement} gridEl Contenedor destino.
 * @param {Array<Object>} colors Colores generados.
 */
function renderCombinedResultGrid(gridEl, colors) {
  const existing = gridEl.children;
  if (existing.length === colors.length && existing.length > 0) {
    colors.forEach((c, idx) => {
      const chip = existing[idx];
      const formatted = formatColorValue(c, state.colorSystem);
      chip.style.backgroundColor = c.hex;
      chip.style.color = c.textColor;
      chip.dataset.copyValue = formatted;
      chip.title = `${c.name} (${formatted}) — Clic para copiar`;
      if (chip._valEl) chip._valEl.textContent = formatted;
      if (chip._roleEl) {
        chip._roleEl.textContent = c.roleTag || "";
        chip._roleEl.style.display = c.roleTag ? "" : "none";
      }
    });
    return;
  }

  gridEl.innerHTML = "";
  const frag = document.createDocumentFragment();
  colors.forEach((c) => {
    const formatted = formatColorValue(c, state.colorSystem);
    const chip = document.createElement("button");
    chip.type = "button";
    chip.className = "color-card multi-seed-result-card";
    chip.style.backgroundColor = c.hex;
    chip.style.color = c.textColor;
    chip.dataset.copyValue = formatted;
    chip.innerHTML = `
      <span class="color-value font-mono">${formatted}</span>
      <span class="copy-hint bold600">Copiar</span>
      <span class="multi-seed-role-tag"${c.roleTag ? "" : ' style="display:none;"'}>${c.roleTag ? escapeHtml(c.roleTag) : ""}</span>
    `;
    chip._valEl = chip.querySelector(".color-value");
    chip._roleEl = chip.querySelector(".multi-seed-role-tag");
    chip.title = `${c.name} (${formatted}) — Clic para copiar`;
    bindCopyFeedback(chip, () => chip.dataset.copyValue || formatted);
    frag.appendChild(chip);
  });
  gridEl.appendChild(frag);
}

/**
 * Renderiza el contenido del acordeón opcional de escalas 50–950 por rol dentro del Compositor Multi-Semilla.
 * Mantiene el acordeón colapsado por defecto (gestionado por accordion.js del framework).
 */
function renderMultiSeedRoleScalesAccordion() {
  const bodyEl = document.getElementById("multiSeedRoleScalesBody");
  if (!bodyEl) return;

  bodyEl.innerHTML = "";
  state.multi.seeds.forEach((seed, idx) => {
    const meta = getSeedRoleMeta(idx);
    const scale = generateSeedRoleScale(seed.hex, state.colorEngine);

    const block = document.createElement("div");
    block.className = "flex-column gap8";
    block.innerHTML = `
      <div class="role-scale-block-header">
        <div class="flex-row center-start gap8">
          <span class="role-scale-dot" style="background-color: ${seed.hex};"></span>
          <strong class="texto x14 bold600">${escapeHtml(meta.name)} (${seed.hex})</strong>
        </div>
        <span class="textc x12 font-mono">50–950</span>
      </div>
      <div class="neutral-scale-row"></div>
    `;

    const row = block.querySelector(".neutral-scale-row");
    scale.forEach((step) => {
      const formatted = formatColorValue(step, state.colorSystem);
      const chip = document.createElement("button");
      chip.type = "button";
      chip.className = "neutral-swatch-chip";
      chip.style.backgroundColor = step.hex;
      chip.style.color = step.textColor;
      chip.title = `${meta.name} ${step.token}: ${formatted}`;
      chip.innerHTML = `
        <span class="neutral-token font-mono">${step.token}</span>
        <span class="neutral-val-wrap">
          <span class="neutral-val font-mono">${formatted}</span>
          <span class="copy-hint bold600">Copiar</span>
        </span>
      `;
      bindCopyFeedback(chip, formatted);
      row.appendChild(chip);
    });

    bodyEl.appendChild(block);
  });
}

/**
 * Renderiza el Compositor Multi-Semilla exclusivamente cuando el estudio activo es `multi-seed`
 * y la vista activa es `composer`.
 */
export function renderCombinedPalettePanel() {
  const panel = document.getElementById("multiSeedComposerPanel");
  const grid = document.getElementById("multiSeedResultGrid");
  const titleEl = document.getElementById("multiSeedResultTitle");
  const descEl = document.getElementById("multiSeedResultDesc");
  const extraContainer = document.getElementById("multiSeedExtraSections");

  if (!panel || !grid) return;

  if (state.activeWorkspace !== "multi-seed" || state.multi.viewMode !== "composer") {
    panel.style.display = "none";
    if (extraContainer) extraContainer.innerHTML = "";
    return;
  }

  ensureMultiSeedsMinimum(state.single.hex);
  panel.style.display = "flex";

  const availableStrategies = can("seeds.multi.pro")
    ? ["roles", "bridge", "cross"]
    : ["roles", "bridge"];

  const activeStrategy = availableStrategies.includes(state.multi.activeStrategy)
    ? state.multi.activeStrategy
    : "roles";
  state.multi.activeStrategy = activeStrategy;
  state.combineMode = activeStrategy;

  const secondaryStrategies = availableStrategies.filter((s) => s !== activeStrategy);

  const primaryResult = generateCombinedPalette(state.multi.seeds, activeStrategy, getEffectiveVariations(), state.colorEngine);
  if (titleEl) titleEl.textContent = `${primaryResult.title} · Activa`;
  if (descEl) descEl.textContent = primaryResult.description;
  renderCombinedResultGrid(grid, primaryResult.colors);

  if (extraContainer) {
    extraContainer.innerHTML = "";
    secondaryStrategies.forEach((modeKey) => {
      const extraResult = generateCombinedPalette(state.multi.seeds, modeKey, getEffectiveVariations(), state.colorEngine);
      const section = document.createElement("div");
      section.className = "multi-seed-subblock border-t-4 pt16 flex-column gap10";
      section.innerHTML = `
        <div class="flex-row center-between wrap gap8">
          <div>
            <h3 class="composer-panel-title bold800 texto m0">${escapeHtml(extraResult.title)}</h3>
            <p class="composer-panel-desc textc mt4 mb0">${escapeHtml(extraResult.description)}</p>
          </div>
          <button type="button" class="btn btn-outline btn-sm border4 border4-hover texto back-none br8 pointer" data-activate-strategy="${modeKey}">
            Usar como activa
          </button>
        </div>
        <div class="multi-seed-result-grid"></div>
      `;
      const extraGrid = section.querySelector(".multi-seed-result-grid");
      renderCombinedResultGrid(extraGrid, extraResult.colors);
      const activateBtn = section.querySelector("[data-activate-strategy]");
      if (activateBtn) {
        activateBtn.addEventListener("click", () => setActiveMultiStrategy(modeKey));
      }
      extraContainer.appendChild(section);
    });
  }

  const accordionEl = document.getElementById("multiSeedRoleScalesAccordion");
  const accordionContent = accordionEl?.querySelector(".accordion-content");
  if (!accordionContent || !accordionContent.classList.contains("hidden")) {
    renderMultiSeedRoleScalesAccordion();
  } else if (accordionEl && accordionEl.dataset.lazyScalesBound !== "1") {
    accordionEl.dataset.lazyScalesBound = "1";
    accordionEl.querySelector(".accordion-header")?.addEventListener("click", () => {
      requestAnimationFrame(() => renderMultiSeedRoleScalesAccordion());
    });
  }
}

/**
 * Inicializa la accesibilidad por teclado en las esferas de semillas de HeroSeed.
 */
export function initMultiSeedControls() {
  if (typeof window !== "undefined") {
    if (window.__colorCombinerInitialized) return;
    window.__colorCombinerInitialized = true;
  }

  const seedsTrack = document.getElementById("heroSeedsTrack");
  if (seedsTrack) {
    seedsTrack.addEventListener("keydown", (e) => {
      if (e.key !== "Enter" && e.key !== " ") return;
      const circle = e.target.closest('.hero-color-circle[data-multi-action="select"]');
      if (!circle || e.target !== circle) return;
      e.preventDefault();
      handleMultiSeedClick({ target: circle, stopPropagation: () => {} });
    });
  }
}

/**
 * Punto de entrada del módulo `colorCombiner` para el cargador JS del framework.
 *
 * @function colorCombiner
 * @description Inicializa de forma idempotente los controles del Estudio Multi-Semilla.
 * @returns {void}
 */
export function colorCombiner() {
  initMultiSeedControls();
}
