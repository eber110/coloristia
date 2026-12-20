/**
 * Utilidades seguras de resolución de rutas y tipos MIME para el servidor local de Story Video.
 *
 * Basado y adaptado de unslop por Damir Sokolovsky (@heydamir, https://x.com/heydamir),
 * licencia CC BY 4.0. Mantener esta atribución en copias y adaptaciones.
 */
import { existsSync, realpathSync, statSync } from "node:fs";
import { extname, isAbsolute, join, normalize, relative, sep } from "node:path";

/**
 * Decodifica la ruta de una petición HTTP o devuelve null ante secuencias inválidas.
 *
 * @param {string} url URL solicitada al servidor local.
 * @returns {string|null}
 */
export function decodeStoryPath(url) {
  try {
    return decodeURIComponent(new URL(url, "http://local").pathname);
  } catch {
    return null;
  }
}

/**
 * Resuelve de forma segura un archivo dentro de root, bloqueando traversal y symlinks externos.
 *
 * @param {string} root Directorio raíz permitido.
 * @param {string} requestPath Ruta decodificada solicitada.
 * @returns {string|null}
 */
export function resolveStoryFile(root, requestPath) {
  const cleanPath = requestPath.replace(/\\/g, "/").replace(/^\/__story\//, "/");
  const target = normalize(join(root, cleanPath));
  if (!existsSync(target)) return null;
  let realRoot;
  let realTarget;
  try {
    realRoot = realpathSync(root);
    realTarget = realpathSync(target);
  } catch {
    return null;
  }
  const rel = relative(realRoot, realTarget);
  if (rel === "" || rel === ".." || rel.startsWith(`..${sep}`) || isAbsolute(rel)) return null;
  if (!statSync(realTarget).isFile()) return null;
  return realTarget;
}

const types = {
  ".html": "text/html",
  ".css": "text/css",
  ".js": "text/javascript",
  ".mjs": "text/javascript",
  ".json": "application/json",
  ".png": "image/png",
  ".jpg": "image/jpeg",
  ".jpeg": "image/jpeg",
  ".webp": "image/webp",
  ".avif": "image/avif",
  ".svg": "image/svg+xml",
  ".woff2": "font/woff2",
  ".woff": "font/woff",
  ".mp4": "video/mp4",
};

/**
 * Devuelve el encabezado Content-Type adecuado para servir módulos y activos locales.
 *
 * @param {string} file Ruta del archivo.
 * @returns {string}
 */
export function contentType(file) {
  return types[extname(file).toLowerCase()] ?? "application/octet-stream";
}
