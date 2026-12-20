/**
 * @file colorState.js
 * @module colorState
 * @description Estado reactivo global, verificación de capacidades aditivas,
 * historial Undo/Redo (Ctrl+Z / Ctrl+Y), sincronización con URL compartible,
 * persistencia local de sesión de trabajo y utilidades de red/UI.
 */

export const MAX_USER_PALETTES = 8;
export const MAX_SEEDS_STANDARD = 3;
export const MAX_SEEDS_PREMIUM = 6;
export const MAX_HISTORY_ENTRIES = 40;

/**
 * Estado global reactivo de Coloristia.
 */
export const state = {
  currentColor: "#C42127",
  defaultColor: "#C42127",
  activeSlot: "default",
  userPalettes: [],
  variations: 15,
  colorSystem: "hex",
  isLoggedIn: false,
  projects: [],
  isLoadingProjects: false,
  selectedHarmonyFilter: "primary",
  mobileSelectedHarmony: "monochromatic",
  activeHarmony: "monochromatic",
  exportTarget: "all",
  exportFormat: "css",
  isInitialRender: true,

  // Roles, capacidades y modo (inyectados desde el servidor)
  mode: "standard",
  colorEngine: "hsv",
  viewMode: "strips",
  visionFilter: "none",
  roleName: "guest",
  roles: ["guest"],
  capabilities: [],
  isPremium: false,
  isAdmin: false,
  premiumEnabled: false,

  // Estudio activo y sub-estados aislados
  activeWorkspace: "palettes", // 'palettes' | 'multi-seed'
  single: {
    hex: "#C42127",
    activeHarmony: "monochromatic",
    selectedHarmonyFilter: "primary",
    viewMode: "strips",
    lockedSwatches: {}
  },
  multi: {
    seeds: [
      { id: "seed-primary", hex: "#C42127", name: "Primario", role: "primary", locked: false },
      { id: "seed-secondary", hex: "#217BC4", name: "Secundario", role: "secondary", locked: false }
    ],
    activeSeedIndex: 0,
    activeStrategy: "roles", // 'roles' | 'bridge' | 'cross'
    viewMode: "composer",
    lockedSwatches: {},
    includeRoleScalesInExport: false,
    includeNeutralsInExport: false
  },

  // Espejos sincronizados del estudio activo (compatibilidad progresiva)
  seeds: [
    { id: "seed-primary", hex: "#C42127", name: "Primario", role: "primary", locked: false }
  ],
  activeSeedIndex: 0,
  combineMode: "single", // 'single' | 'bridge' | 'roles' | 'cross'
  lockedSwatches: {},
  lockedPalettes: {},
  customStripOrder: null,

  // Historial Undo/Redo
  history: [],
  historyIndex: -1,
  isRestoringHistory: false,

  // Filtros de galería y biblioteca
  curatedPalettes: [],
  projectSearch: "",
  projectFolderFilter: "all",

  get loadedPalette() {
    return this.userPalettes.length > 0 ? {
      id: this.userPalettes[0].id,
      project_name: this.userPalettes[0].name,
      hex_color: this.userPalettes[0].hex
    } : null;
  },
  set loadedPalette(val) {
    if (!val || !val.hex_color) {
      this.userPalettes = [];
      this.activeSlot = "default";
      saveUserPalettesToStorage();
    } else {
      this.userPalettes = [{
        id: val.id || null,
        name: val.project_name || "Paleta fijada",
        hex: val.hex_color
      }];
      this.activeSlot = 0;
      saveUserPalettesToStorage();
    }
  }
};

/**
 * Verifica si el usuario actual posee una capacidad específica inyectada por el backend.
 *
 * @param {string} capability Slug de la capacidad (ej. 'mode.premium', 'engine.oklch').
 * @returns {boolean}
 */
export function can(capability) {
  if (!Array.isArray(state.capabilities) || state.capabilities.length === 0) {
    return false;
  }
  return state.capabilities.includes(capability);
}

/**
 * Indica si el Modo Premium está activo y autorizado.
 *
 * @returns {boolean}
 */
export function isPremiumMode() {
  return state.mode === "premium" && (state.isPremium || can("mode.premium"));
}

/**
 * Indica si los indicadores/teasers del modo Premium son visibles (solo cuando PREMIUM_ENABLED está activo).
 *
 * @returns {boolean}
 */
export function isStudioExtendedVisible() {
  return Boolean(state.premiumEnabled);
}

/**
 * Devuelve un icono SVG limpio de pin/fijador (sin candados) para fijar tonos o semillas.
 *
 * @param {boolean} isPinned Estado fijado.
 * @returns {string} HTML SVG inline.
 */
export function getPinIconSvg(isPinned) {
  if (isPinned) {
    return `<svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 17v5"/><path d="M9 10.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24V16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V7a1 1 0 0 1 1-1 2 2 0 0 0 0-4H8a2 2 0 0 0 0 4 1 1 0 0 1 1 1z"/></svg>`;
  }
  return `<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 17v5"/><path d="M9 10.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24V16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V7a1 1 0 0 1 1-1 2 2 0 0 0 0-4H8a2 2 0 0 0 0 4 1 1 0 0 1 1 1z"/></svg>`;
}

/**
 * Devuelve el límite máximo de semillas permitidas según el plan del usuario (3 normal, 6 Pro).
 *
 * @returns {number}
 */
