<?php

declare(strict_types=1);

/**
 * Grabador y verificador de cableado nativo para Eber Framework.
 *
 * Registra antes de editar una vista/segmento/componente todos los enlaces,
 * rutas `route()`, campos de formulario, tokens CSRF/`FormGuard`, parciales
 * (`_part`, `_each`, `_if`, `_component`, `_form`, `_menu`, `_template`, `_chart`),
 * claves i18n `__('...')`, `id`, `data-testid`, manejadores `data-*`/`jsConfig.json`
 * y archivos del alcance. Luego valida con `--check` que nada se haya perdido.
 *
 * Uso CLI:
 *   # Grabar antes de editar (escribe .agents/design-audit/wiring.json por defecto)
 *   php frame_wiring_record.php App/Views/Catalogo App/Segment/Form/Catalogo [--output=<ruta>]
 *
 *   # Verificar después de editar (exit 0 si intacto, 2 si falta algún elemento, 1 si error)
 *   php frame_wiring_record.php --check [--record=<ruta>] [--json]
 */

final class FrameWiringRecorder
{
  /** @var array<int, string> */
  private const SUPPORTED_EXTENSIONS = ["php", "html", "htm", "js", "mjs", "json"];

  /** @var array<int, string> */
  private const EXCLUDED_DIRS = ["vendor", "node_modules", "logs", "cache", "uploads", "dist", "build"];

  /**
   * Captura el inventario completo de cableado para una lista de rutas.
   *
   * @param array<int, string> $targets
   * @return array<string, mixed>
   */
  public function capture(array $targets): array
  {
    $files = [];
    $errors = [];
    $normalizedTargets = [];

    foreach ($targets as $target) {
      $real = realpath($target);
      if ($real === false) {
        $errors[] = "Ruta no encontrada: {$target}";
        continue;
      }
      $normalizedTargets[] = $this->toRelative($real);
      $this->collectFiles($real, $files);
    }

    $files = array_values(array_unique($files));
    sort($files);

    $inventory = [
      "links" => [],
      "fields" => [],
      "handlers" => [],
      "ids" => [],
      "partials" => [],
      "security" => [],
      "i18n" => [],
      "files" => [],
    ];

    foreach ($files as $abs) {
      $rel = $this->toRelative($abs);
      $inventory["files"][] = $rel;
      $content = @file_get_contents($abs);
      if ($content === false) {
        $errors[] = "No se pudo leer el archivo: {$rel}";
        continue;
      }

      $ext = strtolower((string)pathinfo($abs, PATHINFO_EXTENSION));
      if ($ext === "json" && strtolower(basename($abs)) === "jsconfig.json") {
        $this->extractJsConfig($content, $inventory);
        continue;
      }

      $this->extractFromSource($content, $inventory);
    }

    // Incluir jsConfig.json de raíz si existe y no fue incluido explícitamente
    $rootJsConfig = realpath("jsConfig.json");
    if ($rootJsConfig !== false && !in_array($rootJsConfig, $files, true)) {
      $rawJsCfg = @file_get_contents($rootJsConfig);
      if ($rawJsCfg !== false) {
        $this->extractJsConfig($rawJsCfg, $inventory);
      }
    }

    foreach ($inventory as $bucket => $items) {
      $unique = array_values(array_unique($items));
      sort($unique);
      $inventory[$bucket] = $unique;
    }

    return [
      "version" => 1,
      "recordedAt" => date("c"),
      "targets" => array_values(array_unique($normalizedTargets)),
      "inventory" => $inventory,
      "errors" => $errors,
    ];
  }

