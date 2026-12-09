/**
 * @file colorStudioUi.js
 * @module colorStudioUi
 * @description Galería Curada de Inspiración, Conmutador de Modo Estándar/Premium,
 * Modal Teaser de beneficios Pro y Micro-panel de administración de roles aditivos.
 */

/**
 * Abre el modal explicativo de beneficios Premium destacando la funcionalidad solicitada.
 *
 * @param {string} [featureName='Estudio Cromático Pro'] Característica que motivó el teaser.
 */
export function openPremiumTeaserModal(featureName = "Estudio Cromático Pro") {
  if (!isStudioExtendedVisible()) return;
  const modalEl = document.getElementById("premiumTeaserModal");
  if (!modalEl) return;
  const highlightEl = document.getElementById("premiumTeaserFeatureName");
  if (highlightEl) {
    highlightEl.textContent = featureName;
  }
  openModal("premiumTeaserModal");
}

/**
 * Carga y renderiza la Galería de Paletas Curadas desde `/curadas`.
 *
 * @param {string} [category='all'] Categoría a filtrar.
 */
export async function loadCuratedGallery(category = "all") {
  const grid = document.getElementById("curatedGalleryGrid");
  if (!grid) return;

  grid.innerHTML = `<p class="x16 textc text-center pt20 pb20">Cargando paletas curadas...</p>`;

  try {
    const query = category && category !== "all" ? `?category=${encodeURIComponent(category)}` : "";
    const res = await apiRequest(`/curadas${query}`);
    if (!res || res.status !== "success" || !Array.isArray(res.palettes)) {
      grid.innerHTML = `<p class="x16 textc text-center pt20 pb20">No se pudieron cargar las paletas curadas.</p>`;
      return;
    }

    state.curatedPalettes = res.palettes;
    if (res.palettes.length === 0) {
      grid.innerHTML = `<p class="x16 textc text-center pt20 pb20">No hay paletas en esta categoría.</p>`;
      return;
    }

    grid.innerHTML = "";
    res.palettes.forEach((item) => {
      const seeds = Array.isArray(item.seeds) && item.seeds.length ? item.seeds : [{ hex: "#C42127", role: "primary" }];
      const swatchesHtml = seeds.map((s) => `<span style="background-color:${s.hex}; flex:1; height:100%;"></span>`).join("");

      const showStudioBadges = isStudioExtendedVisible();
      const card = document.createElement("div");
      card.className = `curated-palette-card back2 border4 border4-hover br12 ${showStudioBadges && item.locked ? "is-locked" : ""}`;
      card.innerHTML = `
        <div class="curated-swatches-bar">${swatchesHtml}</div>
        <div class="curated-card-body">
          <div class="curated-card-top">
            <strong class="curated-card-title bold600 texto">${escapeHtml(item.title)}</strong>
            ${showStudioBadges && item.is_premium ? `<span class="pro-badge-pill bold600">${item.locked ? "PRO" : "PRO"}</span>` : ""}
          </div>
          <div class="curated-card-meta">
            <span class="curated-card-cat textc">${escapeHtml(item.category.toUpperCase())} · ${seeds.length} seed${seeds.length > 1 ? "s" : ""}</span>
            <button type="button" class="btn btn-outline btn-xs border4 border4-hover texto back-none br8 pointer curated-apply-btn">
              ${showStudioBadges && item.locked ? "Desbloquear" : "Aplicar"}
            </button>
          </div>
        </div>
      `;

      card.querySelector(".curated-apply-btn").addEventListener("click", () => {
        if (showStudioBadges && item.locked) {
          closeModal("curatedGalleryModal");
          openPremiumTeaserModal(`Paleta Curada Pro: ${item.title}`);
          return;
        }

        const maxAllowed = (typeof getMaxCombinerSeedsAllowed === "function") ? getMaxCombinerSeedsAllowed() : getMaxSeedsLimit();
        const normalizedList = seeds.slice(0, maxAllowed).map((s) => normalizeHex6(s.hex) || "#C42127");
        closeModal("curatedGalleryModal");

        if (normalizedList.length >= 2) {
          state.multi.seeds = normalizedList.map((hex, idx) => {
            const meta = getSeedRoleMeta(idx);
            return {
              id: `curated-${item.id}-${idx}`,
              hex,
              name: meta.name,
              role: meta.role,
              locked: false
            };
          });
          state.multi.activeSeedIndex = 0;
          state.multi.activeStrategy = state.multi.seeds.length >= 3 ? "roles" : "bridge";
          state.multi.viewMode = "composer";
          if (typeof setActiveWorkspace === "function") {
            setActiveWorkspace("multi-seed");
          } else {
            syncWorkspaceMirrors();
            syncPickerFromColor(state.currentColor);
            renderHarmonies();
          }
        } else {
          state.single.hex = normalizedList[0] || "#C42127";
          state.single.viewMode = "columns";
          if (typeof setActiveWorkspace === "function") {
            setActiveWorkspace("palettes");
          } else {
            syncWorkspaceMirrors();
            syncPickerFromColor(state.currentColor);
            renderHarmonies();
          }
        }
      });

      grid.appendChild(card);
    });
  } catch (_) {
    grid.innerHTML = `<p class="x16 textc text-center pt20 pb20">Error al consultar la galería curada.</p>`;
  }
}

/**
 * Carga la lista de usuarios y roles aditivos en el micro-panel de administración.
 */
