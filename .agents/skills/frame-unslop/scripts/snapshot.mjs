/**
 * Captura una URL externa o archivo HTML local a un documento autocontenido + screenshot `.live.png`.
 *
 * Basado y adaptado de unslop por Damir Sokolovsky (@heydamir, https://x.com/heydamir),
 * licencia CC BY 4.0. Mantener esta atribución en copias y adaptaciones.
 */
import { createRequire } from "node:module";
import { existsSync, mkdirSync, readFileSync, statSync, writeFileSync } from "node:fs";
import { dirname, join, resolve } from "node:path";
import { fileURLToPath, pathToFileURL } from "node:url";

const DEFAULT_OUT = ".agents/unslop-work/original.html";
const usage = `Uso: node snapshot.mjs <url o archivo local> [salida.html] [etiqueta] [--dark | --light] [--width 1440] [--height 810]\nSalida por defecto: ${DEFAULT_OUT}`;
const args = process.argv.slice(2);
const positionals = [];
let width = 1440;
let height = 810;

const size = (name, value) => {
  const n = Number(value);
  if (!Number.isInteger(n) || n <= 0) {
    console.error(`--${name} debe ser un entero mayor a 0, recibido "${value}"`);
    process.exit(1);
  }
  return n;
};

for (let i = 0; i < args.length; i++) {
  const arg = args[i];
  const match = /^--(width|height)(?:=(.*))?$/.exec(arg);
  if (match) {
    const value = match[2] ?? args[++i];
    if (value === undefined || value.startsWith("--")) {
      console.error(`--${match[1]} requiere un valor, por ejemplo --${match[1]} 1440`);
      process.exit(1);
    }
    if (match[1] === "width") width = size("width", value);
    else height = size("height", value);
  } else if (!arg.startsWith("--")) {
    positionals.push(arg);
  }
}

const [url, outArg, label] = positionals;
const out = outArg || DEFAULT_OUT;
const scheme = args.includes("--dark") ? "dark" : args.includes("--light") ? "light" : "no-preference";

if (!url) {
  console.error(usage);
  process.exit(1);
}

// Aceptar tanto rutas locales en disco como URLs con esquema válido
const onDisk = statSync(url, { throwIfNoEntry: false })?.isFile();
if (!onDisk && !/^[a-z][a-z\d+.-]*:/i.test(url)) {
  console.error(`"${url}" no es un archivo local ni una URL válida como https://example.com`);
  process.exit(1);
}
const target = onDisk ? pathToFileURL(resolve(url)).href : url;

async function browserKit() {
  for (const name of ["playwright", "playwright-core"]) {
    try {
      return await import(name);
    } catch {}
    try {
      return createRequire(join(process.cwd(), "package.json"))(name);
    } catch {}
  }
  console.error("Playwright no está instalado. Ejecuta `npm install -D playwright` seguido de `npx playwright install chromium`.");
  process.exit(1);
}

const chromeCandidates = [
  process.env.CHROME_PATH,
  "C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe",
  "C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe",
  "/Applications/Google Chrome.app/Contents/MacOS/Google Chrome",
  "/usr/bin/google-chrome",
  "/usr/bin/chromium",
];
const chrome = chromeCandidates.find((candidate) => candidate && existsSync(candidate));
const { chromium } = await browserKit();
const browser = await chromium.launch(chrome ? { executablePath: chrome } : {});