  /**
   * Compara el inventario previamente guardado contra el estado actual en disco.
   *
   * @param array<string, mixed> $recorded
   * @return array<string, mixed>
   */
  public function compare(array $recorded): array
  {
    $targets = is_array($recorded["targets"] ?? null) ? $recorded["targets"] : [];
    $expected = is_array($recorded["inventory"] ?? null) ? $recorded["inventory"] : [];

    // Reconstruir lista de escaneo combinando targets existentes + archivos que sigan existiendo
    $existingTargets = [];
    foreach ($targets as $t) {
      if (is_string($t) && file_exists($t)) {
        $existingTargets[] = $t;
      }
    }

    $current = count($existingTargets) > 0
      ? $this->capture($existingTargets)
      : [
        "inventory" => [
          "links" => [],
          "fields" => [],
          "handlers" => [],
          "ids" => [],
          "partials" => [],
          "security" => [],
          "i18n" => [],
          "files" => [],
        ],
        "errors" => [],
      ];

    $missing = [];
    $missingTotal = 0;

    foreach (["files", "links", "fields", "handlers", "ids", "partials", "security", "i18n"] as $bucket) {
      $expItems = is_array($expected[$bucket] ?? null) ? $expected[$bucket] : [];
      $curItems = is_array($current["inventory"][$bucket] ?? null) ? $current["inventory"][$bucket] : [];
      $diff = array_values(array_diff($expItems, $curItems));
      if (count($diff) > 0) {
        $missing[$bucket] = $diff;
        $missingTotal += count($diff);
      }
    }

    return [
      "ok" => $missingTotal === 0,
      "missingTotal" => $missingTotal,
      "missing" => $missing,
      "checkedTargets" => $targets,
    ];
  }

  /**
   * Extrae elementos de cableado de un archivo PHP/HTML/JS.
   *
   * @param string                           $content
   * @param array<string, array<int, string>> $inventory
   * @return void
   */
  private function extractFromSource(string $content, array &$inventory): void
  {
    // Links: href="..." y route('...')
    if (preg_match_all('/\bhref\s*=\s*["\']([^"\']+)["\']/i', $content, $m)) {
      foreach ($m[1] as $href) {
        $href = trim($href);
        if ($href !== "" && $href !== "#") {
          $inventory["links"][] = "href:" . $href;
        }
      }
    }
    if (preg_match_all('/\broute\s*\(\s*["\']([^"\']+)["\']/', $content, $m)) {
      foreach ($m[1] as $routeName) {
        $inventory["links"][] = "route:" . trim($routeName);
      }
    }

    // Fields: name="..." en inputs/selects/textareas y uiInput(...)
    if (preg_match_all('/<(?:input|select|textarea)\b[^>]*\bname\s*=\s*["\']([^"\']+)["\']/i', $content, $m)) {
      foreach ($m[1] as $fieldName) {
        $inventory["fields"][] = "field:" . trim($fieldName);
      }
    }
    if (preg_match_all('/\buiInput\s*\(\s*["\'][^"\']+["\']\s*,\s*["\']([^"\']+)["\']/', $content, $m)) {
      foreach ($m[1] as $fieldName) {
        $inventory["fields"][] = "uiInput:" . trim($fieldName);
      }
    }
    if (preg_match_all('/\buiInput\s*\([\s\S]{0,200}["\']name["\']\s*=>\s*["\']([^"\']+)["\']/', $content, $m)) {
      foreach ($m[1] as $fieldName) {
        $inventory["fields"][] = "uiInput:" . trim($fieldName);
      }
    }

    // Handlers: data-* de componentes JS y manejadores inline
    if (preg_match_all('/\b(data-(?:modal|tab|tabs|dropdown|action|target|toggle|drawer|menu|component|form|slider|accordion|tooltip|confirm)[a-z0-9-]*)(?:\s*=\s*["\']([^"\']*)["\'])?/i', $content, $m)) {
      foreach ($m[1] as $idx => $attr) {
        $val = trim((string)($m[2][$idx] ?? ""));
        $inventory["handlers"][] = strtolower($attr) . ($val !== "" ? "=" . $val : "");
      }
    }
    if (preg_match_all('/\b(onsubmit|onclick|onchange)\s*=\s*["\']([^"\']+)["\']/i', $content, $m)) {
      foreach ($m[1] as $idx => $ev) {
        $inventory["handlers"][] = strtolower($ev) . ":" . trim($m[2][$idx]);
      }
    }

    // IDs y data-testid
    if (preg_match_all('/\bid\s*=\s*["\']([^"\'<?]+)["\']/i', $content, $m)) {
      foreach ($m[1] as $id) {
        $inventory["ids"][] = "id:" . trim($id);
      }
    }
    if (preg_match_all('/\bdata-testid\s*=\s*["\']([^"\']+)["\']/i', $content, $m)) {
      foreach ($m[1] as $tid) {
        $inventory["ids"][] = "testid:" . trim($tid);
      }
    }

    // Partials y helpers estructurales de Eber Framework
    if (preg_match_all('/\b(_part|_each|_component|_form|_menu|_template)\s*\(\s*["\']([^"\']+)["\']/', $content, $m)) {
      foreach ($m[1] as $idx => $fn) {
        $inventory["partials"][] = $fn . ":" . trim($m[2][$idx]);
      }
    }
    if (preg_match_all('/\b_if\s*\([^,]+,\s*["\']([^"\']+)["\']/', $content, $m)) {
      foreach ($m[1] as $partName) {
        $inventory["partials"][] = "_if:" . trim($partName);
      }
    }
    if (preg_match_all('/\b_chart\s*\(\s*["\']([^"\']+)["\']/', $content, $m)) {
      foreach ($m[1] as $chartType) {
        $inventory["partials"][] = "_chart:" . trim($chartType);
      }
    }

    // Seguridad: csrf_field(), csrf_token, FormGuard
    if (preg_match('/\bcsrf_field\s*\(/i', $content)) {
      $inventory["security"][] = "csrf_field";
    }
    if (preg_match('/\bFormGuard\b/', $content)) {
      $inventory["security"][] = "FormGuard";
    }
    if (preg_match('/\bcsrf_token\b/', $content)) {
      $inventory["security"][] = "csrf_token";
    }

    // i18n: __('...'), t('...'), __n('...')
    if (preg_match_all('/\b(?:__|t|__n)\s*\(\s*["\']([a-zA-Z0-9_.-]+)["\']/', $content, $m)) {
      foreach ($m[1] as $key) {
        $inventory["i18n"][] = $key;
      }
    }
  }

