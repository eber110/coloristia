/**
 * @file colorMath.js
 * @module colorMath
 * @description Motor cromático de Coloristia: conversiones HSV/HSL/RGB/CMYK/OKLCH,
 * 12 armonías geométricas, escalado perceptual, WCAG 2.1, simulación de daltonismo,
 * nombres aproximados, neutrales tintados, colores semánticos y gradientes armónicos.
 */

/**
 * Normaliza un ángulo al intervalo circular [0, 360).
 *
 * @param {number} theta Ángulo en grados.
 * @returns {number} Ángulo normalizado en [0, 360).
 */
export function normHue(theta) {
  return ((theta % 360) + 360) % 360;
}

/**
 * Reglas geométricas de las 12 armonías cromáticas soportadas.
 */
export const HARMONY_RULES = {
  monochromatic: {
    id: "monochromatic",
    name: "Monocromática",
    k: 1,
    shifts: [0],
    description: "Un solo radio del círculo; varía en luz y saturación."
  },
  complementary: {
    id: "complementary",
    name: "Complementaria",
    k: 2,
    shifts: [0, 180],
    description: "Diámetro opuesto exacto (máximo contraste)."
  },
  analogousStandard: {
    id: "analogousStandard",
    name: "Análoga",
    k: 3,
    shifts: [0, 30, -30],
    description: "Abanico de 60° alrededor del matiz semilla."
  },
  triad: {
    id: "triad",
    name: "Tríada",
    k: 3,
    shifts: [0, 120, 240],
    description: "Triángulo equilátero perfecto (360° / 3)."
  },
  splitComplementary: {
    id: "splitComplementary",
    name: "Complementaria Dividida",
    k: 3,
    shifts: [0, 150, 210],
    description: "Triángulo isósceles; contraste suave."
  },
  analogousExtended: {
    id: "analogousExtended",
    name: "Análoga Extendida",
    k: 5,
    shifts: [0, 25, -25, 50, -50],
    description: "Abanico amplio de 100° totales."
  },
  analogousAccented: {
    id: "analogousAccented",
    name: "Análoga Acentuada",
    k: 4,
    shifts: [0, 30, -30, 180],
    description: "Abanico análogo con acento complementario opuesto."
  },
  tetradRectangular: {
    id: "tetradRectangular",
    name: "Tétrada Rectangular",
    k: 4,
    shifts: [0, 60, 180, 240],
    description: "Dos pares de complementarios separados por 60°."
  },
  tetradSquare: {
    id: "tetradSquare",
    name: "Tétrada Cuadrada",
    k: 4,
    shifts: [0, 90, 180, 270],
    description: "Cuadrado perfecto (360° / 4)."
  },
  pentagon: {
    id: "pentagon",
    name: "Pentágono",
    k: 5,
    shifts: [0, 72, 144, 216, 288],
    description: "Polígono regular de 5 anclas (360° / 5)."
  },
  hexagon: {
    id: "hexagon",
    name: "Hexágono",
    k: 6,
    shifts: [0, 60, 120, 180, 240, 300],
    description: "Polígono regular de 6 anclas (360° / 6)."
  },
  goldenRatio: {
    id: "goldenRatio",
    name: "Proporción Áurea",
    k: null,
    shifts: [],
    dynamic: true,
    description: "Secuencia áurea no repetitiva (ΔH = i × 137.508°)."
  }
};

/**
 * Convierte HSL a RGB [0, 255].
 *
 * @param {number} H Matiz [0, 360).
 * @param {number} S Saturación [0, 100].
 * @param {number} L Luminosidad [0, 100].
 * @returns {{r: number, g: number, b: number}}
 */
export function hslToRgb(H, S, L) {
  const h = normHue(H);
  const s = Math.max(0, Math.min(100, S)) / 100;
  const l = Math.max(0, Math.min(100, L)) / 100;

  const C = (1 - Math.abs(2 * l - 1)) * s;
  const X = C * (1 - Math.abs(((h / 60) % 2) - 1));
  const m = l - C / 2;

  let rPrime = 0;
  let gPrime = 0;
  let bPrime = 0;

  if (h >= 0 && h < 60) {
    rPrime = C; gPrime = X; bPrime = 0;
  } else if (h >= 60 && h < 120) {
    rPrime = X; gPrime = C; bPrime = 0;
  } else if (h >= 120 && h < 180) {
    rPrime = 0; gPrime = C; bPrime = X;
  } else if (h >= 180 && h < 240) {
    rPrime = 0; gPrime = X; bPrime = C;
  } else if (h >= 240 && h < 300) {
    rPrime = X; gPrime = 0; bPrime = C;
  } else {
    rPrime = C; gPrime = 0; bPrime = X;
  }

  return {
    r: Math.round(Math.max(0, Math.min(255, (rPrime + m) * 255))),
    g: Math.round(Math.max(0, Math.min(255, (gPrime + m) * 255))),
    b: Math.round(Math.max(0, Math.min(255, (bPrime + m) * 255)))
  };
}

/**
 * Convierte RGB [0, 255] a HSL.
 *
 * @param {number} r Rojo.
 * @param {number} g Verde.
 * @param {number} b Azul.
 * @returns {{h: number, s: number, l: number}}
 */
export function rgbToHsl(r, g, b) {
  const normR = Math.max(0, Math.min(255, r)) / 255;
  const normG = Math.max(0, Math.min(255, g)) / 255;
  const normB = Math.max(0, Math.min(255, b)) / 255;

  const cMax = Math.max(normR, normG, normB);
  const cMin = Math.min(normR, normG, normB);
  const delta = cMax - cMin;

  let h = 0;
  if (delta !== 0) {
    if (cMax === normR) {
      h = 60 * (((normG - normB) / delta) % 6);
    } else if (cMax === normG) {
      h = 60 * ((normB - normR) / delta + 2);
    } else {
      h = 60 * ((normR - normG) / delta + 4);
    }
  }
  h = normHue(h);

  const l = (cMax + cMin) / 2;
  const s = delta === 0 ? 0 : delta / (1 - Math.abs(2 * l - 1));

  return {
    h: Math.round(h),
    s: Math.round(s * 100),
    l: Math.round(l * 100)
  };
}

/**
 * Convierte RGB a cadena HEX #RRGGBB en mayúsculas.
 *
 * @param {number} r Rojo.
 * @param {number} g Verde.
 * @param {number} b Azul.
 * @returns {string}
 */
export function rgbToHex(r, g, b) {
  const toHex = (c) => {
    const hex = Math.max(0, Math.min(255, Math.round(c))).toString(16).toUpperCase();
    return hex.length === 1 ? "0" + hex : hex;
  };
  return `#${toHex(r)}${toHex(g)}${toHex(b)}`;
}

/**
 * Convierte cadena HEX (#RGB o #RRGGBB) a RGB.
 *
 * @param {string} hex Código HEX.
 * @returns {{r: number, g: number, b: number}|null}
 */