export function getMaxSeedsLimit() {
  return can("seeds.multi.pro") ? MAX_SEEDS_PREMIUM : MAX_SEEDS_STANDARD;
}

/**
 * Determina automáticamente el modo de combinación según la cantidad de semillas activas.
 *
 * @param {number} seedCount Cantidad actual de semillas.
 * @returns {string} 'single' | 'bridge' | 'roles' | 'cross'
 */
export function resolveAutoCombineMode(seedCount) {
  if (seedCount <= 1) return "single";
  if (seedCount === 2) return "bridge";
  if (seedCount === 3) return "roles";
  return can("seeds.multi.pro") ? "cross" : "roles";
}

/**
 * Devuelve la etiqueta de rol y slug estándar para una semilla según su posición (0..5).
 *
 * @param {number} idx Índice de semilla (0 = Primario).
 * @returns {{name: string, role: string}}
 */
export function getSeedRoleMeta(idx) {
  if (idx === 0) return { name: "Primario", role: "primary" };
  if (idx === 1) return { name: "Secundario", role: "secondary" };
  if (idx === 2) return { name: "Acento", role: "accent" };
  return { name: `Extra ${idx + 1}`, role: `extra${idx + 1}` };
}

/**
 * Normaliza un arreglo de semillas y garantiza mínimo 2 semillas en el Estudio Multi-Semilla.
 *
 * @param {string} [fallbackHex="#C42127"] Color base si faltan semillas.
 * @returns {Array<Object>}
 */
export function ensureMultiSeedsMinimum(fallbackHex = "#C42127") {
  const seedCap = getMaxSeedsLimit();
  const baseHex = normalizeHex6(fallbackHex) || normalizeHex6(state.single?.hex) || "#C42127";

  let list = Array.isArray(state.multi?.seeds) ? state.multi.seeds : [];
  list = list
    .filter((s) => s && normalizeHex6(s.hex))
    .slice(0, seedCap)
    .map((s, idx) => {
      const meta = getSeedRoleMeta(idx);
      return {
        id: s.id || `seed-${meta.role}`,
        hex: normalizeHex6(s.hex) || baseHex,
        name: meta.name,
        role: meta.role,
        locked: Boolean(s.locked)
      };
    });

  if (list.length === 0) {
    const anchors = typeof extractHarmonyAnchorHexes === "function"
      ? extractHarmonyAnchorHexes(baseHex, "triad", state.colorEngine || "hsv", 2)
      : [baseHex, "#217BC4"];
    list = anchors.slice(0, 2).map((hex, idx) => {
      const meta = getSeedRoleMeta(idx);
      return { id: `seed-${meta.role}`, hex, name: meta.name, role: meta.role, locked: false };
    });
  } else if (list.length === 1) {
    const anchors = typeof extractHarmonyAnchorHexes === "function"
      ? extractHarmonyAnchorHexes(list[0].hex, "complementary", state.colorEngine || "hsv", 2)
      : [list[0].hex, "#217BC4"];
    const meta = getSeedRoleMeta(1);
    list.push({
      id: `seed-${meta.role}`,
      hex: anchors[1] || "#217BC4",
      name: meta.name,
      role: meta.role,
      locked: false
    });
  }

  state.multi.seeds = list;
  if (state.multi.activeSeedIndex < 0 || state.multi.activeSeedIndex >= list.length) {
    state.multi.activeSeedIndex = 0;
  }
  if (!["roles", "bridge", "cross"].includes(state.multi.activeStrategy)) {
    state.multi.activeStrategy = "roles";
  }
  if (state.multi.activeStrategy === "cross" && !can("seeds.multi.pro")) {
    state.multi.activeStrategy = "roles";
  }
  return state.multi.seeds;
}

/**
 * Devuelve las vistas permitidas para un estudio dado y las capacidades del usuario.
 *
 * @param {string} [workspace=state.activeWorkspace] Estudio objetivo.
 * @returns {Array<string>}
 */
export function getAllowedViewsForWorkspace(workspace = state.activeWorkspace) {
  if (workspace === "multi-seed") {
    const base = ["composer", "strips"];
    if (isPremiumMode() || can("palette.view.mockup") || can("view.mockup")) base.push("mockup");
    if (isPremiumMode() || can("palette.view.matrix") || can("view.wcag_matrix")) base.push("matrix");
    return base;
  }
  const base = ["strips"];
  if (isPremiumMode() || can("palette.view.mockup") || can("view.mockup")) base.push("mockup");
  if (isPremiumMode() || can("palette.view.matrix") || can("view.wcag_matrix")) base.push("matrix");
  return base;
}

/**
 * Sincroniza las propiedades espejo de `state` desde el sub-estado del estudio activo.
 */
