<?php

declare(strict_types=1);

/**
 * Guardrail PostToolUse para proyectos derivados de Eber Framework.
 *
 * Sincroniza de forma incremental (1 solo archivo, ~5-15ms) el índice SQLite local
 * en `.agents/.cache/code-index.sqlite` tras crear o editar `.php`, `.js`,
 * `jsConfig.json`, `theme.json`, `_configTheme.css` o `providers.json`.
 *
 * Nunca interrumpe la herramienta del agente y siempre devuelve `{}`.
 */

$rawInput = (string)stream_get_contents(STDIN);
$payload = json_decode($rawInput, true);
if (!is_array($payload) || !empty($payload["error"])) {
  echo "{}";
  exit(0);
}

$args = $payload["toolCall"]["args"] ?? $payload["tool_input"] ?? [];
if (!is_array($args)) {
  echo "{}";
  exit(0);
}

$targetPath = (string)($args["Path"] ?? $args["TargetFile"] ?? $args["path"] ?? "");
if ($targetPath === "") {
  echo "{}";
  exit(0);
}

$lower = strtolower(str_replace("\\", "/", $targetPath));
$base = basename($lower);
$isTracked = str_ends_with($lower, ".php")
  || str_ends_with($lower, ".js")
  || (str_ends_with($lower, ".md") && (str_starts_with($lower, "docs/") || str_contains($lower, "/docs/")))
  || in_array($base, ["jsconfig.json", "theme.json", "_configtheme.css", "providers.json"], true);

if (!$isTracked) {
  echo "{}";
  exit(0);
}

$workspaceRoot = (string)($payload["cwd"] ?? ($payload["workspacePaths"][0] ?? dirname(__DIR__, 2)));
$normRoot = rtrim(str_replace("\\", "/", $workspaceRoot), "/");

try {
  $autoload = $normRoot . "/vendor/autoload.php";
  if (is_file($autoload)) {
    require_once $autoload;
    if (class_exists(\Base\CodeIndex\ChangeTracker::class)) {
      $tracker = new \Base\CodeIndex\ChangeTracker($normRoot);
      $tracker->syncFile($targetPath);
      $tracker->close();
    }
  }
} catch (\Throwable) {
  // Tolerante a fallos: el índice nunca bloquea el flujo del agente
}

echo "{}";