export function hexToRgb(hex) {
  if (!hex || typeof hex !== "string") return null;
  let clean = hex.trim().replace(/^#/, "");
  if (clean.length === 3) {
    clean = clean.split("").map((char) => char + char).join("");
  }
  if (!/^[0-9A-Fa-f]{6}$/.test(clean)) return null;
  const num = parseInt(clean, 16);
  return {
    r: (num >> 16) & 255,
    g: (num >> 8) & 255,
    b: num & 255
  };
}

/**
 * Normaliza un código HEX de 3 o 6 dígitos a #RRGGBB en mayúsculas.
 *
 * @param {string} hex Cadena HEX.
 * @returns {string|null}
 */
export function normalizeHex6(hex) {
  let clean = String(hex || "").trim().replace(/^#/, "");
  if (clean.length === 3) {
    clean = clean.split("").map((c) => c + c).join("");
  }
  if (/^[0-9a-fA-F]{6}$/.test(clean)) {
    return "#" + clean.toUpperCase();
  }
  return null;
}

/**
 * Convierte HSL a HSV [0..360, 0..100, 0..100].
 *
 * @param {number} H Matiz.
 * @param {number} S Saturación HSL.
 * @param {number} L Luminosidad HSL.
 * @returns {{h: number, s: number, v: number}}
 */
export function hslToHsv(H, S, L) {
  const l = L / 100;
  const s = S / 100;
  const v = l + s * Math.min(l, 1 - l);
  const sHsv = v === 0 ? 0 : 2 * (1 - l / v) * 100;
  return {
    h: Math.round(normHue(H)),
    s: Math.round(sHsv),
    v: Math.round(v * 100)
  };
}

/**
 * Convierte HSV normalizado (s y v en [0, 1]) a RGB [0, 255].
 *
 * @param {number} h Matiz [0, 360).
 * @param {number} s Saturación [0, 1].
 * @param {number} v Brillo [0, 1].
 * @returns {{r: number, g: number, b: number}}
 */
export function hsvNormToRgb(h, s, v) {
  const normH = normHue(h);
  const normS = Math.max(0, Math.min(1, s));
  const normV = Math.max(0, Math.min(1, v));

  const C = normV * normS;
  const X = C * (1 - Math.abs(((normH / 60) % 2) - 1));
  const m = normV - C;

  let rPrime = 0;
  let gPrime = 0;
  let bPrime = 0;

  if (normH >= 0 && normH < 60) {
    rPrime = C; gPrime = X; bPrime = 0;
  } else if (normH >= 60 && normH < 120) {
    rPrime = X; gPrime = C; bPrime = 0;
  } else if (normH >= 120 && normH < 180) {
    rPrime = 0; gPrime = C; bPrime = X;
  } else if (normH >= 180 && normH < 240) {
    rPrime = 0; gPrime = X; bPrime = C;
  } else if (normH >= 240 && normH < 300) {
    rPrime = X; gPrime = 0; bPrime = C;
  } else {
    rPrime = C; gPrime = 0; bPrime = X;
  }

  return {
    r: Math.round(Math.max(0, Math.min(255, (rPrime + m) * 255))),
    g: Math.round(Math.max(0, Math.min(255, (gPrime + m) * 255))),
    b: Math.round(Math.max(0, Math.min(255, (bPrime + m) * 255)))
  };
}

/**
 * Convierte RGB [0, 255] a HSV normalizado (s y v en [0, 1]).
 *
 * @param {number} r Rojo.
 * @param {number} g Verde.
 * @param {number} b Azul.
 * @returns {{h: number, s: number, v: number}}
 */
export function rgbToHsvNorm(r, g, b) {
  const normR = Math.max(0, Math.min(255, r)) / 255;
  const normG = Math.max(0, Math.min(255, g)) / 255;
  const normB = Math.max(0, Math.min(255, b)) / 255;

  const cMax = Math.max(normR, normG, normB);
  const cMin = Math.min(normR, normG, normB);
  const delta = cMax - cMin;

  let h = 0;
  if (delta !== 0) {
    if (cMax === normR) {
      h = 60 * (((normG - normB) / delta) % 6);
    } else if (cMax === normG) {
      h = 60 * ((normB - normR) / delta + 2);
    } else {
      h = 60 * ((normR - normG) / delta + 4);
    }
  }

  return {
    h: normHue(h),
    s: cMax === 0 ? 0 : delta / cMax,
    v: cMax
  };
}

/**
 * Convierte RGB [0, 255] a CMYK (%).
 *
 * @param {number} r Rojo.
 * @param {number} g Verde.
 * @param {number} b Azul.
 * @returns {{c: number, m: number, y: number, k: number}}
 */
export function rgbToCmyk(r, g, b) {
  const normR = r / 255;
  const normG = g / 255;
  const normB = b / 255;

  const k = 1 - Math.max(normR, normG, normB);
  if (k === 1) {
    return { c: 0, m: 0, y: 0, k: 100 };
  }

  return {
    c: Math.round(((1 - normR - k) / (1 - k)) * 100),
    m: Math.round(((1 - normG - k) / (1 - k)) * 100),
    y: Math.round(((1 - normB - k) / (1 - k)) * 100),
    k: Math.round(k * 100)
  };
}

// =========================================================================
// MOTOR PERCEPTUAL OKLCH (Björn Ottosson OKLab / OKLCH)
// =========================================================================

function srgbChannelToLinear(c255) {
  const v = Math.max(0, Math.min(255, c255)) / 255;
  return v <= 0.04045 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
}

function linearChannelToSrgb(lin) {
  const clamped = Math.max(0, Math.min(1, lin));
  const v = clamped <= 0.0031308
    ? 12.92 * clamped
    : 1.055 * Math.pow(clamped, 1 / 2.4) - 0.055;
  return Math.round(Math.max(0, Math.min(255, v * 255)));
}

function oklchToLinearRgbRaw(L, C, hDeg) {
  const hRad = (normHue(hDeg) * Math.PI) / 180;
  const a = C * Math.cos(hRad);
  const b = C * Math.sin(hRad);

  const l_ = L + 0.3963377774 * a + 0.2158037573 * b;
  const m_ = L - 0.1055613458 * a - 0.0638541728 * b;
  const s_ = L - 0.0894841775 * a - 1.2914855480 * b;

  const l = l_ * l_ * l_;
  const m = m_ * m_ * m_;
  const s = s_ * s_ * s_;

  return {
    r: +4.0767416621 * l - 3.3077115913 * m + 0.2309699292 * s,
    g: -1.2684380046 * l + 2.6097574011 * m - 0.3413193965 * s,
    b: -0.0041960863 * l - 0.7034186147 * m + 1.7076147010 * s
  };
}

function isLinearRgbInGamut(rgb) {
  const eps = 0.0005;
  return rgb.r >= -eps && rgb.r <= 1 + eps
    && rgb.g >= -eps && rgb.g <= 1 + eps
    && rgb.b >= -eps && rgb.b <= 1 + eps;
}

/**
 * Convierte sRGB [0, 255] a coordenadas perceptuales OKLCH.
 *
 * @param {number} r Rojo [0, 255].
 * @param {number} g Verde [0, 255].
 * @param {number} b Azul [0, 255].
 * @returns {{L: number, C: number, h: number}} L en [0, 1], C en [0, ~0.4], h en [0, 360).
 */
export function rgbToOklch(r, g, b) {
  const lr = srgbChannelToLinear(r);
  const lg = srgbChannelToLinear(g);
  const lb = srgbChannelToLinear(b);

  const l = Math.cbrt(0.4122214708 * lr + 0.5363325363 * lg + 0.0514459929 * lb);
  const m = Math.cbrt(0.2119034982 * lr + 0.6806995451 * lg + 0.1073969566 * lb);
  const s = Math.cbrt(0.0883024619 * lr + 0.2817188376 * lg + 0.6299787005 * lb);

  const L = 0.2104542553 * l + 0.7936177850 * m - 0.0040720468 * s;
  const a = 1.9779984951 * l - 2.4285922050 * m + 0.4505937099 * s;
  const okB = 0.0259040371 * l + 0.7827717662 * m - 0.8086757660 * s;

  const C = Math.sqrt(a * a + okB * okB);
  const h = C < 0.0001 ? 0 : normHue((Math.atan2(okB, a) * 180) / Math.PI);

  return {
    L: Math.max(0, Math.min(1, L)),
    C: Math.max(0, C),
    h
  };
}

/**
 * Convierte OKLCH a sRGB [0, 255] aplicando recorte suave de croma (gamut mapping) por bisección.
 *
 * @param {number} L Luminosidad perceptual [0, 1].
 * @param {number} C Croma [0, 0.4].
 * @param {number} hDeg Matiz en grados [0, 360).
 * @returns {{r: number, g: number, b: number, inGamut: boolean}}
 */
export function oklchToRgb(L, C, hDeg) {
  const clampedL = Math.max(0, Math.min(1, L));
  const clampedC = Math.max(0, C);

  if (clampedL <= 0.0001) return { r: 0, g: 0, b: 0, inGamut: true };
  if (clampedL >= 0.9999) return { r: 255, g: 255, b: 255, inGamut: true };

  let raw = oklchToLinearRgbRaw(clampedL, clampedC, hDeg);
  let inGamut = isLinearRgbInGamut(raw);

  if (!inGamut) {
    let low = 0;
    let high = clampedC;
    for (let i = 0; i < 14; i++) {
      const mid = (low + high) / 2;
      const test = oklchToLinearRgbRaw(clampedL, mid, hDeg);
      if (isLinearRgbInGamut(test)) {
        low = mid;
        raw = test;
      } else {
        high = mid;
      }
    }
  }

  return {
    r: linearChannelToSrgb(raw.r),
    g: linearChannelToSrgb(raw.g),
    b: linearChannelToSrgb(raw.b),
    inGamut
  };
}

/**
 * Convierte HEX a OKLCH.
 *
 * @param {string} hex Código HEX.
 * @returns {{L: number, C: number, h: number}|null}
 */
export function hexToOklch(hex) {
  const rgb = hexToRgb(hex);
  if (!rgb) return null;
  return rgbToOklch(rgb.r, rgb.g, rgb.b);
}

/**
 * Convierte OKLCH a HEX #RRGGBB.
 *
 * @param {number} L Luminosidad [0, 1].
 * @param {number} C Croma [0, 0.4].
 * @param {number} h Matiz [0, 360).
 * @returns {string}
 */
export function oklchToHex(L, C, h) {
  const rgb = oklchToRgb(L, C, h);
  return rgbToHex(rgb.r, rgb.g, rgb.b);
}

/**
 * Analiza cualquier entrada de color (#hex, rgb(), hsl(), hsv(), oklch()) y retorna #RRGGBB.
 *
 * @param {string} raw Cadena ingresada o pegada por el usuario.
 * @returns {string|null}
 */
export function parseAnyColorInput(raw) {
  if (!raw || typeof raw !== "string") return null;
  const trimmed = raw.trim();

  const hexNorm = normalizeHex6(trimmed);
  if (hexNorm) return hexNorm;

  const rgbMatch = trimmed.match(/^rgba?\(\s*(\d{1,3})\s*[,\s]\s*(\d{1,3})\s*[,\s]\s*(\d{1,3})/i);
  if (rgbMatch) {
    return rgbToHex(Number(rgbMatch[1]), Number(rgbMatch[2]), Number(rgbMatch[3]));
  }

  const hslMatch = trimmed.match(/^hsla?\(\s*([\d.]+)(?:deg)?\s*[,\s]\s*([\d.]+)%?\s*[,\s]\s*([\d.]+)%?/i);
  if (hslMatch) {
    const rgb = hslToRgb(Number(hslMatch[1]), Number(hslMatch[2]), Number(hslMatch[3]));
    return rgbToHex(rgb.r, rgb.g, rgb.b);
  }

  const hsvMatch = trimmed.match(/^hsv\(\s*([\d.]+)(?:deg)?\s*[,\s]\s*([\d.]+)%?\s*[,\s]\s*([\d.]+)%?/i);
  if (hsvMatch) {
    const rgb = hsvNormToRgb(Number(hsvMatch[1]), Number(hsvMatch[2]) / 100, Number(hsvMatch[3]) / 100);
    return rgbToHex(rgb.r, rgb.g, rgb.b);
  }

  const oklchMatch = trimmed.match(/^oklch\(\s*([\d.]+)(%?)\s+([\d.]+)\s+([\d.]+)(?:deg)?/i);
  if (oklchMatch) {
    let L = Number(oklchMatch[1]);
    if (oklchMatch[2] === "%" || L > 1) {
      L = L / 100;
    }
    const C = Number(oklchMatch[3]);
    const h = Number(oklchMatch[4]);
    return oklchToHex(L, C, h);
  }

  return null;
}

// =========================================================================
// LUMINANCIA, WCAG 2.1 Y SIMULACIÓN DE DALTONISMO
// =========================================================================

/**
 * Calcula la luminancia relativa WCAG 2.1.
 *
 * @param {number} r Rojo [0, 255].
 * @param {number} g Verde [0, 255].
 * @param {number} b Azul [0, 255].
 * @returns {number} Luminancia [0, 1].
 */
export function getRelativeLuminance(r, g, b) {
  const linearize = (c) => {
    const val = c / 255;
    return val <= 0.03928 ? val / 12.92 : Math.pow((val + 0.055) / 1.055, 2.4);
  };
  return 0.2126 * linearize(r) + 0.7152 * linearize(g) + 0.0722 * linearize(b);
}

/**
 * Determina el color de texto accesible (#18181B o #FFFFFF) sobre un fondo dado.
 *
 * @param {number} r Rojo.
 * @param {number} g Verde.
 * @param {number} b Azul.
 * @returns {string}
 */
export function getAccessibleTextColor(r, g, b) {
  const bgLum = getRelativeLuminance(r, g, b);
  const darkTextLum = getRelativeLuminance(24, 24, 27);
  const lightRatio = (Math.max(1.0, bgLum) + 0.05) / (Math.min(1.0, bgLum) + 0.05);
  const darkRatio = (Math.max(bgLum, darkTextLum) + 0.05) / (Math.min(bgLum, darkTextLum) + 0.05);
  return lightRatio >= darkRatio ? "#FFFFFF" : "#18181B";
}

/**
 * Calcula el ratio y nivel WCAG entre un color de fondo y el color de texto elegido.
 *
 * @param {number} r Rojo.
 * @param {number} g Verde.
 * @param {number} b Azul.
 * @param {string} textColor '#18181B' o '#FFFFFF'.
 * @returns {{ratio: number, level: string}}
 */
export function getWcagContrast(r, g, b, textColor) {
  const isDarkText = textColor === "#18181B";
  const bgLum = getRelativeLuminance(r, g, b);
  const textLum = isDarkText ? getRelativeLuminance(24, 24, 27) : 1.0;
  const L1 = Math.max(bgLum, textLum);
  const L2 = Math.min(bgLum, textLum);
  const ratio = (L1 + 0.05) / (L2 + 0.05);
  const rounded = Math.round(ratio * 10) / 10;
  const level = rounded >= 7 ? "AAA" : (rounded >= 4.5 ? "AA" : (rounded >= 3 ? "AA+" : "A"));
  return { ratio: rounded, level };
}

/**
 * Calcula el contraste WCAG 2.1 exacto entre dos colores RGB cualesquiera.
 *
 * @param {{r: number, g: number, b: number}} rgbA Color A.
 * @param {{r: number, g: number, b: number}} rgbB Color B.
 * @returns {{ratio: number, level: string}}
 */
export function getContrastBetween(rgbA, rgbB) {
  const lA = getRelativeLuminance(rgbA.r, rgbA.g, rgbA.b);
  const lB = getRelativeLuminance(rgbB.r, rgbB.g, rgbB.b);
  const L1 = Math.max(lA, lB);
  const L2 = Math.min(lA, lB);
  const ratio = (L1 + 0.05) / (L2 + 0.05);
  const rounded = Math.round(ratio * 10) / 10;
  const level = rounded >= 7 ? "AAA" : (rounded >= 4.5 ? "AA" : (rounded >= 3 ? "AA+" : "Fail"));
  return { ratio: rounded, level };
}

/**
 * Simula deficiencias de visión cromática (daltonismo) sobre un color RGB.
 *
 * @param {number} r Rojo.
 * @param {number} g Verde.
 * @param {number} b Azul.
 * @param {string} mode 'none' | 'protanopia' | 'deuteranopia' | 'tritanopia' | 'achromatopsia'
 * @returns {{r: number, g: number, b: number, hex: string}}
 */
export function simulateColorBlindness(r, g, b, mode = "none") {
  if (!mode || mode === "none") {
    return { r, g, b, hex: rgbToHex(r, g, b) };
  }

  const lr = srgbChannelToLinear(r);
  const lg = srgbChannelToLinear(g);
  const lb = srgbChannelToLinear(b);

  let nr = lr;
  let ng = lg;
  let nb = lb;

  switch (mode) {
    case "protanopia":
      nr = 0.152286 * lr + 1.052583 * lg - 0.204868 * lb;
      ng = 0.114503 * lr + 0.786281 * lg + 0.099216 * lb;
      nb = -0.003882 * lr - 0.048116 * lg + 1.051998 * lb;
      break;
    case "deuteranopia":
      nr = 0.367322 * lr + 0.860646 * lg - 0.227968 * lb;
      ng = 0.280085 * lr + 0.672501 * lg + 0.047413 * lb;
      nb = -0.011820 * lr + 0.042940 * lg + 0.968881 * lb;
      break;
    case "tritanopia":
      nr = 1.255528 * lr - 0.076749 * lg - 0.178779 * lb;
      ng = -0.078411 * lr + 0.930809 * lg + 0.147602 * lb;
      nb = 0.004733 * lr + 0.691367 * lg + 0.303900 * lb;
      break;
    case "achromatopsia": {
      const y = 0.2126 * lr + 0.7152 * lg + 0.0722 * lb;
      nr = y; ng = y; nb = y;
      break;
    }
    default:
      break;
  }

  const outR = linearChannelToSrgb(nr);
  const outG = linearChannelToSrgb(ng);
  const outB = linearChannelToSrgb(nb);
  return { r: outR, g: outG, b: outB, hex: rgbToHex(outR, outG, outB) };
}

/**
 * Devuelve un nombre aproximado descriptivo para un color HEX.
 *
 * @param {string} hex Código HEX.
 * @returns {string}
 */
export function getApproximateColorName(hex) {
  const rgb = hexToRgb(hex);
  if (!rgb) return "Color";
  const hsl = rgbToHsl(rgb.r, rgb.g, rgb.b);

  if (hsl.l >= 96) return "Blanco Puro";
  if (hsl.l <= 5) return "Negro Carbón";
  if (hsl.s <= 9) {
    if (hsl.l < 25) return "Grafito Oscuro";
    if (hsl.l < 45) return "Pizarra Medio";
    if (hsl.l < 72) return "Gris Niebla";
    return "Perla Suave";
  }

  const h = hsl.h;
  let baseName = "Rojo";
  if (h >= 12 && h < 34) baseName = hsl.l < 40 ? "Terracota" : "Naranja";
  else if (h >= 34 && h < 52) baseName = hsl.l < 45 ? "Ámbar" : "Dorado";
  else if (h >= 52 && h < 72) baseName = "Amarillo";
  else if (h >= 72 && h < 115) baseName = "Lima";
  else if (h >= 115 && h < 155) baseName = "Esmeralda";
  else if (h >= 155 && h < 185) baseName = "Turquesa";
  else if (h >= 185 && h < 210) baseName = "Cian";
  else if (h >= 210 && h < 245) baseName = "Azul Cobalto";
  else if (h >= 245 && h < 275) baseName = "Índigo";
  else if (h >= 275 && h < 305) baseName = "Violeta";
  else if (h >= 305 && h < 338) baseName = "Magenta";
  else if (h >= 338 && h < 352) baseName = "Rosa";
  else baseName = "Carmesí";

  if (hsl.l < 28) return `${baseName} Profundo`;
  if (hsl.l > 78) return `${baseName} Pastel`;
  if (hsl.s > 75 && hsl.l >= 40 && hsl.l <= 65) return `${baseName} Vivo`;
  if (hsl.s < 35) return `${baseName} Apagado`;
  return baseName;
}

/**
 * Ilumina el fondo ambiental con el color semilla activo.
 *
 * @param {string} hex Código HEX.
 */
export function updateAmbientLighting(hex) {
  try {
    const rgb = hexToRgb(hex);
    if (!rgb) return;
    const hsl = rgbToHsl(rgb.r, rgb.g, rgb.b);
    const root = document.documentElement;

    const accentSat = hsl.s <= 6 ? 12 : Math.max(28, Math.min(72, hsl.s));
    const brandRgb = hslToRgb(hsl.h, accentSat, 48);
    const brandHex = rgbToHex(brandRgb.r, brandRgb.g, brandRgb.b);

    const compHue = (hsl.h + 155) % 360;
    const compRgb = hslToRgb(compHue, Math.min(hsl.s, 48), Math.max(hsl.l, 34));
    const compHex = rgbToHex(compRgb.r, compRgb.g, compRgb.b);

    const tertHue = (hsl.h + 40) % 360;
    const tertRgb = hslToRgb(tertHue, Math.min(hsl.s, 42), Math.max(hsl.l, 32));
    const tertHex = rgbToHex(tertRgb.r, tertRgb.g, tertRgb.b);

    root.style.setProperty("--ambient-primary", brandHex);
    root.style.setProperty("--ambient-secondary", compHex);
    root.style.setProperty("--ambient-tertiary", tertHex);
  } catch (_) {}
}

/**
 * Formatea un objeto de color según el sistema activo (hex, rgb, hsl, hsv, cmyk, oklch).
 *
 * @param {Object} color Objeto de color.
 * @param {string} [system='hex'] Sistema de formato.
 * @returns {string}
 */
export function formatColorValue(color, system = "hex") {
  const sys = (system || "hex").toLowerCase();
  switch (sys) {
    case "rgb":
      return `rgb(${color.r}, ${color.g}, ${color.b})`;
    case "hsl":
      return `hsl(${Math.round(color.h)}, ${Math.round(color.s)}%, ${Math.round(color.l)}%)`;
    case "hsv": {
      const hsv = hslToHsv(color.h, color.s, color.l);
      return `hsv(${hsv.h}, ${hsv.s}%, ${hsv.v}%)`;
    }
    case "cmyk": {
      const cmyk = rgbToCmyk(color.r, color.g, color.b);
      return `cmyk(${cmyk.c}%, ${cmyk.m}%, ${cmyk.y}%, ${cmyk.k}%)`;
    }
    case "oklch": {
      const lch = color.oklch || rgbToOklch(color.r, color.g, color.b);
      return `oklch(${lch.L.toFixed(2)} ${lch.C.toFixed(3)} ${Math.round(lch.h)})`;
    }
    case "hex":
    default:
      return color.hex;
  }
}

/**
 * Construye un objeto de color enriquecido a partir de RGB.
 *
 * @param {number} r Rojo.
 * @param {number} g Verde.
 * @param {number} b Azul.
 * @param {number} [anchorIndex=0] Índice de ancla.
 * @param {number} [toneIndex=0] Índice de variación.
 * @returns {Object}
 */
export function buildColorObject(r, g, b, anchorIndex = 0, toneIndex = 0) {
  const hex = rgbToHex(r, g, b);
  const hsl = rgbToHsl(r, g, b);
  const oklch = rgbToOklch(r, g, b);
  const luminance = getRelativeLuminance(r, g, b);
  const textColor = getAccessibleTextColor(r, g, b);
  return {
    anchorIndex,
    toneIndex,
    h: hsl.h,
    s: hsl.s,
    l: hsl.l,
    r,
    g,
    b,
    hex,
    oklch,
    luminance,
    textColor,
    name: getApproximateColorName(hex)
  };
}

/**
 * Genera una paleta de N colores usando motor HSV o motor perceptual OKLCH.
 *
 * @param {number} H0 Matiz semilla [0, 360).
 * @param {number} S0 Saturación semilla.
 * @param {number} V0 Brillo semilla.
 * @param {string} [harmonyKey='monochromatic'] Regla de armonía.
 * @param {number} [N=6] Cantidad de variaciones (6 a 20).
 * @param {string} [sortMode='family'] Modo de orden ('family' | 'luminance').
 * @param {string} [engine='hsv'] Motor cromático ('hsv' | 'oklch').
 * @param {string|null} [seedHex=null] HEX semilla original para precisión OKLCH.
 * @returns {Array<Object>}
 */
export function generatePalette(
  H0,
  S0,
  V0,
  harmonyKey = "monochromatic",
  N = 6,
  sortMode = "family",
  engine = "hsv",
  seedHex = null
) {
  const clampedN = Math.max(6, Math.min(20, Math.round(N)));
  const harmony = HARMONY_RULES[harmonyKey] || HARMONY_RULES.monochromatic;

  const normS0 = Math.max(0, Math.min(1, S0 > 1 ? S0 / 100 : S0));
  const normV0 = Math.max(0, Math.min(1, V0 > 1 ? V0 / 100 : V0));

  let shifts = [];
  let K = 1;
  if (harmony.dynamic) {
    K = Math.min(clampedN, 5);
    for (let i = 0; i < K; i++) {
      shifts.push(normHue(i * 137.508));
    }
  } else {
    shifts = [...harmony.shifts];
    K = harmony.k;
  }

  let effectiveK = K;
  let activeShifts = shifts;
  if (clampedN < K) {
    effectiveK = clampedN;
    activeShifts = shifts.slice(0, clampedN);
  }

  const Q = Math.floor(clampedN / effectiveK);
  const Rmod = clampedN % effectiveK;
  const anchorCounts = [];
  for (let j = 0; j < effectiveK; j++) {
    anchorCounts.push(j < Rmod ? Q + 1 : Q);
  }

  const colors = [];
  const isAchromatic = normS0 <= 0.02;

  if (engine === "oklch") {
    const baseRgb = seedHex ? hexToRgb(seedHex) : hsvNormToRgb(H0, normS0, normV0);
    const seedLch = baseRgb ? rgbToOklch(baseRgb.r, baseRgb.g, baseRgb.b) : { L: 0.58, C: 0.16, h: H0 };
    const baseC = isAchromatic ? 0 : Math.max(0.06, Math.min(0.28, seedLch.C));
    const Lmin = Math.max(0.20, Math.min(0.30, seedLch.L * 0.45));
    const Lmax = 0.96;

    for (let j = 0; j < effectiveK; j++) {
      const Mj = anchorCounts[j];
      const baseHue = normHue((isAchromatic ? H0 : seedLch.h) + activeShifts[j]);

      for (let m = 0; m < Mj; m++) {
        let Ljm;
        let Cjm;
        let Hjm;

        if (Mj === 1) {
          Ljm = seedLch.L;
          Cjm = baseC;
          Hjm = baseHue;
        } else {
          const t = m / (Mj - 1);
          Ljm = Lmin + (Lmax - Lmin) * t;
          // Curva de croma perceptual en campana para conservar nitidez en medios tonos
          if (isAchromatic) {
            Cjm = 0;
          } else {
            const bell = Math.sin(Math.PI * (0.15 + 0.72 * t));
            Cjm = baseC * (0.38 + 0.72 * bell);
          }
          const microShift = isAchromatic ? 0 : (t - 0.5) * 4;
          Hjm = normHue(baseHue + microShift);
        }

        const rgb = oklchToRgb(Ljm, Cjm, Hjm);
        colors.push(buildColorObject(rgb.r, rgb.g, rgb.b, j, m));
      }
    }
  } else {
    const Vmin = 0.10 + 0.06 * normV0;
    const Vmax = 0.98;

    for (let j = 0; j < effectiveK; j++) {
      const Mj = anchorCounts[j];
      const baseHue = normHue(H0 + activeShifts[j]);

      for (let m = 0; m < Mj; m++) {
        let Vjm;
        let Sjm;
        let Hjm;

        if (Mj === 1) {
          Vjm = normV0;
          Sjm = normS0;
          Hjm = baseHue;
        } else {
          const t = m / (Mj - 1);
          Vjm = Vmin + (Vmax - Vmin) * t;

          if (isAchromatic) {
            Sjm = 0;
          } else if (t <= 0.45) {
            const u = t / 0.45;
            Sjm = normS0 * (0.65 + 0.35 * Math.sin((Math.PI / 2) * u));
          } else {
            const u = (t - 0.45) / 0.55;
            Sjm = normS0 * (0.08 + 0.92 * Math.cos((Math.PI / 2) * u));
          }

          const microShift = isAchromatic ? 0 : (t - 0.5) * 6;
          Hjm = normHue(baseHue + microShift);
        }

        const rgb = hsvNormToRgb(Hjm, Sjm, Vjm);
        colors.push(buildColorObject(rgb.r, rgb.g, rgb.b, j, m));
      }
    }
  }

  if (sortMode === "luminance") {
    colors.sort((a, b) => b.luminance - a.luminance);
  }

  return colors;
}

/**
 * Genera únicamente la armonía cromática activa (12× más rápido en renders interactivos).
 *
 * @param {string} seedHex Color semilla HEX.
 * @param {string} [harmonyKey='monochromatic'] Clave de armonía activa.
 * @param {number} [variations=6] Cantidad de variaciones.
 * @param {string} [sortMode='family'] Orden ('family' | 'luminance').
 * @param {string} [engine='hsv'] Motor cromático ('hsv' | 'oklch').
 * @returns {Object}
 */
export function generateSingleHarmony(seedHex, harmonyKey = "monochromatic", variations = 6, sortMode = "family", engine = "hsv") {
  const rgb = hexToRgb(seedHex) || { r: 196, g: 33, b: 39 };
  const hsv = rgbToHsvNorm(rgb.r, rgb.g, rgb.b);
  const hsl = rgbToHsl(rgb.r, rgb.g, rgb.b);
  const oklch = rgbToOklch(rgb.r, rgb.g, rgb.b);
  const cleanHex = rgbToHex(rgb.r, rgb.g, rgb.b);
  const key = HARMONY_RULES[harmonyKey] ? harmonyKey : "monochromatic";
  const rule = HARMONY_RULES[key];

  return {
    seed: {
      hex: cleanHex,
      rgb,
      hsv,
      hsl,
      oklch,
      textColor: getAccessibleTextColor(rgb.r, rgb.g, rgb.b)
    },
    engine,
    variations,
    harmonies: {
      [key]: {
        rule,
        colors: generatePalette(hsv.h, hsv.s, hsv.v, key, variations, sortMode, engine, cleanHex)
      }
    }
  };
}

/**
 * Genera las 12 paletas de armonías para un color semilla dado.
 *
 * @param {string} seedHex Color semilla HEX.
 * @param {number} [variations=6] Cantidad de variaciones.
 * @param {string} [sortMode='family'] Orden ('family' | 'luminance').
 * @param {string} [engine='hsv'] Motor cromático ('hsv' | 'oklch').
 * @returns {Object}
 */
export function generateAllHarmonies(seedHex, variations = 6, sortMode = "family", engine = "hsv") {
  const rgb = hexToRgb(seedHex) || { r: 196, g: 33, b: 39 };
  const hsv = rgbToHsvNorm(rgb.r, rgb.g, rgb.b);
  const hsl = rgbToHsl(rgb.r, rgb.g, rgb.b);
  const oklch = rgbToOklch(rgb.r, rgb.g, rgb.b);
  const cleanHex = rgbToHex(rgb.r, rgb.g, rgb.b);

  const results = {};
  for (const [key, rule] of Object.entries(HARMONY_RULES)) {
    results[key] = {
      rule,
      colors: generatePalette(hsv.h, hsv.s, hsv.v, key, variations, sortMode, engine, cleanHex)
    };
  }

  return {
    seed: {
      hex: cleanHex,
      rgb,
      hsv,
      hsl,
      oklch,
      textColor: getAccessibleTextColor(rgb.r, rgb.g, rgb.b)
    },
    engine,
    variations,
    harmonies: results
  };
}

/**
 * Genera una escala de neutrales tintados (50-950) armonizados con la semilla en OKLCH.
 *
 * @param {string} seedHex Color semilla HEX.
 * @returns {Array<Object>}
 */
export function generateTintedNeutrals(seedHex) {
  const lch = hexToOklch(seedHex) || { L: 0.55, C: 0.15, h: 250 };
  const steps = [
    { token: "50", L: 0.975, C: 0.008 },
    { token: "100", L: 0.945, C: 0.011 },
    { token: "200", L: 0.885, C: 0.015 },
    { token: "300", L: 0.795, C: 0.018 },
    { token: "400", L: 0.675, C: 0.020 },
    { token: "500", L: 0.555, C: 0.020 },
    { token: "600", L: 0.455, C: 0.019 },
    { token: "700", L: 0.365, C: 0.017 },
    { token: "800", L: 0.275, C: 0.014 },
    { token: "900", L: 0.205, C: 0.011 },
    { token: "950", L: 0.145, C: 0.009 }
  ];

  const baseChromaScale = lch.C < 0.02 ? 0 : 1;
  return steps.map((step, idx) => {
    const rgb = oklchToRgb(step.L, step.C * baseChromaScale, lch.h);
    const obj = buildColorObject(rgb.r, rgb.g, rgb.b, 0, idx);
    obj.token = step.token;
    return obj;
  });
}

/**
 * Genera 4 colores semánticos armónicos (Success, Warning, Danger, Info) adaptados a la semilla.
 *
 * @param {string} seedHex Color semilla HEX.
 * @returns {Array<Object>}
 */
export function generateSemanticColors(seedHex) {
  const seedLch = hexToOklch(seedHex) || { L: 0.58, C: 0.18, h: 240 };
  const targetChroma = Math.max(0.13, Math.min(0.22, seedLch.C * 0.92 + 0.04));

  const roles = [
    { key: "success", label: "Éxito (Success)", hue: 146, L: 0.56, C: targetChroma },
    { key: "warning", label: "Alerta (Warning)", hue: 82, L: 0.76, C: Math.min(0.18, targetChroma) },
    { key: "danger", label: "Peligro (Danger)", hue: 26, L: 0.56, C: Math.max(0.18, targetChroma) },
    { key: "info", label: "Información (Info)", hue: 242, L: 0.54, C: targetChroma }
  ];

  return roles.map((item, idx) => {
    // Nudge sutil hacia el matiz de la semilla para cohesión visual (±6°)
    const diff = ((seedLch.h - item.hue + 540) % 360) - 180;
    const harmonizedHue = normHue(item.hue + Math.max(-6, Math.min(6, diff * 0.08)));
    const rgb = oklchToRgb(item.L, item.C, harmonizedHue);
    const obj = buildColorObject(rgb.r, rgb.g, rgb.b, idx, 0);
    obj.semanticKey = item.key;
    obj.semanticLabel = item.label;
    return obj;
  });
}

/**
 * Calcula las coordenadas porcentuales (x, y) de un foco radial a partir de un ángulo de 0° a 360°
 * y un nivel de posición desde el centro hasta las esquinas/bordes del contenedor.
 * Convención de brújula CSS: 0° = arriba, 90° = derecha, 180° = abajo, 270° = izquierda;
 * 45°/135°/225°/315° apuntan directamente a las cuatro esquinas.
 *
 * @param {number} [angleDeg=315] Ángulo orbital en grados (0-360).
 * @param {string|number} [positionOrRadius='mid'] Nivel ('center' | 'mid' | 'corner') o radio numérico (0-50).
 * @returns {{x: number, y: number}}
 */
export function computeRadialFocusCoords(angleDeg = 315, positionOrRadius = "mid") {
  let reach = 0.5;
  let useSquareProjection = true;

  if (typeof positionOrRadius === "string") {
    if (positionOrRadius === "center") {
      return { x: 50, y: 50 };
    }
    reach = positionOrRadius === "corner" ? 1 : 0.5;
  } else {
    const safeRadius = Math.max(0, Math.min(50, Number(positionOrRadius) || 0));
    if (safeRadius === 0) {
      return { x: 50, y: 50 };
    }
    reach = safeRadius / 50;
    useSquareProjection = false;
  }

  const normalized = ((Number(angleDeg) || 0) % 360 + 360) % 360;
  const rad = ((normalized - 90) * Math.PI) / 180;
  const cos = Math.cos(rad);
  const sin = Math.sin(rad);

  if (useSquareProjection) {
    const edgeScale = 1 / Math.max(Math.abs(cos), Math.abs(sin), 1e-6);
    const dx = cos * edgeScale * 50 * reach;
    const dy = sin * edgeScale * 50 * reach;
    return {
      x: Math.max(0, Math.min(100, Math.round(50 + dx))),
      y: Math.max(0, Math.min(100, Math.round(50 + dy)))
    };
  }

  const radiusPct = reach * 50;
  return {
    x: Math.max(0, Math.min(100, Math.round(50 + radiusPct * cos))),
    y: Math.max(0, Math.min(100, Math.round(50 + radiusPct * sin)))
  };
}

/**
 * Construye el string CSS y el título dinámico de un gradiente lineal o radial a partir de sus paradas y orientación.
 *
 * @param {Object} config Configuración del gradiente (type, baseTitle, angle, radialAngle, radialPosition, space, stops).
 * @returns {{css: string, title: string, focusX: number, focusY: number}}
 */
export function buildGradientCss(config) {
  const type = config?.type === "radial" ? "radial" : "linear";
  const baseTitle = config?.baseTitle || config?.title || "Gradiente";
  const space = typeof config?.space === "string" ? config.space : "";
  const stops = Array.isArray(config?.stops) ? config.stops : [];
  const stopsCss = stops
    .map((s) => `${s.hex} ${Math.max(0, Math.min(100, Math.round(Number(s.pos) || 0)))}%`)
    .join(", ");

  if (type === "radial") {
    const position = config?.radialPosition
      || (config?.radialCentered ? "center" : "mid");
    const isCentered = position === "center";
    const angle = ((Math.round(Number(config?.radialAngle ?? 315)) % 360) + 360) % 360;
    const { x, y } = computeRadialFocusCoords(angle, position);
    return {
      css: `radial-gradient(circle at ${x}% ${y}%, ${stopsCss})`,
      title: isCentered ? `${baseTitle} (Centro)` : `${baseTitle} (${angle}°)`,
      focusX: x,
      focusY: y
    };
  }

  const angle = ((Math.round(Number(config?.angle ?? 135)) % 360) + 360) % 360;
  return {
    css: `linear-gradient(${angle}deg${space}, ${stopsCss})`,
    title: `${baseTitle} (${angle}°)`,
    focusX: 50,
    focusY: 50
  };
}

/**
 * Distribuye uniformemente una lista de colores HEX en paradas porcentuales [0..100].
 *
 * @param {Array<string>} hexList Lista de colores HEX (mínimo 2).
 * @returns {Array<{hex: string, pos: number}>}
 */
function buildEvenGradientStops(hexList) {
  const safe = Array.isArray(hexList) && hexList.length >= 2
    ? hexList
    : [hexList?.[0] || "#C42127", hexList?.[0] || "#C42127"];
  const lastIdx = safe.length - 1;
  return safe.map((hex, idx) => ({
    hex,
    pos: Math.round((idx / lastIdx) * 100)
  }));
}

/**
 * Determina los colores generadores que deben alimentar los gradientes según la armonía activa:
 * - Monocromática (1 solo matiz): devuelve exactamente 2 colores (el más oscuro y el más claro de la paleta).
 * - Resto de armonías: devuelve los colores ancla reales que generan esa paleta (2 a 6 según la regla).
 *
 * @param {string} seedHex Color semilla base.
 * @param {Array<Object>} [harmonyColors=[]] Colores generados de la armonía activa.
 * @param {string|null} [harmonyKey=null] Clave de armonía activa (p. ej. 'monochromatic', 'triad', 'hexagon').
 * @param {string} [engine='oklch'] Motor cromático ('hsv' | 'oklch').
 * @returns {{harmonyKey: string, hexes: Array<string>}}
 */
function resolveHarmonyGradientHexes(seedHex, harmonyColors = [], harmonyKey = null, engine = "oklch") {
  const safeSeed = normalizeHex6(seedHex) || "#C42127";
  const validPalette = (Array.isArray(harmonyColors) ? harmonyColors : []).filter((c) => c && c.hex);

  // Si no se especificó clave, inferir si la paleta pertenece a una sola familia tonal
  let resolvedKey = harmonyKey && HARMONY_RULES[harmonyKey] ? harmonyKey : null;
  if (!resolvedKey && validPalette.length) {
    const uniqueAnchors = new Set(validPalette.map((c) => c.anchorIndex ?? 0));
    if (uniqueAnchors.size <= 1) {
      resolvedKey = "monochromatic";
    }
  }

  // Caso Monocromática: 1 matiz -> gradiente de 2 paradas (más oscuro y más claro de la paleta)
  if (resolvedKey === "monochromatic") {
    if (validPalette.length >= 2) {
      const sortedByLum = validPalette.slice().sort((a, b) => {
        const lumA = typeof a.luminance === "number" ? a.luminance : 0;
        const lumB = typeof b.luminance === "number" ? b.luminance : 0;
        return lumA - lumB;
      });
      const darkest = sortedByLum[0].hex;
      const lightest = sortedByLum[sortedByLum.length - 1].hex;
      return { harmonyKey: "monochromatic", hexes: [darkest, lightest] };
    }
    const lch = hexToOklch(safeSeed) || { L: 0.55, C: 0.14, h: 220 };
    const darkHex = oklchToHex(0.24, lch.C * 0.65, lch.h);
    const lightHex = oklchToHex(0.94, lch.C * 0.32, lch.h);
    return { harmonyKey: "monochromatic", hexes: [darkHex, lightHex] };
  }

  if (resolvedKey) {
    const rule = HARMONY_RULES[resolvedKey];
    const targetCount = rule.dynamic ? 4 : Math.max(2, Math.min(6, rule.k || rule.shifts.length || 2));
    const anchors = extractHarmonyAnchorHexes(safeSeed, resolvedKey, engine, targetCount);
    if (anchors.length >= 2) {
      return { harmonyKey: resolvedKey, hexes: anchors };
    }
  }

  // Respaldo cuando se invoca sin clave explícita: extraer un tono representativo por familia
  if (validPalette.length >= 2) {
    const byAnchor = new Map();
    validPalette.forEach((c) => {
      const idx = c.anchorIndex ?? 0;
      if (!byAnchor.has(idx)) byAnchor.set(idx, []);
      byAnchor.get(idx).push(c);
    });
    if (byAnchor.size >= 2) {
      const reps = Array.from(byAnchor.entries())
        .sort((a, b) => a[0] - b[0])
        .map(([, group]) => group[Math.floor(group.length * 0.5)].hex);
      return { harmonyKey: resolvedKey || "custom", hexes: reps };
    }
  }

  return {
    harmonyKey: resolvedKey || "monochromatic",
    hexes: [safeSeed, validPalette[validPalette.length - 1]?.hex || safeSeed]
  };
}

/**
 * Genera 3 gradientes armónicos listos para copiar en CSS moderno (OKLCH) o sRGB,
 * adaptando dinámicamente la cantidad de paradas a los colores que generan la paleta activa.
 *
 * @param {string} seedHex Color semilla.
 * @param {Array<Object>} harmonyColors Lista de colores de la armonía activa.
 * @param {string} [engine='oklch'] Motor cromático.
 * @param {string|null} [harmonyKey=null] Clave de la armonía activa.
 * @returns {Array<Object>}
 */
export function generateHarmonicGradients(seedHex, harmonyColors = [], engine = "oklch", harmonyKey = null) {
  const { harmonyKey: resolvedKey, hexes } = resolveHarmonyGradientHexes(seedHex, harmonyColors, harmonyKey, engine);
  const space = engine === "oklch" ? " in oklch" : "";

  const computeTextColor = (stops) => {
    const rgbs = stops.map((h) => hexToRgb(h)).filter(Boolean);
    if (!rgbs.length) return "#FFFFFF";
    const avgR = Math.round(rgbs.reduce((sum, c) => sum + c.r, 0) / rgbs.length);
    const avgG = Math.round(rgbs.reduce((sum, c) => sum + c.g, 0) / rgbs.length);
    const avgB = Math.round(rgbs.reduce((sum, c) => sum + c.b, 0) / rgbs.length);
    return getAccessibleTextColor(avgR, avgG, avgB);
  };

  const linearHexes = hexes.slice();
  const sweepHexes = hexes.length >= 3
    ? [...hexes.slice(1), hexes[0]]
    : hexes.slice();
  const radialHexes = hexes.slice().reverse();

  const specs = [
    {
      id: "aurora-linear",
      harmonyKey: resolvedKey,
      baseTitle: "Aurora Lineal",
      type: "linear",
      directionMode: "diagonal",
      angle: 135,
      space,
      stops: buildEvenGradientStops(linearHexes),
      textColor: computeTextColor(linearHexes)
    },
    {
      id: "silk-sweep",
      harmonyKey: resolvedKey,
      baseTitle: "Barrido Seda",
      type: "linear",
      directionMode: "cardinal",
      angle: 90,
      space,
      stops: buildEvenGradientStops(sweepHexes),
      textColor: computeTextColor(sweepHexes)
    },
    {
      id: "studio-glow",
      harmonyKey: resolvedKey,
      baseTitle: "Resplandor Radial",
      type: "radial",
      directionMode: "radial",
      radialAngle: 315,
      radialPosition: "mid",
      space,
      stops: buildEvenGradientStops(radialHexes),
      textColor: computeTextColor(radialHexes)
    }
  ];

  return specs.map((spec) => {
    const built = buildGradientCss(spec);
    return {
      ...spec,
      title: built.title,
      css: built.css,
      focusX: built.focusX,
      focusY: built.focusY
    };
  });
}

/**
 * Calcula los tokens de superficie y tipografía (body, surface, textPrimary, textSecondary)
 * para modo claro y oscuro, garantizando contraste WCAG sobre el color ancla del sistema.
 *
 * @param {string} anchorHex Color ancla del sistema (semilla única o Semilla 1 en Multi-Semilla).
 * @param {Array<Object>} [paletteColors=[]] Colores de la variante activa.
 * @returns {{light: Object, dark: Object}}
 */
export function computeSystemSurfaceAndTextTokens(anchorHex, paletteColors = []) {
  const safeAnchor = normalizeHex6(anchorHex) || (paletteColors[0]?.hex) || "#C42127";
  const neutrals = generateTintedNeutrals(safeAnchor);
  const byToken = {};
  neutrals.forEach((n) => {
    byToken[String(n.token)] = n;
  });

  const pickBestText = (bodyObj, candidates, minRatio) => {
    for (const cand of candidates) {
      if (!cand) continue;
      const contrast = getContrastBetween(cand, bodyObj);
      if (contrast.ratio >= minRatio) {
        return { color: cand, contrast };
      }
    }
    const fallback = candidates[candidates.length - 1] || bodyObj;
    return { color: fallback, contrast: getContrastBetween(fallback, bodyObj) };
  };

  const pureWhite = buildColorObject(255, 255, 255, 0, 0);
  const deepInk = buildColorObject(18, 18, 22, 0, 0);

  // Modo Claro: body claro tintado (50), surface blanco puro, texto primario 950/ink, secundario 600/700
  const lightBody = byToken["50"] || pureWhite;
  const lightSurface = pureWhite;
  const lightPrimaryPick = pickBestText(lightBody, [byToken["950"], byToken["900"], deepInk], 7.0);
  const lightSecondaryPick = pickBestText(lightBody, [byToken["600"], byToken["700"], byToken["800"], deepInk], 4.5);

  // Modo Oscuro: body profundo tintado (950), surface 900, texto primario 50/blanco, secundario 300/200
  const darkBody = byToken["950"] || deepInk;
  const darkSurface = byToken["900"] || byToken["800"] || deepInk;
  const darkPrimaryPick = pickBestText(darkBody, [byToken["50"], pureWhite], 7.0);
  const darkSecondaryPick = pickBestText(darkBody, [byToken["300"], byToken["200"], byToken["100"], pureWhite], 4.5);

  return {
    light: {
      body: lightBody.hex,
      surface: lightSurface.hex,
      textPrimary: lightPrimaryPick.color.hex,
      textSecondary: lightSecondaryPick.color.hex,
      ratios: {
        primaryOnBody: lightPrimaryPick.contrast,
        secondaryOnBody: lightSecondaryPick.contrast
      }
    },
    dark: {
      body: darkBody.hex,
      surface: darkSurface.hex,
      textPrimary: darkPrimaryPick.color.hex,
      textSecondary: darkSecondaryPick.color.hex,
      ratios: {
        primaryOnBody: darkPrimaryPick.contrast,
        secondaryOnBody: darkSecondaryPick.contrast
      }
    }
  };
}

/**
 * Genera gradientes CSS interpolando directamente las semillas combinadas del Estudio Multi-Semilla.
 *
 * @param {Array<{hex: string, name?: string}>} seeds Semillas activas (2 a 6).
 * @param {string} [engine='oklch'] Motor cromático ('hsv' | 'oklch').
 * @returns {Array<{id: string, title: string, css: string, textColor: string}>}
 */
export function generateMultiSeedGradients(seeds = [], engine = "oklch") {
  const validHexes = (Array.isArray(seeds) ? seeds : [])
    .map((s) => normalizeHex6(typeof s === "string" ? s : s?.hex))
    .filter(Boolean);

  const s1 = validHexes[0] || "#C42127";
  const seedHexes = validHexes.length >= 2 ? validHexes : [s1, s1];
  const space = engine === "oklch" ? " in oklch" : "";

  const computeTextColor = (stops) => {
    const rgbs = stops.map((h) => hexToRgb(h)).filter(Boolean);
    if (!rgbs.length) return "#FFFFFF";
    const avgR = Math.round(rgbs.reduce((sum, c) => sum + c.r, 0) / rgbs.length);
    const avgG = Math.round(rgbs.reduce((sum, c) => sum + c.g, 0) / rgbs.length);
    const avgB = Math.round(rgbs.reduce((sum, c) => sum + c.b, 0) / rgbs.length);
    return getAccessibleTextColor(avgR, avgG, avgB);
  };

  const horizonHexes = seedHexes.length >= 3
    ? [...seedHexes.slice(1), seedHexes[0]]
    : seedHexes.slice();
  const auraHexes = seedHexes.slice().reverse();

  const specs = [
    {
      id: "multiseed-flow",
      harmonyKey: "multi-seed",
      baseTitle: "Flujo Multi-Semilla",
      type: "linear",
      directionMode: "diagonal",
      angle: 135,
      space,
      stops: buildEvenGradientStops(seedHexes),
      textColor: computeTextColor(seedHexes)
    },
    {
      id: "multiseed-horizon",
      harmonyKey: "multi-seed",
      baseTitle: "Horizonte de Marca",
      type: "linear",
      directionMode: "cardinal",
      angle: 90,
      space,
      stops: buildEvenGradientStops(horizonHexes),
      textColor: computeTextColor(horizonHexes)
    },
    {
      id: "multiseed-aura",
      harmonyKey: "multi-seed",
      baseTitle: "Aura Combinada Radial",
      type: "radial",
      directionMode: "radial",
      radialAngle: 315,
      radialPosition: "mid",
      space,
      stops: buildEvenGradientStops(auraHexes),
      textColor: computeTextColor(auraHexes)
    }
  ];

  return specs.map((spec) => {
    const built = buildGradientCss(spec);
    return {
      ...spec,
      title: built.title,
      css: built.css,
      focusX: built.focusX,
      focusY: built.focusY
    };
  });
}

/**
 * Genera una escala completa 50–950 (11 pasos) para un color rol (Primario, Secundario, Acento...).
 *
 * @param {string} seedHex Color HEX del rol.
 * @param {string} [engine='oklch'] Motor cromático ('hsv' | 'oklch').
 * @returns {Array<Object>}
 */
export function generateSeedRoleScale(seedHex, engine = "oklch") {
  const safeHex = normalizeHex6(seedHex) || "#C42127";
  const rgb = hexToRgb(safeHex) || { r: 196, g: 33, b: 39 };
  const lch = rgbToOklch(rgb.r, rgb.g, rgb.b);
  const hsv = rgbToHsvNorm(rgb.r, rgb.g, rgb.b);
  const isAchromatic = lch.C < 0.015;

  const steps = [
    { token: "50",  L: 0.965, cMult: 0.22, v: 0.98, sMult: 0.14 },
    { token: "100", L: 0.920, cMult: 0.36, v: 0.95, sMult: 0.28 },
    { token: "200", L: 0.845, cMult: 0.56, v: 0.90, sMult: 0.48 },
    { token: "300", L: 0.745, cMult: 0.78, v: 0.84, sMult: 0.70 },
    { token: "400", L: 0.640, cMult: 0.94, v: 0.76, sMult: 0.88 },
    { token: "500", L: Math.max(0.42, Math.min(0.68, lch.L)), cMult: 1.00, v: Math.max(0.45, Math.min(0.88, hsv.v)), sMult: 1.00 },
    { token: "600", L: 0.465, cMult: 0.96, v: 0.62, sMult: 1.00 },
    { token: "700", L: 0.380, cMult: 0.86, v: 0.50, sMult: 0.96 },
    { token: "800", L: 0.295, cMult: 0.72, v: 0.38, sMult: 0.90 },
    { token: "900", L: 0.220, cMult: 0.56, v: 0.26, sMult: 0.82 },
    { token: "950", L: 0.155, cMult: 0.42, v: 0.16, sMult: 0.74 }
  ];

  return steps.map((step, idx) => {
    let outRgb;
    if (step.token === "500") {
      outRgb = rgb;
    } else if (engine === "oklch") {
      const targetC = isAchromatic ? 0 : Math.min(0.32, lch.C * step.cMult);
      outRgb = oklchToRgb(step.L, targetC, lch.h);
    } else {
      const targetS = isAchromatic ? 0 : Math.min(1, hsv.s * step.sMult);
      outRgb = hsvNormToRgb(hsv.h, targetS, step.v);
    }
    const obj = buildColorObject(outRgb.r, outRgb.g, outRgb.b, 0, idx);
    obj.token = step.token;
    return obj;
  });
}

/**
 * Extrae de 2 a `maxCount` colores ancla reales a partir de una armonía de Estudio de Paletas.
 * Usado por el puente hacia Estudio Multi-Semilla y por el UI Mockup en Estudio de Paletas.
 *
 * @param {string} seedHex Color semilla base.
 * @param {string} [harmonyKey='triad'] Regla de armonía activa.
 * @param {string} [engine='hsv'] Motor cromático ('hsv' | 'oklch').
 * @param {number} [maxCount=3] Cantidad máxima de anclas a devolver (2 a 6).
 * @returns {Array<string>} Lista de HEX ancla (el índice 0 es siempre `seedHex`).
 */
export function extractHarmonyAnchorHexes(seedHex, harmonyKey = "triad", engine = "hsv", maxCount = 3) {
  const safeHex = normalizeHex6(seedHex) || "#C42127";
  const limit = Math.max(2, Math.min(6, Number(maxCount) || 3));
  const rgb = hexToRgb(safeHex) || { r: 196, g: 33, b: 39 };
  const lch = rgbToOklch(rgb.r, rgb.g, rgb.b);
  const hsv = rgbToHsvNorm(rgb.r, rgb.g, rgb.b);
  const rule = HARMONY_RULES[harmonyKey] || HARMONY_RULES.monochromatic;

  // Monocromática: 1 solo matiz, generamos 3 escalones armónicos de luminosidad/croma
  if (rule.id === "monochromatic") {
    const anchors = [safeHex];
    const targetLight = lch.L > 0.55 ? Math.max(0.24, lch.L - 0.24) : Math.min(0.84, lch.L + 0.24);
    const targetAccent = lch.L > 0.55 ? Math.min(0.88, lch.L + 0.16) : Math.max(0.22, lch.L - 0.16);
    anchors.push(oklchToHex(targetLight, lch.C * 0.85, lch.h));
    if (limit >= 3) {
      anchors.push(oklchToHex(targetAccent, Math.max(0.06, lch.C * 0.65), normHue(lch.h + 4)));
    }
    return anchors.slice(0, limit);
  }

  let shifts = [];
  if (rule.dynamic) {
    for (let i = 0; i < limit; i++) {
      shifts.push(normHue(i * 137.508));
    }
  } else {
    shifts = rule.shifts.slice(0, limit);
  }

  const anchors = [];
  shifts.forEach((shift, idx) => {
    if (idx === 0) {
      anchors.push(safeHex);
      return;
    }
    if (engine === "oklch") {
      const targetC = lch.C < 0.02 ? 0.12 : lch.C;
      anchors.push(oklchToHex(lch.L, targetC, normHue(lch.h + shift)));
    } else {
      const targetS = hsv.s < 0.05 ? 0.65 : hsv.s;
      const targetV = hsv.v < 0.15 ? 0.72 : hsv.v;
      const out = hsvNormToRgb(normHue(hsv.h + shift), targetS, targetV);
      anchors.push(rgbToHex(out.r, out.g, out.b));
    }
  });

  return anchors;
}

/**
 * Punto de entrada del módulo `colorMath` para el cargador JS del framework.
 *
 * @function colorMath
 * @description Expone la verificación de carga idempotente del motor matemático cromático.
 * @returns {{ready: boolean, rules: Object}} Estado e índice de reglas armónicas disponibles.
 */
export function colorMath() {
  return {
    ready: true,
    rules: HARMONY_RULES
  };
}
