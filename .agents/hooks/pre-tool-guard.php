<?php

declare(strict_types=1);

/**
 * Guardrail PreToolUse para proyectos derivados de Eber Framework.
 *
 * Bloquea ediciones directas de archivos prohibidos:
 * - vendor/eber/framework/ (código del framework)
 * - App/Public/Min/ (artefactos minificados por frame min)
 * - App/Public/Css/jit-compiled.css (generado por frame min)
 * - App/Config/preloadFonts.json (generado por frame min)
 * - .env (secretos locales; usar .env.example o Frame Studio)
 *
 * Contrato Antigravity hooks.json (protojson camelCase):
 * - Permitir: {}
 * - Denegar:  {"decision":"deny","reason":"..."}
 */

$rawInput = (string)stream_get_contents(STDIN);
$payload = json_decode($rawInput, true);
if (!is_array($payload)) {
  echo '{}';
  exit(0);
}

$args = $payload['toolCall']['args'] ?? $payload['tool_input'] ?? [];
if (!is_array($args)) {
  echo '{}';
  exit(0);
}

$targetPath = (string)($args['Path'] ?? $args['TargetFile'] ?? $args['path'] ?? '');
if ($targetPath === '') {
  echo '{}';
  exit(0);
}

$workspaceRoot = (string)($payload['cwd'] ?? ($payload['workspacePaths'][0] ?? dirname(__DIR__, 2)));
$normRoot = rtrim(str_replace('\\', '/', $workspaceRoot), '/');
$normTarget = str_replace('\\', '/', $targetPath);

$relative = $normTarget;
if ($normRoot !== '') {
  $prefix = $normRoot . '/';
  if (PHP_OS_FAMILY === 'Windows') {
    if (stripos($normTarget, $prefix) === 0) {
      $relative = substr($normTarget, strlen($prefix));
    }
  } elseif (str_starts_with($normTarget, $prefix)) {
    $relative = substr($normTarget, strlen($prefix));
  }
}

$relative = ltrim($relative, '/');
$relativeLower = strtolower($relative);

$deny = static function (string $reason): never {
  echo json_encode([
    'decision' => 'deny',
    'reason'   => $reason,
  ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit(0);
};

if (str_starts_with($relativeLower, 'vendor/eber/framework/')) {
  $deny("Prohibido modificar archivos dentro de vendor/eber/framework/ desde un proyecto derivado ({$relative}). Extiende el comportamiento en App/ o edita el repositorio del framework.");
}

if (str_starts_with($relativeLower, 'app/public/min/')) {
  $deny("Prohibido editar artefactos generados en App/Public/Min/ ({$relative}). Edita los fuentes en App/Public/Css o App/Public/Js y ejecuta 'frame min'.");
}

if (str_starts_with($relativeLower, '.agents/.cache/')) {
  $deny("Prohibido editar archivos internos del índice SQLite en .agents/.cache/ ({$relative}). Usa 'frame idx:sync' o las herramientas MCP 'idx_*'.");
}

if ($relativeLower === 'app/public/css/jit-compiled.css') {
  $deny("Prohibido editar App/Public/Css/jit-compiled.css manualmente. Se regenera automáticamente al ejecutar 'frame min'.");
}

if ($relativeLower === 'app/config/preloadfonts.json') {
  $deny("Prohibido editar App/Config/preloadFonts.json manualmente. Se regenera automáticamente al ejecutar 'frame min'.");
}

if (in_array($relativeLower, ['.env', '.env.local', '.env.production'], true)) {
  $deny("Prohibido modificar {$relative} directamente desde el agente. Documenta variables nuevas en .env.example o gestiona secretos mediante Frame Studio / configuración del usuario.");
}

echo '{}';
