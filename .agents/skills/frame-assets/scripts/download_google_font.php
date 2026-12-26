<?php

/**
 * Descargador e instalador portable de fuentes desde Google Fonts para Eber Framework.
 *
 * Descarga archivos `.woff2` oficiales desde `fonts.googleapis.com` / `fonts.gstatic.com`
 * (soportando Variable Fonts y pesos estáticos) y, con `--install`, los registra en el
 * proyecto derivado mediante `Base/ScriptComposer/InstallFont.php` en modo no interactivo.
 *
 * Uso:
 *   php .agents/skills/frame-assets/scripts/download_google_font.php "Playfair Display" --weights=400..800 --install --yes
 *   php .agents/skills/frame-assets/scripts/download_google_font.php "UnifrakturMaguntia" --weights=400 --class=fontDisplay --install --no-min
 */

declare(strict_types=1);

if (!function_exists('frameGoogleFontBuildUrl')) {
  /**
   * Construye la URL oficial de Google Fonts CSS2 para una familia y pesos dados.
   *
   * @param string $family  Nombre de la familia (ej. "Playfair Display", "Inter").
   * @param string $weights Pesos separados por coma o rango variable (ej. "400,600,700" o "400..800").
   * @param bool   $italic  Si true incluye eje `ital` junto a `wght`.
   * @return string URL HTTPS lista para solicitar a fonts.googleapis.com.
   */
  function frameGoogleFontBuildUrl(string $family, string $weights = '400,500,600,700', bool $italic = false): string
  {
    $cleanFamily = trim(preg_replace('/\s+/', ' ', $family) ?? '');
    if ($cleanFamily === '') {
      throw new InvalidArgumentException('El nombre de la familia de Google Fonts no puede estar vacío.');
    }

    $encodedFamily = str_replace('%20', '+', rawurlencode($cleanFamily));
    $cleanWeights = trim($weights);

    if ($cleanWeights === '') {
      return "https://fonts.googleapis.com/css2?family={$encodedFamily}&display=swap";
    }

    // Rango de Variable Font (ej. "100..900" o "400..700")
    if (preg_match('/^(\d{3})\.\.(\d{3})$/', $cleanWeights, $m)) {
      $range = $m[1] . '..' . $m[2];
      if ($italic) {
        return "https://fonts.googleapis.com/css2?family={$encodedFamily}:ital,wght@0,{$range};1,{$range}&display=swap";
      }
      return "https://fonts.googleapis.com/css2?family={$encodedFamily}:wght@{$range}&display=swap";
    }

    // Lista de pesos discretos (ej. "400,600,700")
    $parts = array_values(array_unique(array_filter(
      array_map(static fn (string $w): string => preg_replace('/\D/', '', $w) ?? '', explode(',', $cleanWeights)),
      static fn (string $w): bool => $w !== '' && (int)$w >= 100 && (int)$w <= 900
    )));
    sort($parts, SORT_NUMERIC);

    if (empty($parts)) {
      return "https://fonts.googleapis.com/css2?family={$encodedFamily}&display=swap";
    }

    if ($italic) {
      $tuples = [];
      foreach ($parts as $w) {
        $tuples[] = "0,{$w}";
      }
      foreach ($parts as $w) {
        $tuples[] = "1,{$w}";
      }
      return "https://fonts.googleapis.com/css2?family={$encodedFamily}:ital,wght@" . implode(';', $tuples) . "&display=swap";
    }

    return "https://fonts.googleapis.com/css2?family={$encodedFamily}:wght@" . implode(';', $parts) . "&display=swap";
  }
}