  /**
   * Extrae selectores registrados en jsConfig.json.
   *
   * @param string                           $content
   * @param array<string, array<int, string>> $inventory
   * @return void
   */
  private function extractJsConfig(string $content, array &$inventory): void
  {
    $decoded = json_decode($content, true);
    if (!is_array($decoded)) {
      return;
    }
    $walker = static function (mixed $node) use (&$walker, &$inventory): void {
      if (!is_array($node)) {
        return;
      }
      foreach ($node as $key => $val) {
        if ($key === "selector" && is_string($val) && trim($val) !== "") {
          $inventory["handlers"][] = "jsConfig:" . trim($val);
        } elseif (is_array($val)) {
          $walker($val);
        }
      }
    };
    $walker($decoded);
  }

  /**
   * @param string             $path
   * @param array<int, string> $out
   * @return void
   */
  private function collectFiles(string $path, array &$out): void
  {
    if (is_file($path)) {
      $ext = strtolower((string)pathinfo($path, PATHINFO_EXTENSION));
      if (in_array($ext, self::SUPPORTED_EXTENSIONS, true)) {
        $out[] = $path;
      }
      return;
    }

    if (!is_dir($path)) {
      return;
    }

    $entries = @scandir($path);
    if ($entries === false) {
      return;
    }

    foreach ($entries as $entry) {
      if ($entry === "." || $entry === "..") {
        continue;
      }
      $child = $path . DIRECTORY_SEPARATOR . $entry;
      if (is_dir($child)) {
        $lower = strtolower($entry);
        if (str_starts_with($lower, ".") || in_array($lower, self::EXCLUDED_DIRS, true)) {
          continue;
        }
        $this->collectFiles($child, $out);
      } else {
        $this->collectFiles($child, $out);
      }
    }
  }

  private function toRelative(string $absPath): string
  {
    $normAbs = str_replace("\\", "/", $absPath);
    $cwd = getcwd();
    if ($cwd !== false) {
      $normCwd = rtrim(str_replace("\\", "/", $cwd), "/") . "/";
      if (stripos($normAbs, $normCwd) === 0) {
        return substr($normAbs, strlen($normCwd));
      }
    }
    return $normAbs;
  }
}

