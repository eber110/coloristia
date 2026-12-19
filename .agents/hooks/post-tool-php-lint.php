<?php

declare(strict_types=1);

/**
 * Guardrail PostToolUse para proyectos derivados de Eber Framework.
 *
 * Ejecuta `php -l` sobre archivos .php recién creados o editados.
 * - Si la sintaxis es válida (o no es un archivo .php): devuelve {} para no alterar el resultado original.
 * - Si hay error de sintaxis: devuelve {"overwriteResult":"..."} para forzar corrección inmediata.
 */

$rawInput = (string)stream_get_contents(STDIN);
$payload = json_decode($rawInput, true);
if (!is_array($payload) || !empty($payload['error'])) {
  echo '{}';
  exit(0);
}

$args = $payload['toolCall']['args'] ?? $payload['tool_input'] ?? [];
if (!is_array($args)) {
  echo '{}';
  exit(0);
}

$targetPath = (string)($args['Path'] ?? $args['TargetFile'] ?? $args['path'] ?? '');
if ($targetPath === '' || !str_ends_with(strtolower($targetPath), '.php')) {
  echo '{}';
  exit(0);
}

$resolvedPath = $targetPath;
if (!is_file($resolvedPath)) {
  $workspaceRoot = (string)($payload['cwd'] ?? ($payload['workspacePaths'][0] ?? dirname(__DIR__, 2)));
  $candidate = rtrim(str_replace('\\', '/', $workspaceRoot), '/') . '/' . ltrim(str_replace('\\', '/', $targetPath), '/');
  if (is_file($candidate)) {
    $resolvedPath = $candidate;
  } else {
    echo '{}';
    exit(0);
  }
}

$phpBinary = defined('PHP_BINARY') && PHP_BINARY !== '' ? PHP_BINARY : 'php';
$cmd = escapeshellarg($phpBinary) . ' -l ' . escapeshellarg($resolvedPath) . ' 2>&1';
$output = [];
$exitCode = 0;
@exec($cmd, $output, $exitCode);

if ($exitCode !== 0) {
  $details = trim(implode("\n", $output));
  echo json_encode([
    'overwriteResult' => "⚠️ Error de sintaxis PHP detectado por hook (php -l) en {$targetPath}:\n{$details}\nCorrige el error de sintaxis antes de continuar.",
  ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit(0);
}

echo '{}';