if (!function_exists('frameGoogleFontParseCss')) {
  /**
   * Extrae los bloques `@font-face` de una hoja CSS2 de Google Fonts filtrando por subset.
   *
   * @param string $css    Contenido CSS devuelto por fonts.googleapis.com.
   * @param string $subset Subset deseado (`latin`, `latin-ext`, `all` o lista separada por comas).
   * @return array<int, array{subset: string, family: string, style: string, weight: string, url: string, isVariable: bool}>
   */
  function frameGoogleFontParseCss(string $css, string $subset = 'latin'): array
  {
    $allowedSubsets = strtolower(trim($subset)) === 'all'
      ? []
      : array_values(array_filter(array_map(
        static fn (string $s): string => strtolower(trim($s)),
        explode(',', $subset)
      )));

    $faces = [];
    $pattern = '/(?:\/\*\s*([a-z0-9_-]+)\s*\*\/\s*)?@font-face\s*\{([^}]+)\}/i';
    if (!preg_match_all($pattern, $css, $matches, PREG_SET_ORDER)) {
      return [];
    }

    foreach ($matches as $m) {
      $blockSubset = strtolower(trim((string)($m[1] ?? '')));
      $body = (string)$m[2];

      if (!empty($allowedSubsets) && $blockSubset !== '' && !in_array($blockSubset, $allowedSubsets, true)) {
        continue;
      }

      if (!preg_match('/url\((["\']?)(https:\/\/fonts\.gstatic\.com\/[^"\')\s]+\.woff2)\1\)/i', $body, $um)) {
        continue;
      }

      $family = '';
      if (preg_match('/font-family:\s*["\']?([^;"\']+)["\']?\s*;/i', $body, $fm)) {
        $family = trim($fm[1]);
      }

      $style = 'normal';
      if (preg_match('/font-style:\s*([a-z]+)\s*;/i', $body, $sm)) {
        $style = strtolower(trim($sm[1]));
      }

      $weight = '400';
      if (preg_match('/font-weight:\s*([0-9]+(?:\s+[0-9]+)?)\s*;/i', $body, $wm)) {
        $weight = trim(preg_replace('/\s+/', ' ', $wm[1]) ?? '400');
      }

      $faces[] = [
        'subset' => $blockSubset !== '' ? $blockSubset : 'default',
        'family' => $family,
        'style' => $style,
        'weight' => $weight,
        'url' => $um[2],
        'isVariable' => str_contains($weight, ' '),
      ];
    }

    return $faces;
  }
}

if (!function_exists('frameGoogleFontIsFrameworkRepo')) {
  /**
   * Comprueba si el directorio corresponde al repositorio `eber/framework`.
   */
  function frameGoogleFontIsFrameworkRepo(string $basePath): bool
  {
    $composerFile = rtrim(str_replace('\\', '/', $basePath), '/') . '/composer.json';
    if (!is_file($composerFile)) {
      return false;
    }
    $data = json_decode((string)@file_get_contents($composerFile), true);
    return is_array($data) && (($data['name'] ?? '') === 'eber/framework');
  }
}

if (!function_exists('frameGoogleFontHttpGet')) {
  /**
   * Descarga un recurso HTTPS desde un dominio oficial de Google Fonts usando cURL o stream seguro.
   *
   * @param string              $url            URL HTTPS destino.
   * @param array<int, string>  $allowedHosts   Lista blanca estricta de hosts.
   * @param string              $userAgent      User-Agent (Chrome moderno fuerza WOFF2 en Google Fonts).
   * @return array{ok: bool, status: int, body: string, error: string}
   */
  function frameGoogleFontHttpGet(string $url, array $allowedHosts, string $userAgent): array
  {
    $parsed = parse_url($url);
    $scheme = strtolower((string)($parsed['scheme'] ?? ''));
    $host = strtolower((string)($parsed['host'] ?? ''));

    if ($scheme !== 'https' || !in_array($host, $allowedHosts, true)) {
      return ['ok' => false, 'status' => 0, 'body' => '', 'error' => "Host o esquema no permitido: {$url}"];
    }

    if (function_exists('curl_init')) {
      $ch = curl_init($url);
      curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_USERAGENT => $userAgent,
      ]);
      $body = curl_exec($ch);
      $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
      $err = (string)curl_error($ch);
      curl_close($ch);

      if ($body === false || $status < 200 || $status >= 300) {
        return ['ok' => false, 'status' => $status, 'body' => '', 'error' => $err !== '' ? $err : "HTTP {$status}"];
      }
      return ['ok' => true, 'status' => $status, 'body' => (string)$body, 'error' => ''];
    }

    $ctx = stream_context_create([
      'http' => [
        'method' => 'GET',
        'timeout' => 20,
        'header' => "User-Agent: {$userAgent}\r\n",
        'ignore_errors' => true,
        'follow_location' => 0,
      ],
      'ssl' => [
        'verify_peer' => true,
        'verify_peer_name' => true,
      ],
    ]);
    $body = @file_get_contents($url, false, $ctx);
    if ($body === false) {
      return ['ok' => false, 'status' => 0, 'body' => '', 'error' => 'No se pudo descargar la URL vía stream HTTPS.'];
    }

    return ['ok' => true, 'status' => 200, 'body' => (string)$body, 'error' => ''];
  }
}