export function syncWorkspaceMirrors() {
  if (state.activeWorkspace === "multi-seed") {
    ensureMultiSeedsMinimum(state.single.hex);
    const allowed = getAllowedViewsForWorkspace("multi-seed");
    if (!allowed.includes(state.multi.viewMode)) {
      state.multi.viewMode = "composer";
    }
    const activeSeed = state.multi.seeds[state.multi.activeSeedIndex] || state.multi.seeds[0];
    state.seeds = state.multi.seeds;
    state.activeSeedIndex = state.multi.activeSeedIndex;
    state.currentColor = activeSeed.hex;
    state.defaultColor = state.multi.seeds[0].hex;
    state.combineMode = state.multi.activeStrategy;
    state.viewMode = state.multi.viewMode;
    state.lockedSwatches = state.multi.lockedSwatches;
  } else {
    state.activeWorkspace = "palettes";
    const allowed = getAllowedViewsForWorkspace("palettes");
    if (!allowed.includes(state.single.viewMode)) {
      state.single.viewMode = "strips";
    }
    state.single.hex = normalizeHex6(state.single.hex) || "#C42127";
    state.currentColor = state.single.hex;
    state.defaultColor = state.single.hex;
    state.activeHarmony = HARMONY_RULES[state.single.activeHarmony] ? state.single.activeHarmony : "monochromatic";
    state.mobileSelectedHarmony = state.activeHarmony;
    state.selectedHarmonyFilter = state.single.selectedHarmonyFilter || "primary";
    state.combineMode = "single";
    state.viewMode = state.single.viewMode;
    state.activeSeedIndex = 0;
    state.seeds = [
      { id: "seed-primary", hex: state.single.hex, name: "Primario", role: "primary", locked: false }
    ];
    state.lockedSwatches = state.single.lockedSwatches;
  }
}

/**
 * Determina si el viewport actual corresponde a teléfono (<= 576px).
 *
 * @returns {boolean}
 */
export function isPhoneViewport() {
  if (typeof window === "undefined") return false;
  if (typeof window.matchMedia === "function") {
    return window.matchMedia("(max-width: 576px)").matches;
  }
  return window.innerWidth <= 576;
}

/**
 * Devuelve el límite máximo de variaciones permitido según el modo/capacidad actual
 * (15 para visitantes, 20 para usuarios registrados con acceso completo).
 *
 * @returns {number}
 */
export function getMaxVariations() {
  return (isPremiumMode() || can("engine.oklch")) ? 20 : 15;
}

/**
 * Devuelve la cantidad efectiva de variaciones a renderizar respetando el límite del usuario.
 *
 * @returns {number}
 */
export function getEffectiveVariations() {
  return Math.max(6, Math.min(getMaxVariations(), Math.round(Number(state.variations) || 15)));
}

/**
 * Inicializa capacidades, roles y preferencias desde los atributos `data-*` del DOM.
 */
export function hydrateCapabilitiesFromDom() {
  if (typeof document === "undefined") return;
  const wrapperEl = document.getElementById("coloristiaWrapper") || document.querySelector(".coloristia-wrapper");
  if (!wrapperEl) return;

  state.isLoggedIn = wrapperEl.dataset.loggedIn === "1" || wrapperEl.dataset.loggedIn === "true";
  state.colorSystem = wrapperEl.dataset.colorSystem || "hex";
  state.mode = wrapperEl.dataset.mode || "standard";
  state.colorEngine = wrapperEl.dataset.engine || "hsv";
  state.viewMode = wrapperEl.dataset.view || "strips";
  state.isPremium = wrapperEl.dataset.isPremium === "1" || wrapperEl.dataset.isPremium === "true";
  state.isAdmin = wrapperEl.dataset.isAdmin === "1" || wrapperEl.dataset.isAdmin === "true";
  state.premiumEnabled = wrapperEl.dataset.premiumEnabled === "1" || wrapperEl.dataset.premiumEnabled === "true";
  state.roleName = wrapperEl.dataset.roleName || "guest";

  try {
    const parsedRoles = JSON.parse(wrapperEl.dataset.roles || '["guest"]');
    if (Array.isArray(parsedRoles)) state.roles = parsedRoles;
  } catch (_) {}

  try {
    const parsedCaps = JSON.parse(wrapperEl.dataset.capabilities || "[]");
    if (Array.isArray(parsedCaps)) state.capabilities = parsedCaps;
  } catch (_) {}

  const initialWorkspace = wrapperEl.dataset.workspace === "multi-seed" ? "multi-seed" : "palettes";
  state.activeWorkspace = initialWorkspace;

  if (!isPremiumMode()) {
    state.mode = "standard";
    if (!can("engine.oklch")) state.colorEngine = "hsv";
    if (!["strips"].includes(state.single.viewMode)) state.single.viewMode = "strips";
    if (!["composer", "strips"].includes(state.multi.viewMode)) state.multi.viewMode = "composer";
  }

  syncWorkspaceMirrors();
  if (typeof window !== "undefined") {
    window.__colorStateHydrated = true;
  }
}

/**
 * Guarda las paletas cargadas por el usuario en localStorage.
 */
export function saveUserPalettesToStorage() {
  try {
    localStorage.setItem("coloristia_user_palettes", JSON.stringify(state.userPalettes));
  } catch (_) {}
}

/**
 * Carga las paletas cargadas por el usuario desde localStorage.
 */
export function loadUserPalettesFromStorage() {
  try {
    const raw = localStorage.getItem("coloristia_user_palettes");
    if (raw) {
      const parsed = JSON.parse(raw);
      if (Array.isArray(parsed)) {
        state.userPalettes = parsed.filter((p) => p && typeof p.hex === "string").slice(0, MAX_USER_PALETTES);
      }
    }
  } catch (_) {}
}

/**
 * Guarda el estado de trabajo de ambos estudios en localStorage para no perder colores al recargar.
 */
