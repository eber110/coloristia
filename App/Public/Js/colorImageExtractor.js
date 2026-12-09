/**
 * @file colorImageExtractor.js
 * @module colorImageExtractor
 * @description Extractor de paletas cromáticas 100% client-side desde imágenes
 * (Drag & Drop con fileDropzone.js, pegado Ctrl+V, cuantización K-Means sobre Canvas,
 * perfiles de extracción y marcadores circulares arrastrables).
 */

const extractorState = {
  imageLoaded: false,
  profile: "balanced",
  swatches: [], // [{ hex, r, g, b, nx, ny }]
  activeIndex: 0
};

/**
 * Ejecuta cuantización K-Means rápida sobre los píxeles de un canvas según perfil.
 *
 * @param {HTMLCanvasElement} canvas Lienzo con la imagen dibujada.
 * @param {string} [profile='balanced'] 'balanced' | 'vibrant' | 'editorial' | 'dark'
 * @param {number} [k=5] Cantidad de colores a extraer.
 * @returns {Array<{hex: string, r: number, g: number, b: number, nx: number, ny: number}>}
 */
export function extractPaletteFromCanvas(canvas, profile = "balanced", k = 5) {
  const ctx = canvas.getContext("2d", { willReadFrequently: true });
  if (!ctx || canvas.width <= 0 || canvas.height <= 0) return [];

  const w = canvas.width;
  const h = canvas.height;
  const imgData = ctx.getImageData(0, 0, w, h).data;

  // Muestreo estratificado (máximo ~1800 píxeles para máxima fluidez)
  const totalPixels = w * h;
  const step = Math.max(1, Math.floor(totalPixels / 1800));
  const samples = [];

  for (let i = 0; i < totalPixels; i += step) {
    const idx = i * 4;
    const a = imgData[idx + 3];
    if (a < 180) continue;

    const r = imgData[idx];
    const g = imgData[idx + 1];
    const b = imgData[idx + 2];
    const hsl = rgbToHsl(r, g, b);

    if (profile === "vibrant" && hsl.s < 32) continue;
    if (profile === "dark" && hsl.l > 48) continue;
    if (profile === "editorial" && (hsl.s > 78 || hsl.l < 15 || hsl.l > 92)) continue;

    const px = i % w;
    const py = Math.floor(i / w);
    samples.push({ r, g, b, nx: px / w, ny: py / h });
  }

  // Respaldo si el filtro de perfil fue muy estricto
  if (samples.length < k) {
    for (let i = 0; i < totalPixels; i += step) {
      const idx = i * 4;
      if (imgData[idx + 3] < 128) continue;
      samples.push({
        r: imgData[idx],
        g: imgData[idx + 1],
        b: imgData[idx + 2],
        nx: (i % w) / w,
        ny: Math.floor(i / w) / h
      });
    }
  }

  if (samples.length === 0) return [];

  // Inicialización espaciada de centroides
  const centroids = [];
  for (let c = 0; c < k; c++) {
    const s = samples[Math.floor((c / k) * samples.length)];
    centroids.push({ r: s.r, g: s.g, b: s.b });
  }

  // 8 iteraciones de K-Means
  const assignments = new Array(samples.length).fill(0);
  for (let iter = 0; iter < 8; iter++) {
    const sums = Array.from({ length: k }, () => ({ r: 0, g: 0, b: 0, count: 0 }));

    for (let i = 0; i < samples.length; i++) {
      const p = samples[i];
      let bestDist = Infinity;
      let bestC = 0;
      for (let c = 0; c < k; c++) {
        const cent = centroids[c];
        const dr = p.r - cent.r;
        const dg = p.g - cent.g;
        const db = p.b - cent.b;
        const dist = dr * dr + dg * dg + db * db;
        if (dist < bestDist) {
          bestDist = dist;
          bestC = c;
        }
      }
      assignments[i] = bestC;
      sums[bestC].r += p.r;
      sums[bestC].g += p.g;
      sums[bestC].b += p.b;
      sums[bestC].count += 1;
    }

    for (let c = 0; c < k; c++) {
      if (sums[c].count > 0) {
        centroids[c].r = Math.round(sums[c].r / sums[c].count);
        centroids[c].g = Math.round(sums[c].g / sums[c].count);
        centroids[c].b = Math.round(sums[c].b / sums[c].count);
      }
    }
  }

  // Ubicar el píxel representativo más cercano para cada marcador sobre la imagen
  const results = [];
  const seenHex = new Set();

  for (let c = 0; c < k; c++) {
    const cent = centroids[c];
    let closestSample = samples[0];
    let minD = Infinity;

    for (let i = 0; i < samples.length; i++) {
      const p = samples[i];
      const d = (p.r - cent.r) ** 2 + (p.g - cent.g) ** 2 + (p.b - cent.b) ** 2;
      if (d < minD) {
        minD = d;
        closestSample = p;
      }
    }

    const hex = rgbToHex(cent.r, cent.g, cent.b);
    if (!seenHex.has(hex)) {
      seenHex.add(hex);
      results.push({
        hex,
        r: cent.r,
        g: cent.g,
        b: cent.b,
        nx: closestSample.nx,
        ny: closestSample.ny
      });
    }
  }

  return results;
}

