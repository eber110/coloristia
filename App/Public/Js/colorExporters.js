/**
 * @file colorExporters.js
 * @module colorExporters
 * @description Generadores de exportación contextuales para Estudio de Paletas y Estudio Multi-Semilla:
 * CSS Variables, Tailwind v3, Tailwind v4 (@theme OKLCH), SCSS, JSON Tokens, Figma W3C DTCG,
 * SVG copiable y Tarjeta PNG. Incluye siempre las variaciones activas (6–20), body, text-primary,
 * text-secondary y semánticos (success, warning, danger, info), más escalas opcionales 50–950 por rol.
 */

const EXPORT_STANDARD_SHADES = [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950];

/**
 * Formatea cualquier código HEX al sistema de representación elegido.
 *
 * @param {string} hex Código HEX.
 * @param {string} [system=state.colorSystem] Sistema ('hex'|'rgb'|'hsl'|'hsv'|'cmyk'|'oklch').
 * @returns {string}
 */
function formatHexToken(hex, system = state.colorSystem) {
  const rgb = hexToRgb(hex) || { r: 15, g: 23, b: 42 };
  const obj = buildColorObject(rgb.r, rgb.g, rgb.b, 0, 0);
  return formatColorValue(obj, system);
}

/**
 * Calcula la etiqueta de paso para escalas de 6 a 20 variaciones.
 *
 * @param {number} index Índice 0..total-1.
 * @param {number} total Total de variaciones.
 * @returns {number}
 */
function getExportShadeKey(index, total) {
  return total <= EXPORT_STANDARD_SHADES.length
    ? EXPORT_STANDARD_SHADES[index]
    : (index + 1) * 50;
}

/**
 * Puebla dinámicamente `#exportScopeSelect` y la visibilidad del acordeón avanzado según el estudio activo.
 *
 * @param {string|null} [preferredTarget=null] Alcance preferido.
 * @returns {string} Alcance efectivo seleccionado.
 */
export function syncExportModalControls(preferredTarget = null) {
  const scopeSelect = document.getElementById("exportScopeSelect");
  const badgeEl = document.getElementById("exportWorkspaceBadge");
  const advAccordion = document.getElementById("exportAdvancedOptionsAccordion");
  const includeRolesCb = document.getElementById("exportIncludeRoleScales");
  const includeNeutralsCb = document.getElementById("exportIncludeNeutrals");
  const isMulti = state.activeWorkspace === "multi-seed";

  if (badgeEl) {
    badgeEl.textContent = isMulti
      ? `Estudio Multi-Semilla · ${state.multi.seeds.length} semillas`
      : "Estudio de Paletas";
  }

  if (advAccordion) {
    advAccordion.classList.toggle("hidden", !isMulti);
  }
  if (includeRolesCb) {
    includeRolesCb.checked = Boolean(state.multi.includeRoleScalesInExport);
  }
  if (includeNeutralsCb) {
    includeNeutralsCb.checked = Boolean(state.multi.includeNeutralsInExport);
  }

  let effectiveTarget = preferredTarget || state.exportTarget;

  if (isMulti) {
    ensureMultiSeedsMinimum(state.single.hex);
    const validTargets = can("seeds.multi.pro")
      ? ["roles", "bridge", "cross", "seeds-only"]
      : ["roles", "bridge", "seeds-only"];
    if (!validTargets.includes(effectiveTarget)) {
      effectiveTarget = state.multi.activeStrategy || "roles";
    }

    if (scopeSelect) {
      const canCross = can("seeds.multi.pro");
      const showCrossOpt = canCross || isStudioExtendedVisible();
      scopeSelect.innerHTML = `
        <option value="roles">Sistema UI 60–30–10</option>
        <option value="bridge">Puente Perceptual (OKLCH)</option>
        ${showCrossOpt ? `<option value="cross" ${canCross ? "" : "disabled"}>Armonización Cruzada${canCross ? "" : " (Pro)"}</option>` : ""}
        <option value="seeds-only">Semillas Base (${state.multi.seeds.length} roles)</option>
      `;
      scopeSelect.value = effectiveTarget;
    }
  } else {
    const validHarmonies = Object.keys(HARMONY_RULES);
    if (effectiveTarget !== "all" && !validHarmonies.includes(effectiveTarget)) {
      effectiveTarget = state.single.activeHarmony || "monochromatic";
    }

    if (scopeSelect) {
      const activeKey = state.single.activeHarmony || "monochromatic";
      const optionsHtml = validHarmonies.map((key) => {
        const rule = HARMONY_RULES[key];
        const suffix = key === activeKey ? " (Activa)" : "";
        return `<option value="${key}">${escapeHtml(rule.name)}${suffix}</option>`;
      }).join("");
      scopeSelect.innerHTML = `
        <optgroup label="Armonías Individuales">
          ${optionsHtml}
        </optgroup>
        <option value="all">Todas las Armonías (12)</option>
      `;
      scopeSelect.value = effectiveTarget;
    }
  }

  state.exportTarget = effectiveTarget;
  return effectiveTarget;
}