export function saveWorkspaceToStorage() {
  try {
    const payload = {
      version: 3,
      activeWorkspace: state.activeWorkspace,
      variations: state.variations,
      colorEngine: state.colorEngine,
      single: {
        hex: state.single.hex,
        activeHarmony: state.single.activeHarmony,
        selectedHarmonyFilter: state.single.selectedHarmonyFilter,
        viewMode: state.single.viewMode,
        lockedSwatches: state.single.lockedSwatches
      },
      multi: {
        seeds: state.multi.seeds,
        activeSeedIndex: state.multi.activeSeedIndex,
        activeStrategy: state.multi.activeStrategy,
        viewMode: state.multi.viewMode,
        lockedSwatches: state.multi.lockedSwatches,
        includeRoleScalesInExport: Boolean(state.multi.includeRoleScalesInExport),
        includeNeutralsInExport: Boolean(state.multi.includeNeutralsInExport)
      }
    };
    localStorage.setItem("coloristia_workspace_v3", JSON.stringify(payload));
  } catch (_) {}
}

/**
 * Restaura la última sesión de trabajo guardada si el usuario no trajo parámetros por URL.
 *
 * @returns {boolean} True si se restauró un espacio de trabajo previo.
 */
export function loadWorkspaceFromStorage() {
  try {
    const rawV3 = localStorage.getItem("coloristia_workspace_v3");
    if (rawV3) {
      const data = JSON.parse(rawV3);
      if (data && typeof data === "object") {
        if (typeof data.variations === "number") {
          state.variations = Math.max(6, Math.min(getMaxVariations(), data.variations));
        }
        if (data.colorEngine === "oklch" && (isPremiumMode() || can("engine.oklch"))) {
          state.colorEngine = "oklch";
        }
        if (data.single && typeof data.single === "object") {
          const singleHex = normalizeHex6(data.single.hex);
          if (singleHex) state.single.hex = singleHex;
          if (typeof data.single.activeHarmony === "string" && HARMONY_RULES[data.single.activeHarmony]) {
            state.single.activeHarmony = data.single.activeHarmony;
          }
          if (typeof data.single.selectedHarmonyFilter === "string") {
            state.single.selectedHarmonyFilter = data.single.selectedHarmonyFilter;
          }
          if (typeof data.single.viewMode === "string") {
            state.single.viewMode = data.single.viewMode;
          }
          if (data.single.lockedSwatches && typeof data.single.lockedSwatches === "object") {
            state.single.lockedSwatches = data.single.lockedSwatches;
          }
        }
        if (data.multi && typeof data.multi === "object") {
          if (Array.isArray(data.multi.seeds) && data.multi.seeds.length > 0) {
            state.multi.seeds = data.multi.seeds;
          }
          if (typeof data.multi.activeSeedIndex === "number") {
            state.multi.activeSeedIndex = data.multi.activeSeedIndex;
          }
          if (["roles", "bridge", "cross"].includes(data.multi.activeStrategy)) {
            state.multi.activeStrategy = data.multi.activeStrategy;
          }
          if (typeof data.multi.viewMode === "string") {
            state.multi.viewMode = data.multi.viewMode;
          }
          if (data.multi.lockedSwatches && typeof data.multi.lockedSwatches === "object") {
            state.multi.lockedSwatches = data.multi.lockedSwatches;
          }
          state.multi.includeRoleScalesInExport = Boolean(data.multi.includeRoleScalesInExport);
          state.multi.includeNeutralsInExport = Boolean(data.multi.includeNeutralsInExport);
        }
        // Siempre entra a Estudio de Paletas por defecto si no es válido, o respeta el último guardado
        state.activeWorkspace = data.activeWorkspace === "multi-seed" ? "multi-seed" : "palettes";
        syncWorkspaceMirrors();
        return true;
      }
    }

    // Migración retrocompatible desde v2
    const rawV2 = localStorage.getItem("coloristia_workspace_v2");
    if (!rawV2) return false;
    const data = JSON.parse(rawV2);
    if (!data || typeof data !== "object") return false;

    const hex = normalizeHex6(data.currentColor);
    if (hex) {
      state.single.hex = hex;
    }
    if (typeof data.variations === "number") {
      state.variations = Math.max(6, Math.min(getMaxVariations(), data.variations));
    }
    if (typeof data.activeHarmony === "string" && HARMONY_RULES[data.activeHarmony]) {
      state.single.activeHarmony = data.activeHarmony;
    }
    if (Array.isArray(data.seeds) && data.seeds.length >= 2) {
      state.multi.seeds = data.seeds;
      ensureMultiSeedsMinimum(state.single.hex);
    }
    if (data.lockedSwatches && typeof data.lockedSwatches === "object") {
      state.single.lockedSwatches = data.lockedSwatches;
    }
    state.activeWorkspace = "palettes";
    syncWorkspaceMirrors();
    return true;
  } catch (_) {
    return false;
  }
}

/**
 * Registra una instantánea en el historial Undo/Redo cuando cambia el estado cromático.
 */
export function pushHistory() {
  if (state.isRestoringHistory) return;

  const snapshot = JSON.stringify({
    activeWorkspace: state.activeWorkspace,
    variations: state.variations,
    colorEngine: state.colorEngine,
    single: {
      hex: state.single.hex,
      activeHarmony: state.single.activeHarmony,
      viewMode: state.single.viewMode
    },
    multi: {
      seeds: state.multi.seeds,
      activeSeedIndex: state.multi.activeSeedIndex,
      activeStrategy: state.multi.activeStrategy,
      viewMode: state.multi.viewMode
    }
  });

  if (state.historyIndex >= 0 && state.history[state.historyIndex] === snapshot) {
    return;
  }

  if (state.historyIndex < state.history.length - 1) {
    state.history = state.history.slice(0, state.historyIndex + 1);
  }

  state.history.push(snapshot);
  if (state.history.length > MAX_HISTORY_ENTRIES) {
    state.history.shift();
  }
  state.historyIndex = state.history.length - 1;
  updateHistoryButtonsUI();
}