export async function loadAdminRolesPanel() {
  const container = document.getElementById("adminRolesListContainer");
  if (!container) return;

  container.innerHTML = `<p class="x16 textc text-center pt20 pb20">Cargando usuarios y roles...</p>`;
  try {
    const res = await apiRequest("/admin/roles");
    if (!res || res.status !== "success" || !Array.isArray(res.users)) {
      container.innerHTML = `<p class="x16 textc text-center pt20 pb20">Sin acceso o error al cargar usuarios.</p>`;
      return;
    }

    container.innerHTML = "";
    res.users.forEach((u) => {
      const hasSub = u.roles.includes("subscriber");
      const hasPro = u.roles.includes("premium");
      const hasAdm = u.roles.includes("admin");

      const row = document.createElement("div");
      row.className = "admin-user-role-row back2 border4 br12";
      row.innerHTML = `
        <div class="flex-column gap2">
          <strong class="admin-user-name bold600 texto">${escapeHtml(u.username)} <span class="textc">(#${u.id})</span></strong>
          <span class="admin-user-email textc">${escapeHtml(u.email)}</span>
        </div>
        <div class="flex-row center-start gap8 wrap">
          <button type="button" class="role-toggle-chip ${hasSub ? "is-active" : ""}" data-uid="${u.id}" data-role="subscriber" data-has="${hasSub ? "1" : "0"}">subscriber</button>
          <button type="button" class="role-toggle-chip ${hasPro ? "is-active" : ""}" data-uid="${u.id}" data-role="premium" data-has="${hasPro ? "1" : "0"}">premium</button>
          <button type="button" class="role-toggle-chip ${hasAdm ? "is-active" : ""}" data-uid="${u.id}" data-role="admin" data-has="${hasAdm ? "1" : "0"}">admin</button>
        </div>
      `;

      row.querySelectorAll(".role-toggle-chip").forEach((btn) => {
        btn.addEventListener("click", async () => {
          const uid = btn.dataset.uid;
          const roleSlug = btn.dataset.role;
          const has = btn.dataset.has === "1";
          const endpoint = has ? "/admin/roles/revocar" : "/admin/roles/asignar";

          const formData = new FormData();
          formData.set("user_id", uid);
          formData.set("role_slug", roleSlug);
          formData.set("source", "manual");
          formData.set("_token", getCsrfToken());

          const result = await apiRequest(endpoint, { method: "POST", body: formData });
          if (result && result.status === "success") {
            loadAdminRolesPanel();
          } else {
            notifyApp(result?.message || "No se pudo actualizar el rol.", "danger");
          }
        });
      });

      container.appendChild(row);
    });
  } catch (_) {
    container.innerHTML = `<p class="x16 textc text-center pt20 pb20">Error de conexión al cargar roles.</p>`;
  }
}

/**
 * Inicializa eventos de Galería Curada, Conmutador Estándar/Premium y Panel Admin de Roles.
 */
export function initStudioModeAndCuratedControls() {
  if (typeof window !== "undefined") {
    if (window.__colorStudioUiInitialized) return;
    window.__colorStudioUiInitialized = true;
  }

  const openCuratedBtn = document.getElementById("openCuratedGalleryBtn");
  if (openCuratedBtn) {
    openCuratedBtn.addEventListener("click", () => {
      openModal("curatedGalleryModal");
      loadCuratedGallery("all");
    });
  }

  document.querySelectorAll("[data-curated-cat]").forEach((btn) => {
    btn.addEventListener("click", () => {
      document.querySelectorAll("[data-curated-cat]").forEach((b) => {
        b.classList.remove("is-active", "back6", "textw", "bold600");
        b.classList.add("textc");
      });
      btn.classList.add("is-active", "back6", "textw", "bold600");
      btn.classList.remove("textc");
      loadCuratedGallery(btn.dataset.curatedCat);
    });
  });

  // Conmutador Estándar / Premium (para usuarios con mode.premium)
  const modeToggleBtn = document.getElementById("studioModeToggleBtn");
  if (modeToggleBtn) {
    modeToggleBtn.addEventListener("click", async () => {
      if (!can("mode.premium")) {
        openPremiumTeaserModal("Modo Estudio Pro");
        return;
      }

      const nextMode = state.mode === "premium" ? "standard" : "premium";
      const formData = new FormData();
      formData.set("preferred_mode", nextMode);
      formData.set("_token", getCsrfToken());

      try {
        const res = await apiRequest("/usuario/preferencias", { method: "POST", body: formData });
        if (res && res.status === "success") {
          window.location.reload();
        } else {
          notifyApp(res?.message || "No se pudo cambiar el modo.", "danger");
        }
      } catch (_) {
        notifyApp("Error al cambiar el modo del estudio.", "danger");
      }
    });
  }

  const proBenefitsBtn = document.getElementById("openProBenefitsBtn");
  if (proBenefitsBtn) {
    proBenefitsBtn.addEventListener("click", () => openPremiumTeaserModal("Estudio Cromático Pro"));
  }

  const openAdminBtn = document.getElementById("openAdminRolesBtn");
  if (openAdminBtn) {
    openAdminBtn.addEventListener("click", () => {
      openModal("adminRolesModal");
      loadAdminRolesPanel();
    });
  }
}

/**
 * Punto de entrada del módulo `colorStudioUi` para el cargador JS del framework.
 *
 * @function colorStudioUi
 * @description Inicializa de forma idempotente la galería curada, el conmutador de modo y el panel de roles.
 * @returns {void}
 */
export function colorStudioUi() {
  initStudioModeAndCuratedControls();
}
