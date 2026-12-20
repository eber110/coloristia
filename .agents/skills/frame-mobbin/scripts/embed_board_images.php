<?php

declare(strict_types=1);

/**
 * Incrusta las imágenes locales referenciadas en el bloque JSON #board-data de un
 * tablero HTML de frame-mobbin como data URIs en base64 para que el tablero sea
 * 100% autocontenido.
 *
 * Uso:
 *   php embed_board_images.php <ruta/al/tablero.html>
 *
 * Funciona con board.html, variations.html y reference-board.html.
 * Solo procesa los campos JSON "image", "before" y "after" cuando contienen rutas
 * locales relativas dentro de la carpeta del tablero. Bloquea cualquier intento de
 * path traversal fuera de esa carpeta y es idempotente frente a data: y http(s)://.
 */

const FRAME_MOBBIN_IMAGE_TYPES = [
  "png"  => "image/png",
  "jpg"  => "image/jpeg",
  "jpeg" => "image/jpeg",
  "webp" => "image/webp",
  "gif"  => "image/gif",
  "avif" => "image/avif",
  "svg"  => "image/svg+xml",
];

const FRAME_MOBBIN_IMAGE_FIELDS = ["image", "before", "after"];

/**
 * Normaliza separadores de ruta y elimina barras finales redundantes.
 *
 * @param string $path Ruta del sistema de archivos.
 * @return string
 */
function frameMobbinNormalizePath(string $path): string
{
  $normalized = str_replace("\\", "/", $path);
  return rtrim($normalized, "/");
}

/**
 * Verifica si una cadena representa una ruta absoluta (POSIX o Windows).
 *
 * @param string $path Ruta candidata.
 * @return bool
 */
function frameMobbinIsAbsolutePath(string $path): bool
{
  if ($path === "") {
    return false;
  }
  if ($path[0] === "/" || $path[0] === "\\") {
    return true;
  }
  return preg_match("/^[A-Za-z]:[\\/\\\\]/", $path) === 1;
}

/**
 * Recorre recursivamente la estructura JSON e incrusta las rutas de imagen válidas.
 *
 * @param mixed                $value    Valor JSON actual.
 * @param string               $baseDir  Directorio real absoluto del tablero.
 * @param array<int, string>   $embedded Acumulador de rutas incrustadas.
 * @param array<int, string>   $failed   Acumulador de errores detectados.
 * @param string|null          $field    Clave padre actual en el objeto JSON.
 * @return mixed
 */
function frameMobbinEmbedNode(
  mixed $value,
  string $baseDir,
  array &$embedded,
  array &$failed,
  ?string $field = null
): mixed {
  if (is_array($value)) {
    $result = [];
    $isList = array_is_list($value);
    foreach ($value as $key => $item) {
      $childField = $isList ? $field : (string)$key;
      $result[$key] = frameMobbinEmbedNode($item, $baseDir, $embedded, $failed, $childField);
    }
    return $result;
  }

  if (!is_string($value) || $field === null || !in_array($field, FRAME_MOBBIN_IMAGE_FIELDS, true)) {
    return $value;
  }

  $trimmed = trim($value);
  if ($trimmed === "" || preg_match("/^(data:|https?:\\/\\/)/i", $trimmed) === 1) {
    return $value;
  }

  if (str_contains($trimmed, "\0")) {
    $failed[] = "Ruta inválida (byte nulo): {$trimmed}";
    return $value;
  }

  if (frameMobbinIsAbsolutePath($trimmed)) {
    $failed[] = "Ruta fuera del directorio del tablero (ruta absoluta bloqueada): {$trimmed}";
    return $value;
  }

  $ext = strtolower(pathinfo($trimmed, PATHINFO_EXTENSION));
  if (!isset(FRAME_MOBBIN_IMAGE_TYPES[$ext])) {
    $failed[] = "Tipo de imagen no soportado: {$trimmed}";
    return $value;
  }

  $candidate = $baseDir . DIRECTORY_SEPARATOR . str_replace(["/", "\\"], DIRECTORY_SEPARATOR, $trimmed);
  $resolved = realpath($candidate);
  if ($resolved === false || !is_file($resolved)) {
    $failed[] = "Imagen no encontrada: {$trimmed}";
    return $value;
  }

  $normBase = frameMobbinNormalizePath($baseDir);
  $normResolved = frameMobbinNormalizePath($resolved);
  $baseCompare = DIRECTORY_SEPARATOR === "\\" ? strtolower($normBase) : $normBase;
  $resolvedCompare = DIRECTORY_SEPARATOR === "\\" ? strtolower($normResolved) : $normResolved;

  if ($resolvedCompare !== $baseCompare && !str_starts_with($resolvedCompare, $baseCompare . "/")) {
    $failed[] = "Ruta fuera del directorio del tablero (path traversal bloqueado): {$trimmed}";
    return $value;
  }

  $bytes = file_get_contents($resolved);
  if ($bytes === false) {
    $failed[] = "No se pudo leer la imagen: {$trimmed}";
    return $value;
  }

  $embedded[] = $trimmed;
  $mime = FRAME_MOBBIN_IMAGE_TYPES[$ext];
  return "data:{$mime};base64," . base64_encode($bytes);
}