/**
 * Aplica un snapshot del historial sobre `state`.
 *
 * @param {string} snapshotJson Snapshot serializado.
 */
function applyHistorySnapshot(snapshotJson) {
  try {
    const snap = JSON.parse(snapshotJson);
    state.isRestoringHistory = true;
    state.activeWorkspace = snap.activeWorkspace === "multi-seed" ? "multi-seed" : "palettes";
    state.variations = snap.variations || state.variations;
    if (snap.colorEngine) state.colorEngine = snap.colorEngine;
    if (snap.single) {
      state.single.hex = normalizeHex6(snap.single.hex) || state.single.hex;
      if (snap.single.activeHarmony && HARMONY_RULES[snap.single.activeHarmony]) {
        state.single.activeHarmony = snap.single.activeHarmony;
      }
      if (snap.single.viewMode) {
        state.single.viewMode = snap.single.viewMode;
      }
    }
    if (snap.multi) {
      if (Array.isArray(snap.multi.seeds) && snap.multi.seeds.length > 0) {
        state.multi.seeds = snap.multi.seeds.slice(0, getMaxSeedsLimit());
      }
      if (typeof snap.multi.activeSeedIndex === "number") {
        state.multi.activeSeedIndex = snap.multi.activeSeedIndex;
      }
      if (["roles", "bridge", "cross"].includes(snap.multi.activeStrategy)) {
        state.multi.activeStrategy = snap.multi.activeStrategy;
      }
      if (snap.multi.viewMode) {
        state.multi.viewMode = snap.multi.viewMode;
      }
    }
    syncWorkspaceMirrors();
    updateHistoryButtonsUI();
  } finally {
    state.isRestoringHistory = false;
  }
}

/**
 * Retrocede un paso en el historial (Ctrl+Z).
 *
 * @returns {boolean} True si se aplicó el cambio.
 */
export function undoColor() {
  if (state.historyIndex <= 0) return false;
  state.historyIndex -= 1;
  applyHistorySnapshot(state.history[state.historyIndex]);
  return true;
}

/**
 * Avanza un paso en el historial (Ctrl+Y).
 *
 * @returns {boolean} True si se aplicó el cambio.
 */
export function redoColor() {
  if (state.historyIndex >= state.history.length - 1) return false;
  state.historyIndex += 1;
  applyHistorySnapshot(state.history[state.historyIndex]);
  return true;
}

/**
 * Actualiza el estado habilitado/deshabilitado de los botones Deshacer/Rehacer.
 */
export function updateHistoryButtonsUI() {
  if (typeof document === "undefined") return;
  const undoDisabled = state.historyIndex <= 0;
  const undoBtn = document.getElementById("undoColorBtn");
  const redoBtn = document.getElementById("redoColorBtn");
  if (undoBtn) {
    undoBtn.disabled = undoDisabled;
  }
  if (redoBtn) {
    redoBtn.disabled = state.historyIndex >= state.history.length - 1;
  }
  document.querySelectorAll('[data-mobile-trigger="undo"]').forEach((btn) => {
    btn.disabled = undoDisabled;
  });
}

/**
 * Sincroniza el estado cromático actual en los parámetros de la URL (?ws=...&c=...&h=...&v=...) sin recargar.
 */
