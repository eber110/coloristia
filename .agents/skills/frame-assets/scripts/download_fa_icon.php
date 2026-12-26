<?php

/**
 * Descargador y sanitizador portable de iconos SVG de FontAwesome Free para Eber Framework.
 *
 * Descarga SVGs oficiales desde `FortAwesome/Font-Awesome` (licencia Free), elimina
 * comentarios/metadatos y elementos inseguros, asegura `viewBox` y `fill="currentColor"`
 * y los guarda en `App/Rsc/Ico/Custom/<nombre>.svg` para usarlos con `svg('Custom/<nombre>', 'x18 color2')`.
 *
 * Uso:
 *   php .agents/skills/frame-assets/scripts/download_fa_icon.php feather-pointed newspaper --style=solid
 *   php .agents/skills/frame-assets/scripts/download_fa_icon.php bookmark --style=regular --as=marcador
 */

declare(strict_types=1);

if (!function_exists('frameFaBuildUrl')) {
  /**
   * Construye la URL oficial raw de FontAwesome Free (6.x) para un icono y estilo válidos.
   *
   * @param string $icon  Nombre kebab-case del icono (ej. "feather-pointed", "newspaper").
   * @param string $style Estilo FontAwesome Free: `solid`, `regular` o `brands`.
   * @return string URL HTTPS oficial.
   */
  function frameFaBuildUrl(string $icon, string $style = 'solid'): string
  {
    $cleanIcon = strtolower(trim($icon));
    $cleanStyle = strtolower(trim($style));

    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $cleanIcon)) {
      throw new InvalidArgumentException("Nombre de icono inválido (use kebab-case ASCII): '{$icon}'");
    }

    $allowedStyles = ['solid', 'regular', 'brands'];
    if (!in_array($cleanStyle, $allowedStyles, true)) {
      throw new InvalidArgumentException("Estilo FontAwesome inválido: '{$style}'. Use: solid, regular o brands.");
    }

    return "https://raw.githubusercontent.com/FortAwesome/Font-Awesome/6.x/svgs/{$cleanStyle}/{$cleanIcon}.svg";
  }
}