try {
  const page = await browser.newPage({ viewport: { width: Number(width), height: Number(height) }, colorScheme: scheme });
  await page.goto(target, { waitUntil: "networkidle" });
  await page.evaluate(() => document.fonts.ready);
  await page.waitForTimeout(600);
  await page.evaluate(async () => {
    const pause = (ms) => new Promise((done) => setTimeout(done, ms));
    const root = document.scrollingElement || document.documentElement;
    let last = root.scrollHeight;
    for (let step = 0; step < 30 && root.scrollTop < 20_000; step++) {
      window.scrollBy(0, window.innerHeight);
      await pause(150);
      const grown = root.scrollHeight;
      if (grown <= last && root.scrollTop + window.innerHeight >= grown) break;
      last = grown;
    }
    window.scrollTo(0, 0);
    const loaded = (image) =>
      new Promise((done) => {
        image.addEventListener("load", done, { once: true });
        image.addEventListener("error", done, { once: true });
      });
    const pending = [...document.images].filter((image) => !image.complete);
    await Promise.race([Promise.all(pending.map(loaded)), pause(5000)]);
  });

  // Leer hojas CSS file:// desde Node porque Chromium bloquea fetch/cssRules en orígenes opacos
  const fileStyles = {};
  try {
    const hrefs = await page.evaluate(() => [...document.styleSheets].map((sheet) => sheet.href).filter(Boolean));
    for (const href of hrefs) {
      if (!href.startsWith("file://")) continue;
      try {
        fileStyles[href] = readFileSync(fileURLToPath(href), "utf8");
      } catch {}
    }
  } catch {}

  const html = await page.evaluate(async ([passLabel, colorScheme, localStyles]) => {
    const LIMIT = 3_000_000;
    const absolute = (value, base = location.href) => {
      try {
        return new URL(value, base).href;
      } catch {
        return value;
      }
    };
    const inlined = new Map();
    const inline = async (href) => {
      if (!href || href.startsWith("data:")) return href;
      if (!inlined.has(href)) {
        inlined.set(
          href,
          fetch(href)
            .then((response) => (response.ok ? response.blob() : null))
            .then((blob) =>
              blob && blob.size < LIMIT
                ? new Promise((done) => {
                    const reader = new FileReader();
                    reader.onload = () => done(reader.result);
                    reader.readAsDataURL(blob);
                  })
                : href,
            )
            .catch(() => href),
        );
      }
      return inlined.get(href);
    };
    const urls = async (css, base) => {
      const found = [...css.matchAll(/url\((['"]?)(?!data:)([^)'"]+)\1\)/g)];
      let result = css;
      for (const [whole, , value] of found) {
        if (/^(#|%23)/.test(value.trim())) continue;
        const data = await inline(absolute(value.trim(), base));
        result = result.split(whole).join(`url("${data}")`);
      }
      return result;
    };

    const css = [];
    const unreadable = new Set();
    for (const sheet of document.styleSheets) {
      const owner = sheet.ownerNode;
      let text = "";
      let base = location.href;
      if (sheet.href) {
        base = sheet.href;
        text = await fetch(sheet.href).then((response) => (response.ok ? response.text() : "")).catch(() => "");
      } else if (owner && owner.textContent.trim()) {
        text = owner.textContent;
      }
      if (!text) {
        try {
          text = [...sheet.cssRules].map((rule) => rule.cssText).join("\n");
        } catch {}
      }
      if (!text && sheet.href && localStyles[sheet.href]) {
        text = localStyles[sheet.href];
      }
      if (!text && sheet.href) unreadable.add(sheet.href);
      const media = sheet.media && sheet.media.mediaText;
      css.push(media && media !== "all" ? `@media ${media} {\n${text}\n}` : text);
      css[css.length - 1] = await urls(css[css.length - 1], base);
    }

    const copy = document.documentElement.cloneNode(true);
    const images = document.querySelectorAll("img");
    copy.querySelectorAll("img").forEach((node, index) => {
      const selected = images[index].currentSrc;
      if (selected) node.setAttribute("src", selected);
    });
    copy.querySelectorAll("script, noscript, link[rel='preload'], link[rel='modulepreload'], style").forEach((node) => node.remove());
    copy.querySelectorAll("link[rel='stylesheet']").forEach((node) => {
      const href = absolute(node.getAttribute("href"));
      if (unreadable.has(href)) node.setAttribute("href", href);
      else node.remove();
    });
    copy.querySelectorAll("[srcset]").forEach((node) => node.removeAttribute("srcset"));
    copy.querySelectorAll("source").forEach((node) => node.remove());
    copy.querySelectorAll("[loading]").forEach((node) => node.removeAttribute("loading"));
    for (const node of copy.querySelectorAll("img[src], video[poster], image")) {
      const attr = node.tagName === "VIDEO" ? "poster" : node.tagName.toLowerCase() === "image" ? "href" : "src";
      const value = node.getAttribute(attr);
      if (value) node.setAttribute(attr, await inline(absolute(value)));
    }
    copy.querySelectorAll("a[href]").forEach((node) => node.setAttribute("href", absolute(node.getAttribute("href"))));
    for (const node of copy.querySelectorAll("[style*='url(']")) {
      node.setAttribute("style", await urls(node.getAttribute("style"), location.href));
    }

    const style = document.createElement("style");
    let text = css.join("\n");
    if (colorScheme === "dark" || colorScheme === "light") {
      const other = colorScheme === "dark" ? "light" : "dark";
      text = text
        .replace(new RegExp(`prefers-color-scheme\\s*:\\s*${colorScheme}`, "g"), "min-width: 0px")
        .replace(new RegExp(`prefers-color-scheme\\s*:\\s*${other}`, "g"), "max-width: 0px");
      const meta = document.createElement("meta");
      meta.name = "color-scheme";
      meta.content = colorScheme;
      copy.querySelector("head").prepend(meta);
    }
    style.textContent = text;
    copy.querySelector("head").appendChild(style);
    if (passLabel) {
      const meta = document.createElement("meta");
      meta.name = "unslop-pass";
      meta.content = passLabel;
      copy.querySelector("head").prepend(meta);
    }
    return "<!doctype html>\n" + copy.outerHTML;
  }, [label ?? "", scheme, fileStyles]);

  const outPath = resolve(out);
  mkdirSync(dirname(outPath), { recursive: true });
  writeFileSync(outPath, html);
  await page.evaluate(() => window.scrollTo(0, 0));
  await page.screenshot({ path: outPath.replace(/\.html?$/i, "") + ".live.png" });
  console.log(`Guardado ${outPath}${label ? ` (${label})` : ""}`);
} finally {
  await browser.close();
}