/**
 * Muestrea el color RGB exacto de una coordenada normalizada (0..1) en el canvas.
 *
 * @param {HTMLCanvasElement} canvas Lienzo activo.
 * @param {number} nx Coordenada X normalizada.
 * @param {number} ny Coordenada Y normalizada.
 * @returns {{r: number, g: number, b: number, hex: string}}
 */
function sampleCanvasAt(canvas, nx, ny) {
  const ctx = canvas.getContext("2d", { willReadFrequently: true });
  const x = Math.max(0, Math.min(canvas.width - 1, Math.round(nx * (canvas.width - 1))));
  const y = Math.max(0, Math.min(canvas.height - 1, Math.round(ny * (canvas.height - 1))));
  const px = ctx.getImageData(x, y, 1, 1).data;
  return {
    r: px[0],
    g: px[1],
    b: px[2],
    hex: rgbToHex(px[0], px[1], px[2])
  };
}

/**
 * Renderiza los marcadores arrastrables sobre la imagen y las tarjetas extraídas.
 */
function renderExtractedSwatchesAndMarkers() {
  const markersLayer = document.getElementById("imageExtractorMarkers");
  const swatchesGrid = document.getElementById("imageExtractedSwatches");
  const canvas = document.getElementById("imageExtractorCanvas");
  if (!markersLayer || !swatchesGrid || !canvas) return;

  markersLayer.innerHTML = "";
  swatchesGrid.innerHTML = "";

  extractorState.swatches.forEach((sw, idx) => {
    // Marcador circular arrastrable
    const marker = document.createElement("div");
    marker.className = `image-eyedropper-marker ${idx === extractorState.activeIndex ? "is-active" : ""}`;
    marker.style.left = `${(sw.nx * 100).toFixed(2)}%`;
    marker.style.top = `${(sw.ny * 100).toFixed(2)}%`;
    marker.style.backgroundColor = sw.hex;
    marker.title = `Muestra ${idx + 1}: ${sw.hex} (arrastra para mover)`;

    let dragging = false;
    const moveMarker = (clientX, clientY) => {
      const rect = markersLayer.getBoundingClientRect();
      if (rect.width <= 0 || rect.height <= 0) return;
      const nx = Math.max(0, Math.min(1, (clientX - rect.left) / rect.width));
      const ny = Math.max(0, Math.min(1, (clientY - rect.top) / rect.height));
      const sampled = sampleCanvasAt(canvas, nx, ny);
      sw.nx = nx;
      sw.ny = ny;
      sw.r = sampled.r;
      sw.g = sampled.g;
      sw.b = sampled.b;
      sw.hex = sampled.hex;
      marker.style.left = `${(nx * 100).toFixed(2)}%`;
      marker.style.top = `${(ny * 100).toFixed(2)}%`;
      marker.style.backgroundColor = sw.hex;

      const chip = swatchesGrid.children[idx];
      if (chip) {
        chip.style.backgroundColor = sw.hex;
        chip.style.color = getAccessibleTextColor(sw.r, sw.g, sw.b);
        const hexLabel = chip.querySelector(".extracted-hex-label");
        if (hexLabel) hexLabel.textContent = sw.hex;
      }
    };

    marker.addEventListener("pointerdown", (e) => {
      dragging = true;
      extractorState.activeIndex = idx;
      if (marker.setPointerCapture) {
        try { marker.setPointerCapture(e.pointerId); } catch (_) {}
      }
      e.preventDefault();
    });
    marker.addEventListener("pointermove", (e) => {
      if (!dragging) return;
      moveMarker(e.clientX, e.clientY);
      e.preventDefault();
    });
    const endDrag = () => { dragging = false; };
    marker.addEventListener("pointerup", endDrag);
    marker.addEventListener("pointercancel", endDrag);

    markersLayer.appendChild(marker);

    // Swatch extraído
    const textCol = getAccessibleTextColor(sw.r, sw.g, sw.b);
    const chip = document.createElement("button");
    chip.type = "button";
    chip.className = "extracted-swatch-chip";
    chip.style.backgroundColor = sw.hex;
    chip.style.color = textCol;
    chip.innerHTML = `
      <span class="extracted-hex-label font-mono bold600">${sw.hex}</span>
      <span class="extracted-idx-label">#${idx + 1}</span>
      <span class="copy-hint bold600">Copiar</span>
    `;
    chip.addEventListener("click", () => {
      extractorState.activeIndex = idx;
    });
    bindCopyFeedback(chip, () => sw.hex);
    swatchesGrid.appendChild(chip);
  });
}