/**
 * Procesa un archivo HTML de tablero e incrusta sus imágenes en el lugar.
 *
 * @param string $boardPath Ruta del tablero HTML.
 * @return array{ok: bool, embedded: int, sizeKb: float, message: string, errors: array<int, string>}
 */
function frameMobbinEmbedBoardFile(string $boardPath): array
{
  $resolvedBoard = realpath($boardPath);
  if ($resolvedBoard === false || !is_file($resolvedBoard)) {
    return [
      "ok"       => false,
      "embedded" => 0,
      "sizeKb"   => 0.0,
      "message"  => "No existe el tablero HTML: {$boardPath}",
      "errors"   => ["Archivo inexistente: {$boardPath}"],
    ];
  }

  $html = file_get_contents($resolvedBoard);
  if ($html === false) {
    return [
      "ok"       => false,
      "embedded" => 0,
      "sizeKb"   => 0.0,
      "message"  => "No se pudo leer el tablero HTML: {$resolvedBoard}",
      "errors"   => ["Error de lectura"],
    ];
  }

  $pattern = "/(<script\\s+type=\"application\\/json\"\\s+id=\"board-data\">)(.*?)(<\\/script>)/s";
  if (preg_match($pattern, $html, $match, PREG_OFFSET_CAPTURE) !== 1) {
    return [
      "ok"       => false,
      "embedded" => 0,
      "sizeKb"   => 0.0,
      "message"  => "{$resolvedBoard}: no contiene bloque #board-data",
      "errors"   => ["Bloque #board-data ausente"],
    ];
  }

  $jsonRaw = $match[2][0];
  $jsonOffset = (int)$match[2][1];
  $jsonLen = strlen($jsonRaw);

  try {
    $data = json_decode($jsonRaw, true, 512, JSON_THROW_ON_ERROR);
  } catch (JsonException $e) {
    return [
      "ok"       => false,
      "embedded" => 0,
      "sizeKb"   => 0.0,
      "message"  => "JSON inválido en #board-data: " . $e->getMessage(),
      "errors"   => [$e->getMessage()],
    ];
  }

  $baseDir = realpath(dirname($resolvedBoard));
  if ($baseDir === false) {
    return [
      "ok"       => false,
      "embedded" => 0,
      "sizeKb"   => 0.0,
      "message"  => "No se pudo resolver la carpeta base del tablero.",
      "errors"   => ["Carpeta base inválida"],
    ];
  }

  $embedded = [];
  $failed = [];
  $updated = frameMobbinEmbedNode($data, $baseDir, $embedded, $failed);

  if ($failed !== []) {
    return [
      "ok"       => false,
      "embedded" => 0,
      "sizeKb"   => 0.0,
      "message"  => "Tablero sin cambios:\n  " . implode("\n  ", $failed),
      "errors"   => $failed,
    ];
  }

  try {
    $payload = json_encode($updated, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
  } catch (JsonException $e) {
    return [
      "ok"       => false,
      "embedded" => 0,
      "sizeKb"   => 0.0,
      "message"  => "No se pudo serializar #board-data: " . $e->getMessage(),
      "errors"   => [$e->getMessage()],
    ];
  }

  // Escapar "</" para evitar cierre prematuro de la etiqueta script.
  $payload = str_replace("</", "<\\/", $payload);
  $newHtml = substr($html, 0, $jsonOffset) . "\n" . $payload . "\n    " . substr($html, $jsonOffset + $jsonLen);

  if (file_put_contents($resolvedBoard, $newHtml) === false) {
    return [
      "ok"       => false,
      "embedded" => 0,
      "sizeKb"   => 0.0,
      "message"  => "No se pudo escribir el tablero actualizado: {$resolvedBoard}",
      "errors"   => ["Error de escritura"],
    ];
  }

  clearstatcache(true, $resolvedBoard);
  $sizeKb = round(((float)filesize($resolvedBoard)) / 1024.0, 1);
  $name = basename($resolvedBoard);
  $count = count($embedded);

  return [
    "ok"       => true,
    "embedded" => $count,
    "sizeKb"   => $sizeKb,
    "message"  => "Se incrustaron {$count} imagen(es) en {$name} ({$sizeKb} KB)",
    "errors"   => [],
  ];
}

if (PHP_SAPI === "cli" && isset($_SERVER["SCRIPT_FILENAME"]) && realpath($_SERVER["SCRIPT_FILENAME"]) === __FILE__) {
  if ($argc !== 2) {
    fwrite(STDERR, "Uso: php embed_board_images.php <tablero.html>\n");
    exit(1);
  }

  $res = frameMobbinEmbedBoardFile((string)$argv[1]);
  if (!$res["ok"]) {
    fwrite(STDERR, $res["message"] . "\n");
    exit(1);
  }

  fwrite(STDOUT, $res["message"] . "\n");
  exit(0);
}