// Solo ejecutar flujo CLI cuando se invoca directamente (permite require_once en tests unitarios)
if (PHP_SAPI === 'cli' && isset($argv[0]) && realpath($argv[0]) === __FILE__) {
  $args = array_slice($argv, 1);
  $opts = [
    'family' => '',
    'weights' => '400,500,600,700',
    'subset' => 'latin',
    'class' => '',
    'dest' => '',
    'base-path' => getcwd() ?: '.',
    'italic' => false,
    'install' => false,
    'no-min' => false,
    'dry-run' => false,
    'json' => false,
    'help' => false,
  ];

  foreach ($args as $arg) {
    if ($arg === '--help' || $arg === '-h') {
      $opts['help'] = true;
    } elseif ($arg === '--italic') {
      $opts['italic'] = true;
    } elseif ($arg === '--install') {
      $opts['install'] = true;
    } elseif ($arg === '--no-min') {
      $opts['no-min'] = true;
    } elseif ($arg === '--dry-run') {
      $opts['dry-run'] = true;
    } elseif ($arg === '--json') {
      $opts['json'] = true;
    } elseif (str_starts_with($arg, '--weights=')) {
      $opts['weights'] = substr($arg, 10);
    } elseif (str_starts_with($arg, '--subset=')) {
      $opts['subset'] = substr($arg, 9);
    } elseif (str_starts_with($arg, '--class=')) {
      $opts['class'] = substr($arg, 8);
    } elseif (str_starts_with($arg, '--dest=')) {
      $opts['dest'] = substr($arg, 7);
    } elseif (str_starts_with($arg, '--base-path=')) {
      $opts['base-path'] = substr($arg, 12);
    } elseif (!str_starts_with($arg, '-') && $opts['family'] === '') {
      $opts['family'] = $arg;
    }
  }

  if ($opts['help'] || $opts['family'] === '') {
    echo "Uso: php download_google_font.php \"<Familia>\" [opciones]\n";
    echo "  --weights=400..800|400,600,700  Pesos estáticos o rango de Variable Font (default: 400,500,600,700)\n";
    echo "  --subset=latin|latin-ext|all    Subset Unicode a descargar (default: latin)\n";
    echo "  --italic                        Incluir variante cursiva\n";
    echo "  --class=<claseCss>              Clase CSS para InstallFont.php\n";
    echo "  --dest=<directorio>             Directorio donde guardar los .woff2 descargados\n";
    echo "  --install                       Instala los .woff2 en el proyecto vía InstallFont.php --yes\n";
    echo "  --no-min                        Pasa --no-min a InstallFont.php (útil al instalar varias fuentes)\n";
    echo "  --dry-run                       Solo consulta la CSS2 de Google Fonts y lista los archivos sin descargar\n";
    echo "  --json                          Salida estructurada en JSON\n";
    exit($opts['help'] ? 0 : 1);
  }

  $basePath = rtrim(str_replace('\\', '/', $opts['base-path']), '/');
  if ($opts['install'] && frameGoogleFontIsFrameworkRepo($basePath)) {
    fwrite(STDERR, "❌ Bloqueado: no se permite --install dentro del repositorio eber/framework (regla Cero /App).\n");
    exit(1);
  }

  $cssUrl = frameGoogleFontBuildUrl($opts['family'], $opts['weights'], $opts['italic']);
  $woff2Ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36';

  $cssRes = frameGoogleFontHttpGet($cssUrl, ['fonts.googleapis.com'], $woff2Ua);
  if (!$cssRes['ok']) {
    fwrite(STDERR, "❌ Error consultando Google Fonts ({$cssUrl}): {$cssRes['error']}\n");
    exit(1);
  }

  $faces = frameGoogleFontParseCss($cssRes['body'], $opts['subset']);
  if (empty($faces)) {
    fwrite(STDERR, "❌ No se encontraron archivos .woff2 para '{$opts['family']}' (subset: {$opts['subset']}). Verifica el nombre exacto en Google Fonts.\n");
    exit(1);
  }

  if ($opts['dry-run']) {
    if ($opts['json']) {
      echo json_encode(['ok' => true, 'cssUrl' => $cssUrl, 'faces' => $faces], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    } else {
      echo "URL CSS2: {$cssUrl}\n";
      foreach ($faces as $f) {
        echo " - {$f['family']} [{$f['style']} {$f['weight']}] ({$f['subset']}) -> {$f['url']}\n";
      }
    }
    exit(0);
  }

  $cleanupTemp = false;
  $targetDir = $opts['dest'] !== ''
    ? rtrim(str_replace('\\', '/', $opts['dest']), '/')
    : rtrim(str_replace('\\', '/', sys_get_temp_dir()), '/') . '/frame_gfonts_' . bin2hex(random_bytes(4));

  if ($opts['dest'] === '' && $opts['install']) {
    $cleanupTemp = true;
  }

  if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true)) {
    fwrite(STDERR, "❌ No se pudo crear el directorio destino: {$targetDir}\n");
    exit(1);
  }

  $slugFamily = preg_replace('/[^a-zA-Z0-9]+/', '', ucwords($opts['family'])) ?: 'GoogleFont';
  $downloaded = [];
  $seenUrls = [];

  foreach ($faces as $face) {
    if (isset($seenUrls[$face['url']])) {
      continue;
    }
    $seenUrls[$face['url']] = true;

    $weightTag = $face['isVariable'] ? 'Variable' : str_replace(' ', '-', $face['weight']);
    $styleTag = $face['style'] === 'italic' ? '-Italic' : '';
    $subsetTag = ($opts['subset'] !== 'latin' && $face['subset'] !== 'default') ? '-' . $face['subset'] : '';
    $fileName = "{$slugFamily}-{$weightTag}{$styleTag}{$subsetTag}.woff2";
    $filePath = $targetDir . '/' . $fileName;

    $binRes = frameGoogleFontHttpGet($face['url'], ['fonts.gstatic.com'], $woff2Ua);
    if (!$binRes['ok'] || strlen($binRes['body']) < 64) {
      fwrite(STDERR, "⚠️  Error descargando {$face['url']}: {$binRes['error']}\n");
      continue;
    }

    file_put_contents($filePath, $binRes['body']);
    $downloaded[] = [
      'file' => $filePath,
      'family' => $face['family'] !== '' ? $face['family'] : $opts['family'],
      'weight' => $face['isVariable'] ? '100 900' : $face['weight'],
      'style' => $face['style'],
      'subset' => $face['subset'],
      'bytes' => strlen($binRes['body']),
      'installed' => false,
    ];
  }

  if (empty($downloaded)) {
    fwrite(STDERR, "❌ No se pudo descargar ningún archivo .woff2.\n");
    exit(1);
  }

  // Instalar mediante InstallFont.php en modo no interactivo si se solicitó --install
  if ($opts['install']) {
    $installerCandidates = [
      $basePath . '/vendor/eber/framework/Base/ScriptComposer/InstallFont.php',
      dirname(__DIR__, 4) . '/Base/ScriptComposer/InstallFont.php',
    ];
    $installerPath = '';
    foreach ($installerCandidates as $cand) {
      if (is_file($cand)) {
        $installerPath = $cand;
        break;
      }
    }

    if ($installerPath === '') {
      fwrite(STDERR, "❌ No se encontró InstallFont.php para completar --install.\n");
      exit(1);
    }

    $phpBin = defined('PHP_BINARY') && PHP_BINARY !== '' ? PHP_BINARY : 'php';
    $total = count($downloaded);
    foreach ($downloaded as $idx => &$item) {
      $isLast = ($idx === $total - 1);
      $cmdParts = [
        escapeshellarg($phpBin),
        escapeshellarg($installerPath),
        escapeshellarg('--file=' . $item['file']),
        escapeshellarg('--family=' . $item['family']),
        escapeshellarg('--yes'),
      ];
      if (!str_contains($item['weight'], ' ')) {
        $cmdParts[] = escapeshellarg('--weight=' . $item['weight']);
      }
      if ($opts['class'] !== '') {
        $cmdParts[] = escapeshellarg('--class=' . $opts['class']);
      }
      if ($opts['no-min'] || !$isLast) {
        $cmdParts[] = '--no-min';
      }

      $prevCwd = getcwd();
      chdir($basePath);
      $out = [];
      $code = 0;
      exec(implode(' ', $cmdParts) . ' 2>&1', $out, $code);
      if ($prevCwd !== false) {
        chdir($prevCwd);
      }

      $item['installed'] = ($code === 0);
      if (!$opts['json']) {
        echo implode("\n", $out) . "\n";
      }
    }
    unset($item);

    if ($cleanupTemp) {
      foreach ($downloaded as $item) {
        @unlink($item['file']);
      }
      @rmdir($targetDir);
    }
  }

  if ($opts['json']) {
    echo json_encode([
      'ok' => true,
      'family' => $opts['family'],
      'cssUrl' => $cssUrl,
      'files' => $downloaded,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
  } elseif (!$opts['install']) {
    echo "✅ Descargados " . count($downloaded) . " archivo(s) .woff2 en {$targetDir}:\n";
    foreach ($downloaded as $item) {
      echo " - {$item['file']} ({$item['bytes']} bytes, peso {$item['weight']})\n";
    }
  }
}