/**
 * Carga un objeto Blob/File de imagen en el canvas del extractor y extrae sus tonos.
 *
 * @param {File|Blob} file Archivo de imagen.
 */
export function loadImageFileIntoExtractor(file) {
  if (!file || !file.type || !file.type.startsWith("image/")) {
    notifyApp("Selecciona o pega un archivo de imagen válido.", "caution");
    return;
  }

  const canvas = document.getElementById("imageExtractorCanvas");
  const stage = document.getElementById("imageExtractorStage");
  const actionsBar = document.getElementById("imageExtractorActions");
  if (!canvas) return;

  const reader = new FileReader();
  reader.onload = () => {
    const img = new Image();
    img.onload = () => {
      const maxW = 460;
      const scale = img.width > maxW ? maxW / img.width : 1;
      canvas.width = Math.max(40, Math.round(img.width * scale));
      canvas.height = Math.max(40, Math.round(img.height * scale));
      const ctx = canvas.getContext("2d");
      ctx.drawImage(img, 0, 0, canvas.width, canvas.height);

      extractorState.imageLoaded = true;
      if (stage) stage.style.display = "block";
      if (actionsBar) actionsBar.style.display = "flex";

      extractorState.swatches = extractPaletteFromCanvas(canvas, extractorState.profile, 5);
      renderExtractedSwatchesAndMarkers();
    };
    img.src = String(reader.result);
  };
  reader.readAsDataURL(file);
}

/**
 * Inicializa el modal y eventos del Extractor de Paletas desde Imagen.
 */
