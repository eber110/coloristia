/**
 * @file colorExporters.js
 * @module colorExporters
 * @description Generadores de exportación para Coloristia: CSS Variables, Tailwind v3,
 * Tailwind v4 (@theme OKLCH), SCSS, JSON Tokens, Figma W3C Design Tokens, SVG copiable y Tarjeta PNG.
 */

/**
 * Abre el modal de exportación preseleccionando el alcance de armonía.
 *
 * @param {string} [harmonyKey='all'] 'all' o ID de armonía.
 */
export function openExportModalForHarmony(harmonyKey = "all") {
  state.exportTarget = harmonyKey;
  const scopeSelect = document.getElementById("exportScopeSelect");
  if (scopeSelect) {
    scopeSelect.value = harmonyKey;
  }
  openModal("exportModal");
  renderExportCode();
}

/**
 * Genera el código SVG descargable/copiable para una lista de colores.
 *
 * @param {Array<Object>} colors Lista de colores.
 * @param {string} title Título de la paleta.
 * @returns {string}
 */
export function generatePaletteSvgString(colors, title = "Coloristia Palette") {
  const width = Math.max(600, colors.length * 90);
  const height = 220;
  const colW = width / Math.max(1, colors.length);
  const rects = colors.map((c, idx) => {
    const x = (idx * colW).toFixed(2);
    const w = (colW + 0.5).toFixed(2);
    return `  <g>
    <rect x="${x}" y="44" width="${w}" height="136" fill="${c.hex}" />
    <text x="${(idx * colW + colW / 2).toFixed(2)}" y="202" font-family="monospace" font-size="11" fill="#e2e8f0" text-anchor="middle">${c.hex}</text>
  </g>`;
  }).join("\n");

  return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${width} ${height}" width="${width}" height="${height}">
  <rect width="${width}" height="${height}" rx="16" fill="#0f1117" />
  <text x="20" y="28" font-family="system-ui, sans-serif" font-size="14" font-weight="600" fill="#ffffff">${escapeHtml(title)}</text>
${rects}
</svg>`;
}

/**
 * Descarga una tarjeta PNG profesional generada 100% en cliente usando HTML5 Canvas.
 *
 * @param {Array<Object>} colors Colores a dibujar.
 * @param {string} title Título de la tarjeta.
 * @param {string} baseHex Color semilla.
 */
export function downloadPalettePngCard(colors, title, baseHex) {
  if (typeof document === "undefined") return;
  const list = colors && colors.length ? colors : [buildColorObject(196, 33, 39)];
  const width = Math.max(960, list.length * 100 + 80);
  const height = 520;
  const canvas = document.createElement("canvas");
  canvas.width = width;
  canvas.height = height;
  const ctx = canvas.getContext("2d");
  if (!ctx) return;

  // Fondo estudio oscuro
  ctx.fillStyle = "#0b0d13";
  ctx.fillRect(0, 0, width, height);

  // Encabezado
  ctx.fillStyle = "#ffffff";
  ctx.font = "bold 26px system-ui, -apple-system, sans-serif";
  ctx.fillText(title || "Coloristia Studio Palette", 40, 56);

  ctx.fillStyle = "#94a3b8";
  ctx.font = "15px monospace";
  ctx.fillText(`Base: ${baseHex}  |  Motor: ${state.colorEngine.toUpperCase()}  |  ${list.length} tonos`, 40, 86);

  // Franja de colores
  const padX = 40;
  const gap = 8;
  const availW = width - padX * 2 - gap * (list.length - 1);
  const cardW = availW / list.length;
  const cardY = 120;
  const cardH = 310;

  list.forEach((c, idx) => {
    const x = padX + idx * (cardW + gap);
    ctx.fillStyle = c.hex;
    ctx.beginPath();
    if (ctx.roundRect) {
      ctx.roundRect(x, cardY, cardW, cardH, 12);
    } else {
      ctx.rect(x, cardY, cardW, cardH);
    }
    ctx.fill();

    // Etiqueta HEX debajo
    ctx.fillStyle = "#e2e8f0";
    ctx.font = "bold 12px monospace";
    ctx.textAlign = "center";
    ctx.fillText(c.hex, x + cardW / 2, cardY + cardH + 26);

    ctx.fillStyle = "#64748b";
    ctx.font = "11px system-ui, sans-serif";
    ctx.fillText(c.name || "", x + cardW / 2, cardY + cardH + 45, cardW);
  });

  ctx.textAlign = "left";
  ctx.fillStyle = "#64748b";
  ctx.font = "13px system-ui, sans-serif";
  ctx.fillText("Generado con Coloristia", 40, height - 24);

  const link = document.createElement("a");
  link.download = `coloristia-${baseHex.replace("#", "").toLowerCase()}.png`;
  link.href = canvas.toDataURL("image/png");
  link.click();
}

/**
 * Renderiza el código de exportación en el modal según formato y alcance.
 *
 * @param {string|null} [format] 'css' | 'tailwind' | 'tailwind4' | 'scss' | 'json' | 'figma' | 'svg'
 * @param {string|null} [target] 'all' | '<harmonyKey>'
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
  if (target !== null && target !== undefined) {
    state.exportTarget = target;
  }

  const currentFormat = state.exportFormat || "css";
  const currentTarget = state.exportTarget || "all";

  document.querySelectorAll(".export-tab-btn").forEach((btn) => {
    const isActive = btn.dataset.exportFormat === currentFormat;
    btn.classList.toggle("is-active", isActive);
    btn.classList.toggle("back6", isActive);
    btn.classList.toggle("textw", isActive);
    btn.classList.toggle("bold600", isActive);
    btn.classList.toggle("textc", !isActive);
  });

  const scopeSelect = document.getElementById("exportScopeSelect");
  if (scopeSelect && scopeSelect.value !== currentTarget) {
    scopeSelect.value = currentTarget;
  }

  const labelEl = document.getElementById("exportFormatLabel");
  const previewEl = document.getElementById("exportCodePreview");
  const modalTitleEl = document.getElementById("exportModalTitle");
  const downloadPngBtn = document.getElementById("downloadExportPngBtn");
  if (!previewEl) return;

  if (downloadPngBtn) {
    downloadPngBtn.style.display = can("palette.export.pro") ? "inline-flex" : "none";
  }

  const data = generateAllHarmonies(state.currentColor, state.variations, "family", state.colorEngine);
  const seedColorObj = {
    r: data.seed.rgb.r,
    g: data.seed.rgb.g,
    b: data.seed.rgb.b,
    h: data.seed.hsl.h,
    s: data.seed.hsl.s,
    l: data.seed.hsl.l,
    oklch: data.seed.oklch,
    hex: data.seed.hex
  };
  const baseFormatted = formatColorValue(seedColorObj, state.colorSystem);
  const isAll = currentTarget === "all";

  const singleHarmony = !isAll ? (data.harmonies[currentTarget] || data.harmonies.monochromatic) : null;
  const harmonyDisplayName = isAll ? "Todas las Armonías (12)" : (singleHarmony?.rule?.name || "Armonía");

  if (modalTitleEl) {
    modalTitleEl.textContent = isAll
      ? "Exportar Todas las Armonías"
      : `Exportar Armonía: ${harmonyDisplayName}`;
  }

  const sysUpper = state.colorSystem.toUpperCase();
  const standardShades = [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950];
  const getShade = (i, total) => (total <= standardShades.length ? standardShades[i] : (i + 1) * 50);
  let codeOutput = "";

  if (currentFormat === "css") {
    if (labelEl) {
      labelEl.textContent = `Formato: CSS (:root) | ${harmonyDisplayName} | Sistema: ${sysUpper} | Variaciones: ${state.variations}`;
    }

    if (isAll) {
      const lines = [
        "/* ==================================================",
        " * Paletas generadas en Coloristia (Todas las armonías)",
        ` * Color Base: ${baseFormatted} (${data.seed.hex})`,
        ` * Variaciones: ${state.variations} | Sistema: ${sysUpper}`,
        " * ================================================== */",
        ":root {",
        `  --color-base: ${baseFormatted};`,
        ""
      ];
      for (const [key, item] of Object.entries(data.harmonies)) {
        lines.push(`  /* ${item.rule.name} */`);
        item.colors.forEach((c, i) => {
          lines.push(`  --${key}-${i + 1}: ${formatColorValue(c, state.colorSystem)};`);
        });
        lines.push("");
      }
      lines.push("}");
      codeOutput = lines.join("\n");
    } else {
      const lines = [
        "/* ==================================================",
        " * Paleta generada en Coloristia",
        ` * Armonía: ${singleHarmony.rule.name}`,
        ` * Color Base: ${baseFormatted} (${data.seed.hex})`,
        ` * Variaciones: ${state.variations} | Sistema: ${sysUpper}`,
        " * ================================================== */",
        ":root {",
        `  --color-base: ${baseFormatted};`,
        "",
        `  /* ${singleHarmony.rule.name} (${singleHarmony.colors.length} variaciones) */`
      ];
      singleHarmony.colors.forEach((c, i) => {
        lines.push(`  --color-step-${i + 1}: ${formatColorValue(c, state.colorSystem)};`);
      });
      lines.push("}");
      codeOutput = lines.join("\n");
    }
  } else if (currentFormat === "tailwind") {
    if (labelEl) {
      labelEl.textContent = `Formato: Tailwind v3 Config | ${harmonyDisplayName} | Sistema: ${sysUpper}`;
    }
    if (isAll) {
      const harmonyBlocks = [];
      for (const [key, item] of Object.entries(data.harmonies)) {
        const shadeLines = item.colors.map((c, i) => `          ${getShade(i, item.colors.length)}: '${formatColorValue(c, state.colorSystem)}',`);
        harmonyBlocks.push([`        ${key}: {`, `          DEFAULT: '${baseFormatted}',`, ...shadeLines, "        },"].join("\n"));
      }
      codeOutput = [
        "// tailwind.config.js",
        `// Generado en Coloristia (Base: ${baseFormatted})`,
        "module.exports = {",
        "  theme: {",
        "    extend: {",
        "      colors: {",
        `        base: '${baseFormatted}',`,
        harmonyBlocks.join("\n"),
        "      },",
        "    },",
        "  },",
        "};"
      ].join("\n");
    } else {
      const shadeLines = singleHarmony.colors.map((c, i) => `          ${getShade(i, singleHarmony.colors.length)}: '${formatColorValue(c, state.colorSystem)}',`);
      codeOutput = [
        "// tailwind.config.js",
        `// Generado en Coloristia (Armonía: ${singleHarmony.rule.name})`,
        "module.exports = {",
        "  theme: {",
        "    extend: {",
        "      colors: {",
        "        brand: {",
        `          DEFAULT: '${baseFormatted}',`,
        ...shadeLines,
        "        },",
        "      },",
        "    },",
        "  },",
        "};"
      ].join("\n");
    }
  } else if (currentFormat === "tailwind4") {
    if (labelEl) {
      labelEl.textContent = `Formato: Tailwind v4 (@theme OKLCH) | ${harmonyDisplayName}`;
    }
    const targetHarmony = singleHarmony || data.harmonies[state.activeHarmony] || data.harmonies.monochromatic;
    const neutrals = generateTintedNeutrals(data.seed.hex);
    const semantics = generateSemanticColors(data.seed.hex);
    const lines = [
      "/* app.css — Tailwind CSS v4 @theme (Perceptual OKLCH) */",
      "@import \"tailwindcss\";",
      "",
      "@theme {",
      `  --color-brand-base: ${formatColorValue(seedColorObj, "oklch")};`,
      ""
    ];
    targetHarmony.colors.forEach((c, i) => {
      lines.push(`  --color-brand-${getShade(i, targetHarmony.colors.length)}: ${formatColorValue(c, "oklch")};`);
    });
    lines.push("");
    neutrals.forEach((n) => {
      lines.push(`  --color-neutral-${n.token}: ${formatColorValue(n, "oklch")};`);
    });
    lines.push("");
    semantics.forEach((s) => {
      lines.push(`  --color-${s.semanticKey}: ${formatColorValue(s, "oklch")};`);
    });
    lines.push("}");
    codeOutput = lines.join("\n");
  } else if (currentFormat === "scss") {
    if (labelEl) {
      labelEl.textContent = `Formato: SCSS Variables & Map | ${harmonyDisplayName}`;
    }
    const targetHarmony = singleHarmony || data.harmonies[state.activeHarmony] || data.harmonies.monochromatic;
    const lines = [
      `// _palette.scss — Coloristia (${targetHarmony.rule.name})`,
      `$color-base: ${baseFormatted};`,
      ""
    ];
    targetHarmony.colors.forEach((c, i) => {
      lines.push(`$color-${targetHarmony.rule.id}-${getShade(i, targetHarmony.colors.length)}: ${formatColorValue(c, state.colorSystem)};`);
    });
    lines.push("", "$palette-scale: (");
    targetHarmony.colors.forEach((c, i) => {
      lines.push(`  "${getShade(i, targetHarmony.colors.length)}": ${formatColorValue(c, state.colorSystem)},`);
    });
    lines.push(");");
    codeOutput = lines.join("\n");
  } else if (currentFormat === "figma") {
    if (labelEl) {
      labelEl.textContent = `Formato: Figma W3C Design Tokens (DTCG) | ${harmonyDisplayName}`;
    }
    const targetHarmony = singleHarmony || data.harmonies[state.activeHarmony] || data.harmonies.monochromatic;
    const tokens = {
      coloristia: {
        brand: {
          base: { $type: "color", $value: data.seed.hex, $description: "Color semilla principal" }
        },
        palette: {}
      }
    };
    targetHarmony.colors.forEach((c, i) => {
      const shade = String(getShade(i, targetHarmony.colors.length));
      tokens.coloristia.palette[shade] = {
        $type: "color",
        $value: c.hex,
        $description: `${targetHarmony.rule.name} — ${c.name}`
      };
    });
    codeOutput = JSON.stringify(tokens, null, 2);
  } else if (currentFormat === "svg") {
    if (labelEl) {
      labelEl.textContent = `Formato: SVG Vectorial Copiable | ${harmonyDisplayName}`;
    }
    const targetHarmony = singleHarmony || data.harmonies[state.activeHarmony] || data.harmonies.monochromatic;
    codeOutput = generatePaletteSvgString(targetHarmony.colors, `Coloristia — ${targetHarmony.rule.name}`);
  } else if (currentFormat === "json") {
    if (labelEl) {
      labelEl.textContent = `Formato: JSON Tokens | ${harmonyDisplayName} | Sistema: ${sysUpper}`;
    }
    if (isAll) {
      const jsonAll = {
        generator: "Coloristia",
        engine: state.colorEngine,
        paletteName: `Coloristia - Todas las Armonías (${baseFormatted})`,
        baseColor: baseFormatted,
        baseHex: data.seed.hex,
        colorSystem: state.colorSystem,
        variations: state.variations,
        totalHarmonies: Object.keys(data.harmonies).length,
        harmonies: {}
      };
      for (const [key, item] of Object.entries(data.harmonies)) {
        let darkest = item.colors[0];
        let lightest = item.colors[0];
        item.colors.forEach((c) => {
          if (c.luminance < darkest.luminance) darkest = c;
          if (c.luminance > lightest.luminance) lightest = c;
        });
        const ratio = (lightest.luminance + 0.05) / (darkest.luminance + 0.05);
        const level = ratio >= 7 ? "AAA" : (ratio >= 4.5 ? "AA" : "AA+");
        jsonAll.harmonies[key] = {
          id: key,
          name: item.rule.name,
          description: item.rule.description,
          textColors: {
            darkText: { value: formatColorValue(darkest, state.colorSystem), hex: darkest.hex, wcagRatio: Number(ratio.toFixed(1)), wcagLevel: level },
            lightText: { value: formatColorValue(lightest, state.colorSystem), hex: lightest.hex, wcagRatio: Number(ratio.toFixed(1)), wcagLevel: level }
          },
          colors: item.colors.map((c, i) => ({
            step: i + 1,
            name: c.name,
            value: formatColorValue(c, state.colorSystem),
            hex: c.hex,
            oklch: formatColorValue(c, "oklch"),
            rgb: `rgb(${c.r}, ${c.g}, ${c.b})`,
            hsl: `hsl(${Math.round(c.h)}, ${Math.round(c.s)}%, ${Math.round(c.l)}%)`,
            textColor: c.textColor,
            contrast: getWcagContrast(c.r, c.g, c.b, c.textColor)
          }))
        };
      }
      codeOutput = JSON.stringify(jsonAll, null, 2);
    } else {
      let darkest = singleHarmony.colors[0];
      let lightest = singleHarmony.colors[0];
      singleHarmony.colors.forEach((c) => {
        if (c.luminance < darkest.luminance) darkest = c;
        if (c.luminance > lightest.luminance) lightest = c;
      });
      const ratio = (lightest.luminance + 0.05) / (darkest.luminance + 0.05);
      const level = ratio >= 7 ? "AAA" : (ratio >= 4.5 ? "AA" : "AA+");
      codeOutput = JSON.stringify({
        generator: "Coloristia",
        engine: state.colorEngine,
        paletteName: `Coloristia - ${singleHarmony.rule.name} (${baseFormatted})`,
        baseColor: baseFormatted,
        baseHex: data.seed.hex,
        colorSystem: state.colorSystem,
        variations: state.variations,
        harmony: { id: currentTarget, name: singleHarmony.rule.name, description: singleHarmony.rule.description },
        textColors: {
          darkText: { value: formatColorValue(darkest, state.colorSystem), hex: darkest.hex, wcagRatio: Number(ratio.toFixed(1)), wcagLevel: level },
          lightText: { value: formatColorValue(lightest, state.colorSystem), hex: lightest.hex, wcagRatio: Number(ratio.toFixed(1)), wcagLevel: level }
        },
        colors: singleHarmony.colors.map((c, i) => ({
          step: i + 1,
          name: c.name,
          value: formatColorValue(c, state.colorSystem),
          hex: c.hex,
          oklch: formatColorValue(c, "oklch"),
          rgb: `rgb(${c.r}, ${c.g}, ${c.b})`,
          hsl: `hsl(${Math.round(c.h)}, ${Math.round(c.s)}%, ${Math.round(c.l)}%)`,
          textColor: c.textColor,
          contrast: getWcagContrast(c.r, c.g, c.b, c.textColor)
        }))
      }, null, 2);
    }
  }

  previewEl.textContent = codeOutput;
}