if (!function_exists('frameFaSanitizeSvg')) {
  /**
   * Sanitiza y normaliza un SVG de FontAwesome para compatibilidad total con `svg()` en Eber Framework.
   *
   * - Rechaza XML inválido o sin nodo `<svg>` / `viewBox`.
   * - Elimina comentarios, `<script>`, `<style>`, `<foreignObject>` y atributos `on*`.
   * - Normaliza `fill="currentColor"` en el `<svg>` raíz para heredar `color1..N` y `[data-theme="dark"]`.
   *
   * @param string $rawSvg Contenido XML crudo del archivo `.svg`.
   * @return string SVG limpio y seguro listo para guardar en `App/Rsc/Ico/Custom/`.
   */
  function frameFaSanitizeSvg(string $rawSvg): string
  {
    $trimmed = trim($rawSvg);
    if ($trimmed === '') {
      throw new RuntimeException('El archivo SVG descargado está vacío.');
    }

    libxml_use_internal_errors(true);
    $dom = new DOMDocument('1.0', 'UTF-8');
    $loaded = $dom->loadXML($trimmed, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    libxml_clear_errors();

    if (!$loaded) {
      throw new RuntimeException('El contenido descargado no es un documento XML/SVG válido.');
    }

    $svg = $dom->getElementsByTagName('svg')->item(0);
    if (!$svg instanceof DOMElement) {
      throw new RuntimeException('El documento XML no contiene un elemento raíz <svg>.');
    }

    $viewBox = trim((string)$svg->getAttribute('viewBox'));
    if ($viewBox === '' || !preg_match('/^-?\d+(?:\.\d+)?(?:\s+-?\d+(?:\.\d+)?){3}$/', $viewBox)) {
      throw new RuntimeException('El SVG carece de un atributo viewBox numérico válido.');
    }

    $allowedTags = ['g', 'path', 'circle', 'rect', 'line', 'polyline', 'polygon', 'ellipse'];
    $allowedAttrs = [
      'd', 'cx', 'cy', 'r', 'rx', 'ry', 'x', 'y', 'x1', 'y1', 'x2', 'y2',
      'width', 'height', 'points', 'transform', 'fill', 'fill-rule', 'fill-opacity',
      'clip-rule', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'opacity',
    ];

    $serializeNode = static function (DOMElement $node) use (&$serializeNode, $allowedTags, $allowedAttrs): string {
      $tag = strtolower($node->localName ?: $node->nodeName);
      if (!in_array($tag, $allowedTags, true)) {
        return '';
      }

      $attrs = '';
      if ($node->hasAttributes()) {
        foreach ($node->attributes as $attr) {
          $name = strtolower($attr->nodeName);
          if (str_starts_with($name, 'on') || !in_array($name, $allowedAttrs, true)) {
            continue;
          }
          $val = trim((string)$attr->nodeValue);
          if ($name === 'fill' && $val !== 'none') {
            $val = 'currentColor';
          }
          $attrs .= ' ' . $name . '="' . htmlspecialchars($val, ENT_QUOTES, 'UTF-8') . '"';
        }
      }

      $children = '';
      foreach ($node->childNodes as $child) {
        if ($child instanceof DOMElement) {
          $children .= $serializeNode($child);
        }
      }

      return $children === ''
        ? "<{$tag}{$attrs}/>"
        : "<{$tag}{$attrs}>{$children}</{$tag}>";
    };

    $inner = '';
    foreach ($svg->childNodes as $child) {
      if ($child instanceof DOMElement) {
        $inner .= $serializeNode($child);
      }
    }

    if ($inner === '') {
      throw new RuntimeException('El SVG no contiene elementos vectoriales seguros después de sanitizar.');
    }

    $safeViewBox = htmlspecialchars($viewBox, ENT_QUOTES, 'UTF-8');
    return "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"{$safeViewBox}\" fill=\"currentColor\">{$inner}</svg>\n";
  }
}

if (!function_exists('frameFaIsFrameworkRepo')) {
  /**
   * Comprueba si el directorio corresponde al repositorio `eber/framework`.
   */
  function frameFaIsFrameworkRepo(string $basePath): bool
  {
    $composerFile = rtrim(str_replace('\\', '/', $basePath), '/') . '/composer.json';
    if (!is_file($composerFile)) {
      return false;
    }
    $data = json_decode((string)@file_get_contents($composerFile), true);
    return is_array($data) && (($data['name'] ?? '') === 'eber/framework');
  }
}

if (!function_exists('frameFaHttpGet')) {
  /**
   * Descarga un archivo SVG oficial desde raw.githubusercontent.com con validación TLS estricta.
   *
   * @return array{ok: bool, status: int, body: string, error: string}
   */
  function frameFaHttpGet(string $url): array
  {
    $parsed = parse_url($url);
    $scheme = strtolower((string)($parsed['scheme'] ?? ''));
    $host = strtolower((string)($parsed['host'] ?? ''));

    if ($scheme !== 'https' || $host !== 'raw.githubusercontent.com') {
      return ['ok' => false, 'status' => 0, 'body' => '', 'error' => "URL fuera de lista blanca: {$url}"];
    }

    if (function_exists('curl_init')) {
      $ch = curl_init($url);
      curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_USERAGENT => 'EberFramework-IconFetcher/1.0',
      ]);
      $body = curl_exec($ch);
      $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
      $err = (string)curl_error($ch);
      curl_close($ch);

      if ($body === false || $status !== 200) {
        return ['ok' => false, 'status' => $status, 'body' => '', 'error' => $err !== '' ? $err : "HTTP {$status}"];
      }
      return ['ok' => true, 'status' => $status, 'body' => (string)$body, 'error' => ''];
    }

    $ctx = stream_context_create([
      'http' => [
        'method' => 'GET',
        'timeout' => 15,
        'header' => "User-Agent: EberFramework-IconFetcher/1.0\r\n",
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
      return ['ok' => false, 'status' => 0, 'body' => '', 'error' => 'Fallo de descarga HTTPS vía stream.'];
    }

    return ['ok' => true, 'status' => 200, 'body' => (string)$body, 'error' => ''];
  }
}

// Solo ejecutar flujo CLI cuando se invoca directamente
if (PHP_SAPI === 'cli' && isset($argv[0]) && realpath($argv[0]) === __FILE__) {
  $args = array_slice($argv, 1);
  $icons = [];
  $opts = [
    'style' => 'solid',
    'as' => '',
    'base-path' => getcwd() ?: '.',
    'force' => false,
    'json' => false,
    'help' => false,
  ];

  foreach ($args as $arg) {
    if ($arg === '--help' || $arg === '-h') {
      $opts['help'] = true;
    } elseif ($arg === '--force') {
      $opts['force'] = true;
    } elseif ($arg === '--json') {
      $opts['json'] = true;
    } elseif (str_starts_with($arg, '--style=')) {
      $opts['style'] = strtolower(trim(substr($arg, 8)));
    } elseif (str_starts_with($arg, '--as=')) {
      $opts['as'] = strtolower(trim(substr($arg, 5)));
    } elseif (str_starts_with($arg, '--base-path=')) {
      $opts['base-path'] = substr($arg, 12);
    } elseif (!str_starts_with($arg, '-')) {
      $icons[] = strtolower(trim($arg));
    }
  }

  if ($opts['help'] || empty($icons)) {
    echo "Uso: php download_fa_icon.php <icono1> [icono2 ...] [--style=solid|regular|brands] [--as=alias] [--force] [--json]\n";
    echo "  Guarda SVGs sanitizados de FontAwesome Free en App/Rsc/Ico/Custom/<nombre>.svg\n";
    echo "  Invocación en vistas: <?= svg('Custom/<nombre>', 'x18 color2') ?>\n";
    exit($opts['help'] ? 0 : 1);
  }

  $basePath = rtrim(str_replace('\\', '/', $opts['base-path']), '/');
  if (frameFaIsFrameworkRepo($basePath)) {
    fwrite(STDERR, "❌ Bloqueado: este script escribe en App/Rsc/Ico/Custom/ de proyectos derivados, nunca dentro de eber/framework.\n");
    exit(1);
  }

  $baseIcoDir = $basePath . '/App/Rsc/Ico';
  $customDir = $baseIcoDir . '/Custom';
  if (!is_dir($customDir) && !@mkdir($customDir, 0755, true)) {
    fwrite(STDERR, "❌ No se pudo crear el directorio {$customDir}\n");
    exit(1);
  }

  $results = [];
  $hasError = false;

  foreach ($icons as $iconName) {
    $targetName = (count($icons) === 1 && $opts['as'] !== '') ? $opts['as'] : $iconName;
    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $targetName)) {
      $hasError = true;
      $results[] = ['icon' => $iconName, 'status' => 'error', 'message' => "Alias inválido: {$targetName}"];
      continue;
    }

    // Evitar duplicar un icono que ya existe en App/Rsc/Ico/ o Custom/ salvo --force
    if (!$opts['force'] && is_file($baseIcoDir . '/' . $targetName . '.svg')) {
      $results[] = [
        'icon' => $iconName,
        'status' => 'exists_core',
        'path' => "App/Rsc/Ico/{$targetName}.svg",
        'helper' => "svg('{$targetName}', 'x18 color2')",
      ];
      continue;
    }

    $destFile = $customDir . '/' . $targetName . '.svg';
    if (!$opts['force'] && is_file($destFile)) {
      $results[] = [
        'icon' => $iconName,
        'status' => 'exists_custom',
        'path' => "App/Rsc/Ico/Custom/{$targetName}.svg",
        'helper' => "svg('Custom/{$targetName}', 'x18 color2')",
      ];
      continue;
    }

    try {
      $url = frameFaBuildUrl($iconName, $opts['style']);
      $res = frameFaHttpGet($url);
      if (!$res['ok']) {
        $hasError = true;
        $results[] = ['icon' => $iconName, 'status' => 'error', 'message' => "No encontrado en FontAwesome Free ({$opts['style']}): {$res['error']}"];
        continue;
      }

      $cleanSvg = frameFaSanitizeSvg($res['body']);
      file_put_contents($destFile, $cleanSvg);

      $results[] = [
        'icon' => $iconName,
        'status' => 'saved',
        'style' => $opts['style'],
        'path' => "App/Rsc/Ico/Custom/{$targetName}.svg",
        'helper' => "svg('Custom/{$targetName}', 'x18 color2')",
      ];
    } catch (Throwable $e) {
      $hasError = true;
      $results[] = ['icon' => $iconName, 'status' => 'error', 'message' => $e->getMessage()];
    }
  }

  if ($opts['json']) {
    echo json_encode(['ok' => !$hasError, 'results' => $results], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
  } else {
    foreach ($results as $r) {
      if ($r['status'] === 'saved') {
        echo "✅ Guardado: {$r['path']}  →  {$r['helper']}\n";
      } elseif ($r['status'] === 'exists_core' || $r['status'] === 'exists_custom') {
        echo "⏭️  Ya existe: {$r['path']}  →  {$r['helper']} (usa --force para sobrescribir)\n";
      } else {
        echo "❌ {$r['icon']}: {$r['message']}\n";
      }
    }
  }

  exit($hasError ? 1 : 0);
}