export function initImageExtractorControls() {
  if (typeof window !== "undefined") {
    if (window.__colorImageExtractorInitialized) return;
    window.__colorImageExtractorInitialized = true;
  }

  const openBtn = document.getElementById("openImageExtractorBtn");
  const fileInput = document.getElementById("imageExtractorInput");
  const profileSelect = document.getElementById("extractProfileSelect");
  const applySingleBtn = document.getElementById("applyExtractedSingleBtn");
  const applyMultiBtn = document.getElementById("applyExtractedMultiBtn");

  if (openBtn) {
    openBtn.addEventListener("click", () => {
      openModal("imageExtractorModal");
      if (typeof window !== "undefined" && typeof window.fileDropzone === "function") {
        try { window.fileDropzone(); } catch (_) {}
      }
    });
  }

  if (fileInput) {
    fileInput.addEventListener("change", (e) => {
      // Cuando fileDropzone gestiona el input, ignoramos el evento nativo para esperar
      // el evento `change` validado (MIME/tamaño) que emite fileDropzone.
      if (fileInput.dataset.dropzoneInitialized === "true" && e.isTrusted) return;
      const file = e.target.files?.[0] || fileInput._selectedFiles?.[0];
      if (file) loadImageFileIntoExtractor(file);
    });
  }

  // Soporte de pegado rápido (Ctrl+V) cuando el modal está abierto
  document.addEventListener("paste", (e) => {
    const modal = document.getElementById("imageExtractorModal");
    if (!modal || !modal.classList.contains("is-active")) return;
    const items = e.clipboardData?.items || [];
    for (const item of items) {
      if (item.type && item.type.startsWith("image/")) {
        const blob = item.getAsFile();
        if (blob) {
          loadImageFileIntoExtractor(blob);
          break;
        }
      }
    }
  });

  if (profileSelect) {
    profileSelect.addEventListener("change", (e) => {
      const targetProfile = e.target.value;
      if (targetProfile !== "balanced" && !can("image.extract.pro")) {
        profileSelect.value = "balanced";
        if (isStudioExtendedVisible() && typeof openPremiumTeaserModal === "function") {
          openPremiumTeaserModal("Perfiles Pro de Extracción de Imagen");
        }
        return;
      }
      extractorState.profile = targetProfile;
      const canvas = document.getElementById("imageExtractorCanvas");
      if (extractorState.imageLoaded && canvas) {
        extractorState.swatches = extractPaletteFromCanvas(canvas, extractorState.profile, 5);
        renderExtractedSwatchesAndMarkers();
      }
    });
  }

  if (applySingleBtn) {
    applySingleBtn.addEventListener("click", () => {
      const chosen = extractorState.swatches[extractorState.activeIndex] || extractorState.swatches[0];
      if (!chosen) return;
      state.single.hex = normalizeHex6(chosen.hex) || chosen.hex;
      state.single.viewMode = "columns";
      closeModal("imageExtractorModal");
      if (typeof setActiveWorkspace === "function") {
        setActiveWorkspace("palettes");
      } else {
        setSeedColor(chosen.hex, true);
      }
    });
  }

  if (applyMultiBtn) {
    applyMultiBtn.addEventListener("click", () => {
      if (!can("seeds.multi.basic") && !can("image.extract.pro")) {
        openModal("loginModal");
        return;
      }
      const limit = can("seeds.multi.pro") ? 6 : 3;
      const picked = extractorState.swatches.slice(0, limit);
      if (picked.length === 0) return;

      state.multi.seeds = picked.map((sw, idx) => {
        const meta = getSeedRoleMeta(idx);
        return {
          id: `img-seed-${idx + 1}`,
          hex: normalizeHex6(sw.hex) || sw.hex,
          name: meta.name,
          role: meta.role,
          locked: false
        };
      });
      ensureMultiSeedsMinimum(state.multi.seeds[0]?.hex);
      state.multi.activeSeedIndex = 0;
      state.multi.activeStrategy = state.multi.seeds.length >= 3 ? "roles" : "bridge";
      state.multi.viewMode = "composer";
      closeModal("imageExtractorModal");
      if (typeof setActiveWorkspace === "function") {
        setActiveWorkspace("multi-seed");
      } else {
        syncWorkspaceMirrors();
        syncPickerFromColor(state.currentColor);
        renderHarmonies();
      }
    });
  }
}

/**
 * Punto de entrada del módulo `colorImageExtractor` para el cargador JS del framework.
 *
 * @function colorImageExtractor
 * @description Inicializa de forma idempotente el extractor de paletas desde imagen.
 * @returns {void}
 */
export function colorImageExtractor() {
  initImageExtractorControls();
}
