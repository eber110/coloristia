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
  viewMode: "columns",
  visionFilter: "none",
  roleName: "guest",
  roles: ["guest"],
  capabilities: [],
  isPremium: false,
  isAdmin: false,
  premiumEnabled: false,

  // Compositor multi-semilla y bloqueos (Lock)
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
 * Indica si las funciones/indicadores avanzados del estudio son visibles (flag activo o admin).
 *
 * @returns {boolean}
 */
export function isStudioExtendedVisible() {
  return Boolean(state.premiumEnabled || state.isAdmin);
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
 * Devuelve el límite máximo de variaciones permitido según el modo/capacidad actual.
 *
 * @returns {number}
 */
export function getMaxVariations() {
  return (isPremiumMode() || can("engine.oklch")) ? 20 : 15;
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
  state.viewMode = wrapperEl.dataset.view || "columns";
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

  if (!isPremiumMode()) {
    state.mode = "standard";
    if (!can("engine.oklch")) state.colorEngine = "hsv";
    if (!["columns", "strips"].includes(state.viewMode)) state.viewMode = "columns";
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
 * Guarda el estado de trabajo actual en localStorage para no perder colores al recargar.
 */
export function saveWorkspaceToStorage() {
  try {
    const payload = {
      currentColor: state.currentColor,
      defaultColor: state.defaultColor,
      variations: state.variations,
      activeHarmony: state.activeHarmony,
      combineMode: state.combineMode,
      seeds: state.seeds,
      lockedSwatches: state.lockedSwatches,
      colorEngine: state.colorEngine,
      viewMode: state.viewMode
    };
    localStorage.setItem("coloristia_workspace_v2", JSON.stringify(payload));
  } catch (_) {}
}

/**
 * Restaura la última sesión de trabajo guardada si el usuario no trajo parámetros por URL.
 *
 * @returns {boolean} True si se restauró un espacio de trabajo previo.
 */
export function loadWorkspaceFromStorage() {
  try {
    const raw = localStorage.getItem("coloristia_workspace_v2");
    if (!raw) return false;
    const data = JSON.parse(raw);
    if (!data || typeof data !== "object") return false;

    const hex = normalizeHex6(data.currentColor);
    if (hex) {
      state.currentColor = hex;
      state.defaultColor = normalizeHex6(data.defaultColor) || hex;
    }
    if (typeof data.variations === "number") {
      state.variations = Math.max(6, Math.min(getMaxVariations(), data.variations));
    }
    if (typeof data.activeHarmony === "string") {
      state.activeHarmony = data.activeHarmony;
      state.mobileSelectedHarmony = data.activeHarmony;
    }
    const seedCap = getMaxSeedsLimit();
    if (Array.isArray(data.seeds) && data.seeds.length > 0) {
      state.seeds = data.seeds.slice(0, seedCap).map((s, idx) => ({
        id: s.id || `seed-${idx + 1}`,
        hex: normalizeHex6(s.hex) || state.currentColor,
        name: s.name || (idx === 0 ? "Primario" : idx === 1 ? "Secundario" : `Acento ${idx}`),
        role: s.role || (idx === 0 ? "primary" : idx === 1 ? "secondary" : "accent"),
        locked: !!s.locked
      }));
    }
    state.combineMode = resolveAutoCombineMode(state.seeds.length);
    if (data.lockedSwatches && typeof data.lockedSwatches === "object") {
      state.lockedSwatches = data.lockedSwatches;
    }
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
    currentColor: state.currentColor,
    defaultColor: state.defaultColor,
    variations: state.variations,
    activeHarmony: state.activeHarmony,
    combineMode: state.combineMode,
    colorEngine: state.colorEngine,
    seeds: state.seeds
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
    state.currentColor = snap.currentColor || state.currentColor;
    state.defaultColor = snap.defaultColor || state.defaultColor;
    state.variations = snap.variations || state.variations;
    state.activeHarmony = snap.activeHarmony || state.activeHarmony;
    state.mobileSelectedHarmony = state.activeHarmony;
    if (Array.isArray(snap.seeds) && snap.seeds.length > 0) {
      state.seeds = snap.seeds.slice(0, getMaxSeedsLimit());
    }
    state.combineMode = resolveAutoCombineMode(state.seeds.length);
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
  const undoBtn = document.getElementById("undoColorBtn");
  const redoBtn = document.getElementById("redoColorBtn");
  if (undoBtn) {
    undoBtn.disabled = state.historyIndex <= 0;
  }
  if (redoBtn) {
    redoBtn.disabled = state.historyIndex >= state.history.length - 1;
  }
}

/**
 * Sincroniza el estado cromático actual en los parámetros de la URL (?c=...&h=...&v=...) sin recargar.
 */
export function serializeStateToUrl() {
  if (typeof window === "undefined" || !window.history?.replaceState) return;
  try {
    const params = new URLSearchParams(window.location.search);
    params.set("c", state.currentColor.replace(/^#/, ""));
    params.set("s", state.colorSystem);
    params.set("e", state.colorEngine);
    params.set("v", String(state.variations));
    params.set("h", state.activeHarmony);
    if (state.combineMode !== "single") {
      params.set("cm", state.combineMode);
    } else {
      params.delete("cm");
    }
    if (state.seeds.length > 1) {
      params.set("seeds", state.seeds.map((s) => s.hex.replace(/^#/, "")).join(","));
    } else {
      params.delete("seeds");
    }
    const newUrl = `${window.location.pathname}?${params.toString()}`;
    window.history.replaceState(null, "", newUrl);
  } catch (_) {}
}

/**
 * Lee parámetros cromáticos iniciales desde la URL si existen.
 *
 * @returns {boolean} True si se hidrató estado desde la URL.
 */
export function hydrateStateFromUrl() {
  if (typeof window === "undefined") return false;
  try {
    const params = new URLSearchParams(window.location.search);
    const c = params.get("c");
    if (!c) return false;

    const hex = normalizeHex6(c);
    if (!hex) return false;

    state.currentColor = hex;
    state.defaultColor = hex;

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
      state.activeHarmony = h;
      state.mobileSelectedHarmony = h;
    }

    const seedCap = getMaxSeedsLimit();
    const seedsParam = params.get("seeds");
    if (seedsParam) {
      const list = seedsParam.split(",")
        .map((part) => normalizeHex6(part))
        .filter(Boolean)
        .slice(0, seedCap);
      if (list.length > 0) {
        state.seeds = list.map((sHex, idx) => ({
          id: `seed-${idx + 1}`,
          hex: sHex,
          name: idx === 0 ? "Primario" : idx === 1 ? "Secundario" : `Acento ${idx}`,
          role: idx === 0 ? "primary" : idx === 1 ? "secondary" : "accent",
          locked: false
        }));
      }
    } else {
      state.seeds = [{ id: "seed-primary", hex, name: "Primario", role: "primary", locked: false }];
    }
    state.combineMode = resolveAutoCombineMode(state.seeds.length);

    return true;
  } catch (_) {
    return false;
  }
}

/**
 * Copia la URL compartible actual al portapapeles.
 */
export async function copyShareUrl() {
  serializeStateToUrl();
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
 * Abre un diálogo modal por su ID.
 *
 * @param {string} modalId ID del modal.
 */
export function openModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal) {
    modal.classList.add("is-active");
    document.body.classList.add("modal-open");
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
    modal.classList.remove("is-active");
    if (!document.querySelector(".modal.is-active")) {
      document.body.classList.remove("modal-open");
    }
  }
}