/**
 * Construye el payload completo de exportación para el estudio y alcance seleccionados.
 * Garantiza en TODOS los casos:
 * 1. Variaciones activas (6–20)
 * 2. body, text-primary y text-secondary (modo claro y oscuro)
 * 3. success, warning, danger (+ info)
 * 4. Opcionalmente en Multi-Semilla: escalas 50–950 por rol y neutrales 50–950.
 *
 * @param {string} target Alcance seleccionado.
 * @returns {Object}
 */
export function buildExportPayload(target) {
  const isMulti = state.activeWorkspace === "multi-seed";

  if (isMulti) {
    ensureMultiSeedsMinimum(state.single.hex);
    const seeds = state.multi.seeds;
    const anchorHex = seeds[0].hex;
    const strategy = ["roles", "bridge", "cross", "seeds-only"].includes(target)
      ? target
      : (state.multi.activeStrategy || "roles");

    const roles = seeds.map((s, idx) => {
      const meta = getSeedRoleMeta(idx);
      const rgb = hexToRgb(s.hex) || { r: 196, g: 33, b: 39 };
      return {
        role: meta.role,
        name: meta.name,
        hex: s.hex,
        colorObj: buildColorObject(rgb.r, rgb.g, rgb.b, idx, 0)
      };
    });

    let variantColors = [];
    let displayName = "Sistema Multi-Semilla";
    let description = "";

    if (strategy === "seeds-only") {
      displayName = `Semillas Base (${roles.length} roles)`;
      description = "Colores semilla base del Estudio Multi-Semilla.";
      variantColors = roles.map((r) => ({ ...r.colorObj, roleTag: r.name }));
    } else {
      const combined = generateCombinedPalette(seeds, strategy, getEffectiveVariations(), state.colorEngine);
      displayName = combined.title;
      description = combined.description;
      variantColors = combined.colors.map((c, idx) => state.multi.lockedSwatches[`${strategy}:${idx}`] || c);
    }

    const includeRoleScales = Boolean(state.multi.includeRoleScalesInExport);
    const includeNeutrals = Boolean(state.multi.includeNeutralsInExport);

    const roleScales = includeRoleScales
      ? roles.map((r) => ({
          role: r.role,
          name: r.name,
          hex: r.hex,
          steps: generateSeedRoleScale(r.hex, state.colorEngine)
        }))
      : [];

    return {
      workspace: "multi-seed",
      scopeKey: strategy,
      isAllHarmonies: false,
      displayName,
      description,
      anchorHex,
      roles,
      variantColors,
      allHarmonies: null,
      surfaceText: computeSystemSurfaceAndTextTokens(anchorHex, variantColors),
      semantics: generateSemanticColors(anchorHex),
      neutrals: generateTintedNeutrals(anchorHex),
      includeRoleScales,
      includeNeutrals,
      roleScales
    };
  }

  // Estudio de Paletas (1 semilla)
  const data = generateAllHarmonies(state.single.hex, getEffectiveVariations(), "family", state.colorEngine);
  const anchorHex = data.seed.hex;
  const isAll = target === "all";
  const resolvedKey = (!isAll && data.harmonies[target])
    ? target
    : (data.harmonies[state.single.activeHarmony] ? state.single.activeHarmony : "monochromatic");

  const activeItem = data.harmonies[resolvedKey] || data.harmonies.monochromatic;
  const resolvedColors = activeItem.colors.map((c, idx) => state.single.lockedSwatches[`${resolvedKey}:${idx}`] || c);

  const allHarmonies = isAll
    ? Object.fromEntries(
        Object.entries(data.harmonies).map(([k, item]) => [
          k,
          {
            rule: item.rule,
            colors: item.colors.map((c, idx) => state.single.lockedSwatches[`${k}:${idx}`] || c)
          }
        ])
      )
    : null;

  return {
    workspace: "palettes",
    scopeKey: isAll ? "all" : resolvedKey,
    isAllHarmonies: isAll,
    displayName: isAll ? "Todas las Armonías (12)" : activeItem.rule.name,
    description: isAll ? "Colección completa de las 12 armonías cromáticas." : activeItem.rule.description,
    anchorHex,
    roles: [{ role: "primary", name: "Base", hex: anchorHex, colorObj: buildColorObject(data.seed.rgb.r, data.seed.rgb.g, data.seed.rgb.b, 0, 0) }],
    variantColors: resolvedColors,
    allHarmonies,
    surfaceText: computeSystemSurfaceAndTextTokens(anchorHex, resolvedColors),
    semantics: generateSemanticColors(anchorHex),
    neutrals: generateTintedNeutrals(anchorHex),
    includeRoleScales: false,
    includeNeutrals: false,
    roleScales: []
  };
}

/**
 * Abre el modal de exportación preseleccionando el alcance contextual del estudio activo.
 *
 * @param {string|null} [preferredTarget=null] Alcance deseado (null = por defecto del estudio activo).
 */
export function openExportModalForHarmony(preferredTarget = null) {
  const defaultTarget = state.activeWorkspace === "multi-seed"
    ? (state.multi.activeStrategy || "roles")
    : (state.single.activeHarmony || "monochromatic");
  syncExportModalControls(preferredTarget || defaultTarget);
  openModal("exportModal");
  renderExportCode();
}