// Punto de entrada CLI
if (PHP_SAPI === "cli" && isset($argv) && realpath($argv[0] ?? "") === __FILE__) {
  $args = array_slice($argv, 1);
  $checkMode = false;
  $asJson = false;
  $recordPath = ".agents/design-audit/wiring.json";
  $targets = [];

  for ($i = 0; $i < count($args); $i++) {
    $arg = $args[$i];
    if ($arg === "--check") {
      $checkMode = true;
    } elseif ($arg === "--json") {
      $asJson = true;
    } elseif (str_starts_with($arg, "--output=")) {
      $recordPath = substr($arg, 9);
    } elseif ($arg === "--output" && isset($args[$i + 1])) {
      $recordPath = $args[++$i];
    } elseif (str_starts_with($arg, "--record=")) {
      $recordPath = substr($arg, 9);
    } elseif ($arg === "--record" && isset($args[$i + 1])) {
      $recordPath = $args[++$i];
    } elseif (str_starts_with($arg, "--")) {
      fwrite(STDERR, "Opción desconocida: {$arg}\n");
      exit(1);
    } else {
      $targets[] = $arg;
    }
  }

  $recorder = new FrameWiringRecorder();

  if ($checkMode) {
    if (!is_file($recordPath)) {
      fwrite(STDERR, "No existe el registro de cableado: {$recordPath}\n");
      exit(1);
    }
    $raw = @file_get_contents($recordPath);
    $recorded = $raw !== false ? json_decode($raw, true) : null;
    if (!is_array($recorded)) {
      fwrite(STDERR, "Registro de cableado inválido: {$recordPath}\n");
      exit(1);
    }

    $report = $recorder->compare($recorded);
    if ($asJson) {
      echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
    } else {
      if ($report["ok"]) {
        echo "frame_wiring_record --check: OK (todo el cableado registrado sigue intacto)\n";
      } else {
        echo "frame_wiring_record --check: FALTAN {$report["missingTotal"]} elemento(s) de cableado:\n";
        foreach ($report["missing"] as $bucket => $items) {
          foreach ($items as $item) {
            echo "- [{$bucket}] {$item}\n";
          }
        }
      }
    }
    exit($report["ok"] ? 0 : 2);
  }

  if (count($targets) === 0) {
    fwrite(STDERR, "Uso: php frame_wiring_record.php <rutas...> [--output=.agents/design-audit/wiring.json]\n");
    fwrite(STDERR, "     php frame_wiring_record.php --check [--record=.agents/design-audit/wiring.json] [--json]\n");
    exit(1);
  }

  $snapshot = $recorder->capture($targets);
  if (count($snapshot["errors"]) > 0 || count($snapshot["inventory"]["files"]) === 0) {
    foreach ($snapshot["errors"] as $err) {
      fwrite(STDERR, "ERROR: {$err}\n");
    }
    if (count($snapshot["inventory"]["files"]) === 0) {
      fwrite(STDERR, "ERROR: No se encontraron archivos soportados en el alcance.\n");
    }
    exit(1);
  }

  $dir = dirname($recordPath);
  if ($dir !== "" && $dir !== "." && !is_dir($dir)) {
    @mkdir($dir, 0755, true);
  }

  $written = @file_put_contents(
    $recordPath,
    json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n"
  );
  if ($written === false) {
    fwrite(STDERR, "ERROR: No se pudo escribir {$recordPath}\n");
    exit(1);
  }

  if ($asJson) {
    echo json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
  } else {
    $inv = $snapshot["inventory"];
    echo sprintf(
      "Cableado grabado en %s (%d archivo(s), %d enlace(s), %d campo(s), %d parcial(es), %d clave(s) i18n, %d seguridad)\n",
      $recordPath,
      count($inv["files"]),
      count($inv["links"]),
      count($inv["fields"]),
      count($inv["partials"]),
      count($inv["i18n"]),
      count($inv["security"])
    );
  }
  exit(0);
}