export function serializeStateToUrl() {
  if (typeof window === "undefined" || !window.history?.replaceState) return;
  try {
    const params = new URLSearchParams(window.location.search);
    params.set("s", state.colorSystem);
    params.set("e", state.colorEngine);
    params.set("v", String(state.variations));

    if (state.activeWorkspace === "multi-seed") {
      ensureMultiSeedsMinimum(state.single.hex);
      params.set("ws", "multi");
      params.set("c", state.multi.seeds[0].hex.replace(/^#/, ""));
      params.set("cm", state.multi.activeStrategy);
      params.set("seeds", state.multi.seeds.map((s) => s.hex.replace(/^#/, "")).join(","));
      params.delete("h");
    } else {
      params.set("ws", "palettes");
      params.set("c", state.single.hex.replace(/^#/, ""));
      params.set("h", state.single.activeHarmony);
      params.delete("cm");
      params.delete("seeds");
    }

    const newUrl = `${window.location.pathname}?${params.toString()}`;
    window.history.replaceState(null, "", newUrl);
  } catch (_) {}
}

/**
 * Lee parámetros cromáticos iniciales desde la URL si existen (retrocompatible con URLs sin `ws`).
 *
 * @returns {boolean} True si se hidrató estado desde la URL.
 */
export function hydrateStateFromUrl() {
  if (typeof window === "undefined") return false;
  try {
    const params = new URLSearchParams(window.location.search);
    const c = params.get("c");
    const seedsParam = params.get("seeds");
    const wsParam = (params.get("ws") || "").toLowerCase();

    if (!c && !seedsParam && !wsParam) return false;

    const hex = normalizeHex6(c);
    if (hex) {
      state.single.hex = hex;
    }

    const sys = (params.get("s") || "").toLowerCase();
    if (["hex", "rgb", "hsl", "hsv", "cmyk", "oklch"].includes(sys)) {
      state.colorSystem = sys;
    }

    const eng = (params.get("e") || "").toLowerCase();
    if (eng === "oklch" && (isPremiumMode() || can("engine.oklch"))) {
      state.colorEngine = "oklch";
    }

    const vars = parseInt(params.get("v") || "", 10);
    if (!isNaN(vars) && vars >= 6 && vars <= getMaxVariations()) {
      state.variations = vars;
    }

    const h = params.get("h");
    if (h && HARMONY_RULES[h]) {
      state.single.activeHarmony = h;
    }

    const seedCap = getMaxSeedsLimit();
    let parsedSeeds = [];
    if (seedsParam) {
      parsedSeeds = seedsParam.split(",")
        .map((part) => normalizeHex6(part))
        .filter(Boolean)
        .slice(0, seedCap);
    }

    if (parsedSeeds.length >= 2) {
      state.multi.seeds = parsedSeeds.map((sHex, idx) => {
        const meta = getSeedRoleMeta(idx);
        return {
          id: `seed-${meta.role}`,
          hex: sHex,
          name: meta.name,
          role: meta.role,
          locked: false
        };
      });
      const cm = (params.get("cm") || "").toLowerCase();
      if (["roles", "bridge", "cross"].includes(cm)) {
        state.multi.activeStrategy = (cm === "cross" && !can("seeds.multi.pro")) ? "roles" : cm;
      } else {
        state.multi.activeStrategy = resolveAutoCombineMode(parsedSeeds.length);
      }
    }

    if (wsParam === "multi" || wsParam === "multi-seed") {
      state.activeWorkspace = "multi-seed";
    } else if (wsParam === "palettes") {
      state.activeWorkspace = "palettes";
    } else {
      state.activeWorkspace = parsedSeeds.length >= 2 ? "multi-seed" : "palettes";
    }

    syncWorkspaceMirrors();
    return true;
  } catch (_) {
    return false;
  }
}

let _workspacePersistTimer = null;

/**
 * Programa la persistencia del estado en localStorage y URL con debounce para evitar
 * bloqueos de `history.replaceState` y escritura síncrona durante arrastres rápidos.
 *
 * @param {number} [delayMs=240] Retraso en milisegundos.
 */
export function scheduleWorkspacePersistence(delayMs = 240) {
  if (typeof window === "undefined") {
    saveWorkspaceToStorage();
    return;
  }
  if (_workspacePersistTimer !== null) {
    clearTimeout(_workspacePersistTimer);
  }
  _workspacePersistTimer = setTimeout(() => {
    _workspacePersistTimer = null;
    saveWorkspaceToStorage();
    serializeStateToUrl();
  }, delayMs);
}

/**
 * Ejecuta inmediatamente cualquier persistencia pendiente en localStorage y URL.
 */
export function flushWorkspacePersistence() {
  if (_workspacePersistTimer !== null) {
    clearTimeout(_workspacePersistTimer);
    _workspacePersistTimer = null;
  }
  saveWorkspaceToStorage();
  serializeStateToUrl();
}

/**
 * Copia la URL compartible actual al portapapeles.
 */
export async function copyShareUrl() {
  flushWorkspacePersistence();
  const url = typeof window !== "undefined" ? window.location.href : "";
  if (url) {
    await copyColorText(url);
  }
}

/**
 * Escapa caracteres HTML especiales para prevenir XSS.
 *
 * @param {string} str Texto crudo.
 * @returns {string}
 */
export function escapeHtml(str) {
  if (!str) return "";
  return String(str)
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#039;");
}

/**
 * Muestra una notificación usando el módulo nativo `notification.js` del framework
 * mediante parámetros de URL (`success`, `caution`, `danger`).
 * Reservado únicamente para errores o advertencias reales.
 *
 * @param {string} message Texto de la notificación.
 * @param {"success"|"caution"|"danger"} [type="danger"] Nivel de notificación.
 */
export function notifyApp(message, type = "danger") {
  if (typeof window === "undefined" || !message) return;
  const text = String(message).trim();
  if (!text) return;

  const allowedTypes = ["success", "caution", "danger"];
  const paramName = allowedTypes.includes(type) ? type : "danger";

  const existing = document.getElementById("divNotification");
  if (existing) {
    existing.remove();
  }

  const url = new URL(window.location.href);
  ["error", "warning", "success", "caution", "danger"].forEach((key) => {
    url.searchParams.delete(key);
  });
  url.searchParams.set(paramName, text);

  if (window.history && typeof window.history.replaceState === "function") {
    window.history.replaceState({}, "", `${url.pathname}${url.search}${url.hash}`);
  }

  if (typeof window.notification === "function") {
    window.notification("shadow border2");
  }
}

/**
 * Obtiene el token CSRF desde el meta tag del head.
 *
 * @returns {string}
 */
export function getCsrfToken() {
  if (typeof document === "undefined") return "";
  const meta = document.querySelector('meta[name="csrf-token"]');
  return meta ? meta.getAttribute("content") : "";
}

/**
 * Sincroniza campos ocultos CSRF en todos los formularios.
 */
export function syncCsrfFields() {
  if (typeof document === "undefined") return;
  const token = getCsrfToken();
  if (!token) return;
  document.querySelectorAll('form input[name="_token"]').forEach((input) => {
    input.value = token;
  });
}

/**
 * Ejecuta peticiones HTTP con soporte CSRF y parsing JSON uniforme.
 *
 * @param {string} url Ruta destino.
 * @param {Object} [options={}] Opciones (`method`, `body`, `headers`).
 * @returns {Promise<any>}
 */
export async function apiRequest(url, options = {}) {
  const method = String(options.method || "GET").toUpperCase();
  const token = getCsrfToken();
  const headers = Object.assign({ "X-Requested-With": "XMLHttpRequest" }, options.headers || {});
  if (method !== "GET" && method !== "HEAD" && token && !headers["X-CSRF-TOKEN"]) {
    headers["X-CSRF-TOKEN"] = token;
  }

  if (typeof window !== "undefined" && typeof window.httpRequest === "function") {
    try {
      return await window.httpRequest(url, {
        method,
        body: options.body,
        headers,
        csrfToken: token
      });
    } catch (err) {
      if (err && err.data && typeof err.data === "object") {
        return err.data;
      }
      throw err;
    }
  }

  const fetchOpts = { method, headers };
  if (options.body !== undefined && method !== "GET" && method !== "HEAD") {
    fetchOpts.body = options.body;
  }
  const response = await fetch(url, fetchOpts);
  return await response.json();
}

/**
 * Copia texto al portapapeles con retroalimentación visual.
 *
 * @param {string} text Texto a copiar.
 */
export async function copyColorText(text) {
  try {
    if (navigator.clipboard && window.isSecureContext) {
      await navigator.clipboard.writeText(text);
    } else {
      const textArea = document.createElement("textarea");
      textArea.value = text;
      textArea.style.position = "fixed";
      textArea.style.opacity = "0";
      document.body.appendChild(textArea);
      textArea.select();
      document.execCommand("copy");
      document.body.removeChild(textArea);
    }
  } catch (_) {
    // Silencioso: la UI ya muestra retroalimentación visual al copiar.
  }
}

/**
 * Vincula copia al portapapeles y retroalimentación visual (.copy-hint / .is-copied) sobre una tarjeta o botón.
 *
 * @param {HTMLElement} el Elemento interactivo que recibe el clic.
 * @param {string|Function} textOrGetter Texto a copiar o función que lo devuelve.
 * @param {Object} [options={}] Opciones: defaultLabel, copiedLabel, disabledLabel, duration, stateTarget, hintSelector, ignoreSelector, stopPropagation.
 */
export function bindCopyFeedback(el, textOrGetter, options = {}) {
  if (!el) return;
  const defaultLabel = options.defaultLabel || "Copiar";
  const copiedLabel = options.copiedLabel || "✓ Copiado";
  const disabledLabel = options.disabledLabel || "Inactiva";
  const duration = options.duration || 1100;
  const stateTarget = options.stateTarget || el;
  const hintSelector = options.hintSelector || ".copy-hint";

  el.addEventListener("click", (e) => {
    if (options.ignoreSelector && e.target.closest(options.ignoreSelector)) return;
    if (el.disabled || el.getAttribute("aria-disabled") === "true") return;
    if (options.stopPropagation) e.stopPropagation();

    const text = typeof textOrGetter === "function" ? textOrGetter() : textOrGetter;
    if (!text) return;

    copyColorText(text);

    const hintEl = stateTarget.querySelector(hintSelector) || el.querySelector(hintSelector);
    stateTarget.classList.add("is-copied");
    if (hintEl) hintEl.textContent = copiedLabel;

    if (stateTarget._copyFeedbackTimer) {
      clearTimeout(stateTarget._copyFeedbackTimer);
    }
    stateTarget._copyFeedbackTimer = setTimeout(() => {
      stateTarget.classList.remove("is-copied");
      if (hintEl) {
        const isDisabled = el.disabled || el.getAttribute("aria-disabled") === "true";
        hintEl.textContent = isDisabled ? disabledLabel : defaultLabel;
      }
      stateTarget._copyFeedbackTimer = null;
    }, duration);
  });
}

/**
 * Determina si un contenedor `.floating-scroll` está actualmente visible y listo
 * para mostrar su pista flotante (evita barras huérfanas durante/después de cerrar drawers o modales).
 *
 * @param {HTMLElement} el Contenedor con `.floating-scroll`.
 * @returns {boolean} True si la pista flotante puede mostrarse.
 */
export function isFloatingScrollBoxReady(el) {
  if (!el || typeof window === "undefined" || !el.isConnected) return false;

  const drawerHost = el.matches(".fme-drawer, [data-drawer]")
    ? el
    : el.closest(".fme-drawer, [data-drawer]");
  if (drawerHost) {
    const cs = window.getComputedStyle(drawerHost);
    if (cs.position !== "fixed") {
      // En escritorio el panel es estático sin scroll interno propio
      return false;
    }
    return (
      drawerHost.classList.contains("is-open") &&
      !drawerHost.classList.contains("hidden") &&
      drawerHost.dataset.drawerScrollReady === "1"
    );
  }

  const modalHost = el.closest(".modal");
  if (modalHost && !modalHost.classList.contains("is-active")) {
    return false;
  }

  const selfCs = window.getComputedStyle(el);
  if (selfCs.display === "none" || selfCs.visibility === "hidden") {
    return false;
  }
  return true;
}

/**
 * Oculta o muestra de forma sincrónica la pista flotante de un contenedor `.floating-scroll`
 * (y sus hijos `.floating-scroll`), garantizando que desaparezca al instante al cerrar overlays.
 *
 * @param {ParentNode} root Elemento o subárbol a sincronizar.
 * @param {boolean|null} [forceHidden=null] True para ocultar sin consultar estado; null para evaluar automáticamente.
 */
export function syncFloatingScrollBoxVisibility(root, forceHidden = null) {
  if (!root || typeof window === "undefined") return;
  const boxes = [];
  if (typeof HTMLElement !== "undefined" && root instanceof HTMLElement && root.classList.contains("floating-scroll")) {
    boxes.push(root);
  }
  if (typeof root.querySelectorAll === "function") {
    root.querySelectorAll(".floating-scroll").forEach((el) => boxes.push(el));
  }

  boxes.forEach((el) => {
    const inst = el.__floatingScrollInstance;
    if (!inst) return;
    const shouldHide = forceHidden === true ? true : (forceHidden === false ? false : !isFloatingScrollBoxReady(el));
    if (shouldHide) {
      if (typeof inst.setHidden === "function") {
        try { inst.setHidden(true); } catch (_) {}
      }
      if (inst.track) {
        inst.track.hidden = true;
        inst.track.style.visibility = "hidden";
        inst.track.style.pointerEvents = "none";
      }
    } else {
      if (typeof inst.setHidden === "function") {
        try { inst.setHidden(false); } catch (_) {}
      }
      if (typeof inst.refresh === "function") {
        try { inst.refresh(); } catch (_) {}
      }
    }
  });
}

/**
 * Inicializa y recalcula todas las instancias de `floatingScroll.js` dentro de un subárbol DOM,
 * ocultando automáticamente pistas cuyos drawers o modales estén cerrados o en transición.
 *
 * @param {ParentNode} [root=document] Contenedor raíz a refrescar.
 */
export function refreshFloatingScrolls(root = typeof document !== "undefined" ? document : null) {
  if (!root || typeof window === "undefined") return;
  const run = () => {
    const FS = window.FloatingScroll;
    if (FS && typeof FS.attach === "function" && typeof root.querySelectorAll === "function") {
      const candidates = [];
      if (typeof HTMLElement !== "undefined" && root instanceof HTMLElement && root.classList.contains("floating-scroll")) {
        candidates.push(root);
      }
      root.querySelectorAll(".floating-scroll").forEach((el) => candidates.push(el));
      candidates.forEach((el) => {
        if (!isFloatingScrollBoxReady(el)) return;
        const ds = el.dataset || {};
        const opts = {};
        if (ds.fsWidth !== undefined) opts.width = parseFloat(ds.fsWidth);
        if (ds.fsColor !== undefined) opts.color = ds.fsColor;
        if (ds.fsResponsive !== undefined) opts.responsive = ds.fsResponsive;
        if (ds.fsAutohide !== undefined) opts.autoHide = ds.fsAutohide === "true" || ds.fsAutohide === "1";
        if (ds.fsHidden !== undefined) opts.hidden = ds.fsHidden === "true" || ds.fsHidden === "1";
        try { FS.attach(el, opts); } catch (_) {}
      });
    }
    syncFloatingScrollBoxVisibility(root, null);
    if (window.__floatingScrollInstance && typeof window.__floatingScrollInstance.refresh === "function") {
      try { window.__floatingScrollInstance.refresh(); } catch (_) {}
    }
  };
  if (typeof window.requestAnimationFrame === "function") {
    window.requestAnimationFrame(run);
  } else {
    run();
  }
}

/**
 * Abre un diálogo modal por su ID.
 *
 * @param {string} modalId ID del modal.
 */
export function openModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal) {
    const active = document.activeElement;
    if (active && active !== document.body && typeof active.focus === "function") {
      modal._prevFocus = active;
    }
    modal.classList.add("is-active");
    modal.setAttribute("aria-hidden", "false");
    document.body.classList.add("modal-open");
    refreshFloatingScrolls(modal);
  }
}

/**
 * Cierra un diálogo modal activo por su ID.
 *
 * @param {string} modalId ID del modal.
 */
export function closeModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal) {
    // Oculta pistas flotantes del modal de forma sincrónica antes de retirarlo
    syncFloatingScrollBoxVisibility(modal, true);
    modal.classList.remove("is-active");
    modal.setAttribute("aria-hidden", "true");
    if (!document.querySelector(".modal.is-active")) {
      document.body.classList.remove("modal-open");
    }
    const prev = modal._prevFocus;
    modal._prevFocus = null;
    if (prev && prev.isConnected && typeof prev.focus === "function") {
      try { prev.focus(); } catch (_) {}
    }
  }
}

/**
 * Punto de entrada del módulo `colorState` para el cargador JS del framework.
 *
 * @function colorState
 * @description Inicializa de forma idempotente el estado global reactivo hidratando
 *              capacidades desde el DOM sin sobrescribir una sesión ya restaurada.
 * @returns {Object} Estado reactivo global de Coloristia.
 */
export function colorState() {
  if (typeof window !== "undefined") {
    if (window.__colorStateInitialized) return state;
    window.__colorStateInitialized = true;
    if (!window.__coloristiaInitialized && !window.__colorStateHydrated) {
      hydrateCapabilitiesFromDom();
    }
  }
  return state;
}