/**
 * Genera el código SVG descargable/copiable para el estudio y paleta activos.
 *
 * @param {Array<Object>} colors Lista de colores.
 * @param {string} title Título de la paleta.
 * @param {Object|null} [payload=null] Payload de exportación opcional para incluir tokens base.
 * @returns {string}
 */
export function generatePaletteSvgString(colors, title = "Coloristia Palette", payload = null) {
  const width = Math.max(680, colors.length * 88);
  const height = payload ? 270 : 220;
  const colW = width / Math.max(1, colors.length);
  const rects = colors.map((c, idx) => {
    const x = (idx * colW).toFixed(2);
    const w = (colW + 0.5).toFixed(2);
    const subTag = c.roleTag ? `<text x="${(idx * colW + colW / 2).toFixed(2)}" y="218" font-family="system-ui, sans-serif" font-size="9" fill="#94a3b8" text-anchor="middle">${escapeHtml(c.roleTag)}</text>` : "";
    return `  <g>
    <rect x="${x}" y="46" width="${w}" height="132" fill="${c.hex}" />
    <text x="${(idx * colW + colW / 2).toFixed(2)}" y="200" font-family="monospace" font-size="11" fill="#e2e8f0" text-anchor="middle">${c.hex}</text>
    ${subTag}
  </g>`;
  }).join("\n");

  let tokensFooter = "";
  if (payload) {
    const st = payload.surfaceText.light;
    const semMap = Object.fromEntries(payload.semantics.map((s) => [s.semanticKey, s.hex]));
    const summary = `Body ${st.body} · Text Primary ${st.textPrimary} · Text Secondary ${st.textSecondary} · Success ${semMap.success} · Warning ${semMap.warning} · Danger ${semMap.danger}`;
    tokensFooter = `\n  <text x="20" y="250" font-family="monospace" font-size="10.5" fill="#94a3b8">${escapeHtml(summary)}</text>`;
  }

  return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${width} ${height}" width="${width}" height="${height}">
  <rect width="${width}" height="${height}" rx="16" fill="#0f1117" />
  <text x="20" y="28" font-family="system-ui, sans-serif" font-size="14" font-weight="600" fill="#ffffff">${escapeHtml(title)}</text>
${rects}${tokensFooter}
</svg>`;
}

/**
 * Descarga una tarjeta PNG profesional generada 100% en cliente usando HTML5 Canvas.
 *
 * @param {Array<Object>} colors Colores a dibujar.
 * @param {string} title Título de la tarjeta.
 * @param {string} baseHex Color semilla o ancla.
 * @param {Object|null} [payload=null] Payload opcional con roles, texto/body y semánticos.
 */
export function downloadPalettePngCard(colors, title, baseHex, payload = null) {
  if (typeof document === "undefined") return;
  const list = colors && colors.length ? colors : [buildColorObject(196, 33, 39)];
  const width = Math.max(1020, list.length * 88 + 80);
  const height = payload ? 600 : 520;
  const canvas = document.createElement("canvas");
  canvas.width = width;
  canvas.height = height;
  const ctx = canvas.getContext("2d");
  if (!ctx) return;

  ctx.fillStyle = "#0b0d13";
  ctx.fillRect(0, 0, width, height);

  ctx.fillStyle = "#ffffff";
  ctx.font = "bold 26px system-ui, -apple-system, sans-serif";
  ctx.fillText(title || "Coloristia Studio Palette", 40, 54);

  const studioLabel = payload?.workspace === "multi-seed"
    ? `Estudio Multi-Semilla (${payload.roles.length} semillas)`
    : "Estudio de Paletas";
  ctx.fillStyle = "#94a3b8";
  ctx.font = "15px monospace";
  ctx.fillText(`${studioLabel}  |  Ancla: ${baseHex}  |  Motor: ${state.colorEngine.toUpperCase()}  |  ${list.length} tonos`, 40, 84);

  const padX = 40;
  const gap = 8;
  const availW = width - padX * 2 - gap * (list.length - 1);
  const cardW = availW / list.length;
  const cardY = 114;
  const cardH = 290;

  list.forEach((c, idx) => {
    const x = padX + idx * (cardW + gap);
    ctx.fillStyle = c.hex;
    ctx.beginPath();
    if (ctx.roundRect) {
      ctx.roundRect(x, cardY, cardW, cardH, 10);
    } else {
      ctx.rect(x, cardY, cardW, cardH);
    }
    ctx.fill();

    ctx.fillStyle = "#e2e8f0";
    ctx.font = "bold 11px monospace";
    ctx.textAlign = "center";
    ctx.fillText(c.hex, x + cardW / 2, cardY + cardH + 22, cardW);

    ctx.fillStyle = "#94a3b8";
    ctx.font = "10px system-ui, sans-serif";
    ctx.fillText(c.roleTag || c.name || "", x + cardW / 2, cardY + cardH + 40, cardW);
  });

  if (payload) {
    const st = payload.surfaceText.light;
    const semMap = Object.fromEntries(payload.semantics.map((s) => [s.semanticKey, s.hex]));
    const chips = [
      { label: "Body", hex: st.body },
      { label: "Text Primary", hex: st.textPrimary },
      { label: "Text Secondary", hex: st.textSecondary },
      { label: "Success", hex: semMap.success || "#10B981" },
      { label: "Warning", hex: semMap.warning || "#F59E0B" },
      { label: "Danger", hex: semMap.danger || "#EF4444" }
    ];
    const chipW = (width - padX * 2 - gap * (chips.length - 1)) / chips.length;
    const chipY = 486;
    chips.forEach((ch, idx) => {
      const cx = padX + idx * (chipW + gap);
      ctx.fillStyle = "#12151f";
      ctx.fillRect(cx, chipY, chipW, 64);
      ctx.fillStyle = ch.hex;
      ctx.fillRect(cx + 10, chipY + 14, 34, 34);
      ctx.textAlign = "left";
      ctx.fillStyle = "#cbd5e1";
      ctx.font = "bold 11px system-ui, sans-serif";
      ctx.fillText(ch.label, cx + 52, chipY + 28, chipW - 58);
      ctx.fillStyle = "#94a3b8";
      ctx.font = "11px monospace";
      ctx.fillText(ch.hex, cx + 52, chipY + 46, chipW - 58);
    });
  }

  ctx.textAlign = "left";
  ctx.fillStyle = "#64748b";
  ctx.font = "13px system-ui, sans-serif";
  ctx.fillText("Generado con Coloristia", 40, height - 20);

  const link = document.createElement("a");
  link.download = `coloristia-${payload?.workspace || "palette"}-${baseHex.replace("#", "").toLowerCase()}.png`;
  link.href = canvas.toDataURL("image/png");
  link.click();
}

/**
 * Renderiza el código de exportación en el modal según formato, estudio y alcance.
 *
 * @param {string|null} [format] 'css' | 'tailwind' | 'tailwind4' | 'scss' | 'json' | 'figma' | 'svg'
 * @param {string|null} [target] Alcance contextual del estudio activo.
 */
export function renderExportCode(format = null, target = null) {
  if (format) {
    const proFormats = ["tailwind4", "scss", "figma", "svg"];
    if (proFormats.includes(format) && !can("palette.export.pro")) {
      if (isStudioExtendedVisible() && typeof openPremiumTeaserModal === "function") {
        openPremiumTeaserModal("Exportación Pro (Tailwind v4, SCSS, Figma Tokens, SVG y PNG)");
      }
      return;
    }
    state.exportFormat = format;
  }

  const currentTarget = syncExportModalControls(target !== null && target !== undefined ? target : state.exportTarget);
  const currentFormat = state.exportFormat || "css";

  document.querySelectorAll(".export-tab-btn").forEach((btn) => {
    const isActive = btn.dataset.exportFormat === currentFormat;
    btn.classList.toggle("is-active", isActive);
    btn.classList.toggle("back6", isActive);
    btn.classList.toggle("textw", isActive);
    btn.classList.toggle("bold600", isActive);
    btn.classList.toggle("textc", !isActive);
  });

  const labelEl = document.getElementById("exportFormatLabel");
  const previewEl = document.getElementById("exportCodePreview");
  const modalTitleEl = document.getElementById("exportModalTitle");
  const downloadPngBtn = document.getElementById("downloadExportPngBtn");
  if (!previewEl) return;

  if (downloadPngBtn) {
    downloadPngBtn.style.display = can("palette.export.pro") ? "inline-flex" : "none";
  }

  const payload = buildExportPayload(currentTarget);
  const isMulti = payload.workspace === "multi-seed";
  const sys = state.colorSystem || "hex";
  const sysUpper = sys.toUpperCase();
  const baseFmt = formatHexToken(payload.anchorHex, sys);

  const semByKey = {};
  payload.semantics.forEach((s) => {
    semByKey[s.semanticKey] = s;
  });

  const stLight = payload.surfaceText.light;
  const stDark = payload.surfaceText.dark;

  if (modalTitleEl) {
    modalTitleEl.textContent = isMulti
      ? `Exportar Multi-Semilla: ${payload.displayName}`
      : (payload.isAllHarmonies ? "Exportar Todas las Armonías (12)" : `Exportar Paleta: ${payload.displayName}`);
  }

  let codeOutput = "";

  // =========================================================================
  // 1. CSS CUSTOM PROPERTIES (:root + [data-theme="dark"])
  // =========================================================================
  if (currentFormat === "css") {
    if (labelEl) {
      labelEl.textContent = `Formato: CSS (:root) | ${payload.displayName} | ${payload.variantColors.length} variaciones | ${sysUpper}`;
    }

    const lines = [
      "/* ==================================================",
      ` * Coloristia — ${isMulti ? "Estudio Multi-Semilla" : "Estudio de Paletas"}`,
      ` * Alcance: ${payload.displayName} | Motor: ${state.colorEngine.toUpperCase()} | Sistema: ${sysUpper}`,
      ` * Ancla Principal: ${baseFmt} (${payload.anchorHex})`,
      " * ================================================== */",
      ":root {",
      "  /* Superficie y Tipografía (Modo Claro) */",
      `  --color-body: ${formatHexToken(stLight.body, sys)};`,
      `  --color-surface: ${formatHexToken(stLight.surface, sys)};`,
      `  --color-text-primary: ${formatHexToken(stLight.textPrimary, sys)};`,
      `  --color-text-secondary: ${formatHexToken(stLight.textSecondary, sys)};`,
      "",
      "  /* Colores Semánticos */",
      `  --color-success: ${formatColorValue(semByKey.success, sys)};`,
      `  --color-warning: ${formatColorValue(semByKey.warning, sys)};`,
      `  --color-danger: ${formatColorValue(semByKey.danger, sys)};`,
      `  --color-info: ${formatColorValue(semByKey.info, sys)};`,
      ""
    ];

    if (isMulti) {
      lines.push("  /* Semillas Base por Rol */");
      payload.roles.forEach((r) => {
        lines.push(`  --color-${r.role}: ${formatColorValue(r.colorObj, sys)};`);
      });
      lines.push("");
    } else {
      lines.push(`  --color-base: ${baseFmt};`, "");
    }

    if (payload.isAllHarmonies && payload.allHarmonies) {
      for (const [key, item] of Object.entries(payload.allHarmonies)) {
        lines.push(`  /* ${item.rule.name} (${item.colors.length} variaciones) */`);
        item.colors.forEach((c, i) => {
          lines.push(`  --${key}-${getExportShadeKey(i, item.colors.length)}: ${formatColorValue(c, sys)};`);
        });
        lines.push("");
      }
    } else {
      lines.push(`  /* ${payload.displayName} (${payload.variantColors.length} variaciones) */`);
      payload.variantColors.forEach((c, i) => {
        const prefix = isMulti ? `palette-${payload.scopeKey}` : `color-step`;
        const stepKey = isMulti ? (i + 1) : getExportShadeKey(i, payload.variantColors.length);
        lines.push(`  --${prefix}-${stepKey}: ${formatColorValue(c, sys)};`);
      });
      lines.push("");
    }

    if (payload.includeRoleScales && payload.roleScales.length > 0) {
      payload.roleScales.forEach((rs) => {
        lines.push(`  /* Escala 50–950: ${rs.name} */`);
        rs.steps.forEach((step) => {
          lines.push(`  --color-${rs.role}-${step.token}: ${formatColorValue(step, sys)};`);
        });
        lines.push("");
      });
    }

    if (payload.includeNeutrals) {
      lines.push("  /* Neutrales Tintados (50–950, anclados a Semilla 1) */");
      payload.neutrals.forEach((n) => {
        lines.push(`  --color-neutral-${n.token}: ${formatColorValue(n, sys)};`);
      });
      lines.push("");
    }

    lines.push("}");
    lines.push("");
    lines.push('[data-theme="dark"] {');
    lines.push(`  --color-body: ${formatHexToken(stDark.body, sys)};`);
    lines.push(`  --color-surface: ${formatHexToken(stDark.surface, sys)};`);
    lines.push(`  --color-text-primary: ${formatHexToken(stDark.textPrimary, sys)};`);
    lines.push(`  --color-text-secondary: ${formatHexToken(stDark.textSecondary, sys)};`);
    lines.push("}");
    codeOutput = lines.join("\n");

  // =========================================================================
  // 2. TAILWIND v3 (tailwind.config.js)
  // =========================================================================
  } else if (currentFormat === "tailwind") {
    if (labelEl) {
      labelEl.textContent = `Formato: Tailwind v3 Config | ${payload.displayName} | ${sysUpper}`;
    }

    const colorBlocks = [];
    colorBlocks.push(`        body: '${formatHexToken(stLight.body, sys)}',`);
    colorBlocks.push(`        'body-dark': '${formatHexToken(stDark.body, sys)}',`);
    colorBlocks.push(`        'text-primary': '${formatHexToken(stLight.textPrimary, sys)}',`);
    colorBlocks.push(`        'text-secondary': '${formatHexToken(stLight.textSecondary, sys)}',`);
    colorBlocks.push(`        'text-primary-dark': '${formatHexToken(stDark.textPrimary, sys)}',`);
    colorBlocks.push(`        'text-secondary-dark': '${formatHexToken(stDark.textSecondary, sys)}',`);
    colorBlocks.push(`        success: '${formatColorValue(semByKey.success, sys)}',`);
    colorBlocks.push(`        warning: '${formatColorValue(semByKey.warning, sys)}',`);
    colorBlocks.push(`        danger: '${formatColorValue(semByKey.danger, sys)}',`);
    colorBlocks.push(`        info: '${formatColorValue(semByKey.info, sys)}',`);

    if (isMulti) {
      payload.roles.forEach((r) => {
        colorBlocks.push(`        ${r.role}: '${formatColorValue(r.colorObj, sys)}',`);
      });
    }

    if (payload.isAllHarmonies && payload.allHarmonies) {
      for (const [key, item] of Object.entries(payload.allHarmonies)) {
        const shadeLines = item.colors.map((c, i) => `          ${getExportShadeKey(i, item.colors.length)}: '${formatColorValue(c, sys)}',`);
        colorBlocks.push([`        ${key}: {`, `          DEFAULT: '${baseFmt}',`, ...shadeLines, "        },"].join("\n"));
      }
    } else {
      const shadeLines = payload.variantColors.map((c, i) => `          ${getExportShadeKey(i, payload.variantColors.length)}: '${formatColorValue(c, sys)}',`);
      const keyName = isMulti ? "palette" : "brand";
      colorBlocks.push([`        ${keyName}: {`, `          DEFAULT: '${baseFmt}',`, ...shadeLines, "        },"].join("\n"));
    }

    if (payload.includeRoleScales && payload.roleScales.length > 0) {
      payload.roleScales.forEach((rs) => {
        const scaleLines = rs.steps.map((s) => `          ${s.token}: '${formatColorValue(s, sys)}',`);
        colorBlocks.push([`        '${rs.role}-scale': {`, `          DEFAULT: '${formatHexToken(rs.hex, sys)}',`, ...scaleLines, "        },"].join("\n"));
      });
    }

    if (payload.includeNeutrals) {
      const nLines = payload.neutrals.map((n) => `          ${n.token}: '${formatColorValue(n, sys)}',`);
      colorBlocks.push(["        neutral: {", ...nLines, "        },"].join("\n"));
    }

    codeOutput = [
      "// tailwind.config.js",
      `// Coloristia — ${isMulti ? "Estudio Multi-Semilla" : "Estudio de Paletas"} (${payload.displayName})`,
      "module.exports = {",
      "  theme: {",
      "    extend: {",
      "      colors: {",
      colorBlocks.join("\n"),
      "      },",
      "    },",
      "  },",
      "};"
    ].join("\n");

  // =========================================================================
  // 3. TAILWIND v4 (@theme OKLCH)
  // =========================================================================
  } else if (currentFormat === "tailwind4") {
    if (labelEl) {
      labelEl.textContent = `Formato: Tailwind v4 (@theme OKLCH) | ${payload.displayName}`;
    }

    const lines = [
      `/* app.css — Tailwind CSS v4 @theme (${isMulti ? "Multi-Semilla" : "Paletas"}: ${payload.displayName}) */`,
      '@import "tailwindcss";',
      "",
      "@theme {",
      "  /* Superficie y Tipografía */",
      `  --color-body: ${formatHexToken(stLight.body, "oklch")};`,
      `  --color-body-dark: ${formatHexToken(stDark.body, "oklch")};`,
      `  --color-text-primary: ${formatHexToken(stLight.textPrimary, "oklch")};`,
      `  --color-text-secondary: ${formatHexToken(stLight.textSecondary, "oklch")};`,
      `  --color-text-primary-dark: ${formatHexToken(stDark.textPrimary, "oklch")};`,
      `  --color-text-secondary-dark: ${formatHexToken(stDark.textSecondary, "oklch")};`,
      "",
      "  /* Semánticos */",
      `  --color-success: ${formatColorValue(semByKey.success, "oklch")};`,
      `  --color-warning: ${formatColorValue(semByKey.warning, "oklch")};`,
      `  --color-danger: ${formatColorValue(semByKey.danger, "oklch")};`,
      `  --color-info: ${formatColorValue(semByKey.info, "oklch")};`,
      ""
    ];

    if (isMulti) {
      lines.push("  /* Roles Semilla */");
      payload.roles.forEach((r) => {
        lines.push(`  --color-${r.role}: ${formatColorValue(r.colorObj, "oklch")};`);
      });
      lines.push("");
    }

    lines.push(`  /* Variante Activa (${payload.variantColors.length} tonos) */`);
    payload.variantColors.forEach((c, i) => {
      lines.push(`  --color-brand-${getExportShadeKey(i, payload.variantColors.length)}: ${formatColorValue(c, "oklch")};`);
    });

    if (payload.includeRoleScales && payload.roleScales.length > 0) {
      payload.roleScales.forEach((rs) => {
        lines.push("", `  /* Escala 50–950: ${rs.name} */`);
        rs.steps.forEach((step) => {
          lines.push(`  --color-${rs.role}-${step.token}: ${formatColorValue(step, "oklch")};`);
        });
      });
    }

    if (payload.includeNeutrals || !isMulti) {
      lines.push("", "  /* Neutrales Tintados (50–950) */");
      payload.neutrals.forEach((n) => {
        lines.push(`  --color-neutral-${n.token}: ${formatColorValue(n, "oklch")};`);
      });
    }

    lines.push("}");
    codeOutput = lines.join("\n");

  // =========================================================================
  // 4. SCSS VARIABLES & MAP
  // =========================================================================
  } else if (currentFormat === "scss") {
    if (labelEl) {
      labelEl.textContent = `Formato: SCSS Variables & Map | ${payload.displayName}`;
    }

    const lines = [
      `// _palette.scss — Coloristia (${isMulti ? "Multi-Semilla" : "Paletas"}: ${payload.displayName})`,
      `$color-body: ${formatHexToken(stLight.body, sys)};`,
      `$color-body-dark: ${formatHexToken(stDark.body, sys)};`,
      `$color-text-primary: ${formatHexToken(stLight.textPrimary, sys)};`,
      `$color-text-secondary: ${formatHexToken(stLight.textSecondary, sys)};`,
      `$color-text-primary-dark: ${formatHexToken(stDark.textPrimary, sys)};`,
      `$color-text-secondary-dark: ${formatHexToken(stDark.textSecondary, sys)};`,
      "",
      `$color-success: ${formatColorValue(semByKey.success, sys)};`,
      `$color-warning: ${formatColorValue(semByKey.warning, sys)};`,
      `$color-danger: ${formatColorValue(semByKey.danger, sys)};`,
      `$color-info: ${formatColorValue(semByKey.info, sys)};`,
      ""
    ];

    if (isMulti) {
      payload.roles.forEach((r) => {
        lines.push(`$color-${r.role}: ${formatColorValue(r.colorObj, sys)};`);
      });
      lines.push("");
    }

    payload.variantColors.forEach((c, i) => {
      lines.push(`$color-${payload.scopeKey}-${getExportShadeKey(i, payload.variantColors.length)}: ${formatColorValue(c, sys)};`);
    });

    lines.push("", "$palette-scale: (");
    payload.variantColors.forEach((c, i) => {
      lines.push(`  "${getExportShadeKey(i, payload.variantColors.length)}": ${formatColorValue(c, sys)},`);
    });
    lines.push(");");

    if (payload.includeRoleScales && payload.roleScales.length > 0) {
      payload.roleScales.forEach((rs) => {
        lines.push("", `$scale-${rs.role}: (`);
        rs.steps.forEach((step) => {
          lines.push(`  "${step.token}": ${formatColorValue(step, sys)},`);
        });
        lines.push(");");
      });
    }

    if (payload.includeNeutrals) {
      lines.push("", "$scale-neutral: (");
      payload.neutrals.forEach((n) => {
        lines.push(`  "${n.token}": ${formatColorValue(n, sys)},`);
      });
      lines.push(");");
    }

    codeOutput = lines.join("\n");

  // =========================================================================
  // 5. FIGMA W3C DESIGN TOKENS (DTCG)
  // =========================================================================
  } else if (currentFormat === "figma") {
    if (labelEl) {
      labelEl.textContent = `Formato: Figma W3C Design Tokens (DTCG) | ${payload.displayName}`;
    }

    const tokens = {
      coloristia: {
        $description: `${isMulti ? "Estudio Multi-Semilla" : "Estudio de Paletas"} — ${payload.displayName}`,
        surface: {
          body: { $type: "color", $value: stLight.body, $description: "Fondo base (modo claro)" },
          "body-dark": { $type: "color", $value: stDark.body, $description: "Fondo base (modo oscuro)" }
        },
        text: {
          primary: { $type: "color", $value: stLight.textPrimary, $description: "Texto primario (modo claro)" },
          secondary: { $type: "color", $value: stLight.textSecondary, $description: "Texto secundario (modo claro)" },
          "primary-dark": { $type: "color", $value: stDark.textPrimary, $description: "Texto primario (modo oscuro)" },
          "secondary-dark": { $type: "color", $value: stDark.textSecondary, $description: "Texto secundario (modo oscuro)" }
        },
        semantic: {
          success: { $type: "color", $value: semByKey.success.hex },
          warning: { $type: "color", $value: semByKey.warning.hex },
          danger: { $type: "color", $value: semByKey.danger.hex },
          info: { $type: "color", $value: semByKey.info.hex }
        },
        palette: {}
      }
    };

    if (isMulti) {
      tokens.coloristia.seeds = {};
      payload.roles.forEach((r) => {
        tokens.coloristia.seeds[r.role] = { $type: "color", $value: r.hex, $description: r.name };
      });
    }

    payload.variantColors.forEach((c, i) => {
      const shade = String(getExportShadeKey(i, payload.variantColors.length));
      tokens.coloristia.palette[shade] = {
        $type: "color",
        $value: c.hex,
        $description: c.roleTag || `${payload.displayName} — ${c.name}`
      };
    });

    if (payload.includeRoleScales && payload.roleScales.length > 0) {
      tokens.coloristia.roleScales = {};
      payload.roleScales.forEach((rs) => {
        tokens.coloristia.roleScales[rs.role] = {};
        rs.steps.forEach((step) => {
          tokens.coloristia.roleScales[rs.role][step.token] = { $type: "color", $value: step.hex };
        });
      });
    }

    if (payload.includeNeutrals) {
      tokens.coloristia.neutrals = {};
      payload.neutrals.forEach((n) => {
        tokens.coloristia.neutrals[n.token] = { $type: "color", $value: n.hex };
      });
    }

    codeOutput = JSON.stringify(tokens, null, 2);

  // =========================================================================
  // 6. SVG VECTORIAL COPIABLE
  // =========================================================================
  } else if (currentFormat === "svg") {
    if (labelEl) {
      labelEl.textContent = `Formato: SVG Vectorial Copiable | ${payload.displayName}`;
    }
    codeOutput = generatePaletteSvgString(
      payload.variantColors,
      `Coloristia — ${payload.displayName}`,
      payload
    );

  // =========================================================================
  // 7. JSON TOKENS
  // =========================================================================
  } else if (currentFormat === "json") {
    if (labelEl) {
      labelEl.textContent = `Formato: JSON Tokens | ${payload.displayName} | ${sysUpper}`;
    }

    const baseJson = {
      generator: "Coloristia",
      workspace: payload.workspace,
      scope: payload.scopeKey,
      name: payload.displayName,
      engine: state.colorEngine,
      colorSystem: sys,
      variations: payload.variantColors.length,
      anchorHex: payload.anchorHex,
      surfaceAndText: {
        light: {
          body: { value: formatHexToken(stLight.body, sys), hex: stLight.body },
          textPrimary: { value: formatHexToken(stLight.textPrimary, sys), hex: stLight.textPrimary, wcag: stLight.ratios.primaryOnBody },
          textSecondary: { value: formatHexToken(stLight.textSecondary, sys), hex: stLight.textSecondary, wcag: stLight.ratios.secondaryOnBody }
        },
        dark: {
          body: { value: formatHexToken(stDark.body, sys), hex: stDark.body },
          textPrimary: { value: formatHexToken(stDark.textPrimary, sys), hex: stDark.textPrimary, wcag: stDark.ratios.primaryOnBody },
          textSecondary: { value: formatHexToken(stDark.textSecondary, sys), hex: stDark.textSecondary, wcag: stDark.ratios.secondaryOnBody }
        }
      },
      semantics: {
        success: { value: formatColorValue(semByKey.success, sys), hex: semByKey.success.hex },
        warning: { value: formatColorValue(semByKey.warning, sys), hex: semByKey.warning.hex },
        danger: { value: formatColorValue(semByKey.danger, sys), hex: semByKey.danger.hex },
        info: { value: formatColorValue(semByKey.info, sys), hex: semByKey.info.hex }
      }
    };

    if (isMulti) {
      baseJson.seeds = payload.roles.map((r) => ({
        role: r.role,
        name: r.name,
        hex: r.hex,
        value: formatColorValue(r.colorObj, sys)
      }));
    }

    const mapColorItem = (c, i) => ({
      step: i + 1,
      shade: getExportShadeKey(i, payload.variantColors.length),
      name: c.name,
      role: c.roleTag || null,
      value: formatColorValue(c, sys),
      hex: c.hex,
      oklch: formatColorValue(c, "oklch"),
      rgb: `rgb(${c.r}, ${c.g}, ${c.b})`,
      hsl: `hsl(${Math.round(c.h)}, ${Math.round(c.s)}%, ${Math.round(c.l)}%)`,
      textColor: c.textColor,
      contrast: getWcagContrast(c.r, c.g, c.b, c.textColor)
    });

    if (payload.isAllHarmonies && payload.allHarmonies) {
      baseJson.harmonies = {};
      for (const [key, item] of Object.entries(payload.allHarmonies)) {
        baseJson.harmonies[key] = {
          id: key,
          name: item.rule.name,
          description: item.rule.description,
          colors: item.colors.map(mapColorItem)
        };
      }
    } else {
      baseJson.colors = payload.variantColors.map(mapColorItem);
    }

    if (payload.includeRoleScales && payload.roleScales.length > 0) {
      baseJson.roleScales = {};
      payload.roleScales.forEach((rs) => {
        baseJson.roleScales[rs.role] = Object.fromEntries(
          rs.steps.map((step) => [step.token, { value: formatColorValue(step, sys), hex: step.hex }])
        );
      });
    }

    if (payload.includeNeutrals) {
      baseJson.neutrals = Object.fromEntries(
        payload.neutrals.map((n) => [n.token, { value: formatColorValue(n, sys), hex: n.hex }])
      );
    }

    codeOutput = JSON.stringify(baseJson, null, 2);
  }

  previewEl.textContent = codeOutput;
}

/**
 * Inicializa los controles del modal de exportación (alcance, pestañas de formato,
 * opciones avanzadas y descarga PNG) de forma idempotente.
 */
export function initExportersControls() {
  if (typeof window !== "undefined") {
    if (window.__colorExportersInitialized) return;
    window.__colorExportersInitialized = true;
  }

  const openExportBtn = document.getElementById("openExportModalBtn");
  if (openExportBtn) openExportBtn.addEventListener("click", () => openExportModalForHarmony(null));

  const exportScopeSelect = document.getElementById("exportScopeSelect");
  if (exportScopeSelect) exportScopeSelect.addEventListener("change", (e) => renderExportCode(null, e.target.value));

  const exportIncludeRoleScales = document.getElementById("exportIncludeRoleScales");
  if (exportIncludeRoleScales) {
    exportIncludeRoleScales.addEventListener("change", (e) => {
      state.multi.includeRoleScalesInExport = Boolean(e.target.checked);
      saveWorkspaceToStorage();
      renderExportCode();
    });
  }

  const exportIncludeNeutrals = document.getElementById("exportIncludeNeutrals");
  if (exportIncludeNeutrals) {
    exportIncludeNeutrals.addEventListener("change", (e) => {
      state.multi.includeNeutralsInExport = Boolean(e.target.checked);
      saveWorkspaceToStorage();
      renderExportCode();
    });
  }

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
      const payload = buildExportPayload(state.exportTarget);
      downloadPalettePngCard(
        payload.variantColors,
        `Coloristia — ${payload.displayName}`,
        payload.anchorHex,
        payload
      );
    });
  }
}

/**
 * Punto de entrada del módulo `colorExporters` para el cargador JS del framework.
 *
 * @function colorExporters
 * @description Inicializa de forma idempotente el exportador contextual de paletas.
 * @returns {void}
 */
export function colorExporters() {
  initExportersControls();
}
