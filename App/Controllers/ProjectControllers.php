<?php

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Middleware\CapabilityMiddleware;
use App\Models\LogModels;
use App\Models\ProjectModels;
use App\Requests\DeleteProjectRequest;
use App\Requests\RenameProjectRequest;
use App\Requests\SaveProjectRequest;
use App\Requests\UpdateProjectRequest;
use Base\Control\Control;
use Base\Module\AuthModule;
use Base\Module\ResponseModule;
use Base\Module\SecurityModule;
use Base\Module\Session;

/**
 * Controlador para gestionar los proyectos de paletas guardados por el usuario.
 */
class ProjectControllers extends Control
{
  /**
   * Extrae los datos de entrada desde FormData ($_POST) o cuerpo JSON.
   *
   * @param mixed $requestData Datos inyectados por el router.
   * @return array<string, mixed>
   */
  private function resolveInput(mixed $requestData = null): array
  {
    if (!empty($_POST)) {
      return $_POST;
    }
    if (is_array($requestData) && !empty($requestData)) {
      return $requestData;
    }
    return $this->jsonInput() ?? [];
  }

  /**
   * Obtiene el primer mensaje de error desde la respuesta de validación.
   *
   * @param array<string, array<int, string>> $errors Errores agrupados por campo.
   * @param string $fallback Mensaje de respaldo.
   * @return string
   */
  private function firstValidationError(array $errors, string $fallback): string
  {
    foreach ($errors as $fieldErrors) {
      if (is_array($fieldErrors) && isset($fieldErrors[0]) && is_string($fieldErrors[0])) {
        return $fieldErrors[0];
      }
    }
    return $fallback;
  }

  /**
   * Guarda un nuevo proyecto con su color base HEX.
   *
   * @param mixed $requestData Datos de la solicitud actual.
   * @return void
   */
  public function save(mixed $requestData = null): void
  {
    if (PHP_SAPI !== "cli" && session_status() === PHP_SESSION_NONE) {
      Session::start();
    }

    if (!AuthMiddleware::check()) {
      ResponseModule::json([
        "status"  => "error",
        "message" => "Debes iniciar sesión para guardar tus proyectos de color.",
      ], 401);
      return;
    }

    $input = $this->resolveInput($requestData);

    if (!SecurityModule::verifyCsrf(false, null, $input)) {
      ResponseModule::json([
        "status"  => "error",
        "message" => "Token de seguridad inválido o expirado.",
      ], 403);
      return;
    }

    $rawName = trim((string)($input["project_name"] ?? ""));
    $rawHex = trim((string)($input["hex_color"] ?? ""));

    $validationInput = [
      "project_name" => $rawName,
      "hex_color"    => $rawHex,
      "seeds_json"   => isset($input["seeds_json"]) ? (string)$input["seeds_json"] : null,
      "harmony_key"  => isset($input["harmony_key"]) ? trim((string)$input["harmony_key"]) : null,
      "combine_mode" => isset($input["combine_mode"]) ? trim((string)$input["combine_mode"]) : null,
      "color_engine" => isset($input["color_engine"]) ? trim((string)$input["color_engine"]) : null,
      "variations"   => isset($input["variations"]) && $input["variations"] !== "" ? (int)$input["variations"] : null,
      "folder"       => isset($input["folder"]) ? trim((string)$input["folder"]) : null,
      "tags_json"    => isset($input["tags_json"]) ? (string)$input["tags_json"] : null,
      "notes"        => isset($input["notes"]) ? trim((string)$input["notes"]) : null,
      "is_favorite"  => isset($input["is_favorite"]) ? (int)$input["is_favorite"] : null,
    ];

    $request = new SaveProjectRequest();
    $validation = $request->validate($validationInput);

    if (!$validation["valid"]) {
      ResponseModule::json([
        "status"  => "error",
        "message" => $this->firstValidationError($validation["errors"], "El formato de color HEX no es válido."),
        "errors"  => $validation["errors"],
      ], 422);
      return;
    }

    $userId = AuthMiddleware::id();

    // Verifica límite de proyectos para usuarios sin capacidad ilimitada
    if (!CapabilityMiddleware::hasCapability("project.save.unlimited")) {
      if (ProjectModels::countByUserId($userId) >= 25) {
        ResponseModule::json([
          "status"              => "error",
          "message"             => "Has alcanzado el límite de 25 proyectos en modo Estándar. Activa Premium para guardar proyectos ilimitados.",
          "required_capability" => "project.save.unlimited",
        ], 403);
        return;
      }
    }

    // Valida motor cromático OKLCH según capacidad del usuario
    if (($validationInput["color_engine"] ?? null) === "oklch" && !CapabilityMiddleware::hasCapability("engine.oklch")) {
      ResponseModule::json([
        "status"              => "error",
        "message"             => "El motor perceptual OKLCH requiere acceso al Estudio Pro.",
        "required_capability" => "engine.oklch",
      ], 403);
      return;
    }

    // Valida formato y límites de semillas: hasta 3 en modo estándar, hasta 6 en Estudio Pro
    if ($validationInput["seeds_json"] !== null && trim($validationInput["seeds_json"]) !== "") {
      $decodedSeeds = json_decode($validationInput["seeds_json"], true);
      if (!is_array($decodedSeeds)) {
        ResponseModule::json([
          "status"  => "error",
          "message" => "El formato de semillas JSON no es válido.",
        ], 422);
        return;
      }
      if (count($decodedSeeds) > 6) {
        ResponseModule::json([
          "status"  => "error",
          "message" => "El máximo permitido es de 6 semillas por proyecto.",
        ], 422);
        return;
      }
      if (count($decodedSeeds) > 3 && !CapabilityMiddleware::hasCapability("seeds.multi.pro")) {
        ResponseModule::json([
          "status"              => "error",
          "message"             => "Guardar proyectos con 4 o más semillas requiere el Estudio Pro (máximo 3 en modo estándar).",
          "required_capability" => "seeds.multi.pro",
        ], 403);
        return;
      }
    }

    if ($validationInput["tags_json"] !== null && trim($validationInput["tags_json"]) !== "") {
      $decodedTags = json_decode($validationInput["tags_json"], true);
      if (!is_array($decodedTags)) {
        ResponseModule::json([
          "status"  => "error",
          "message" => "El formato de etiquetas JSON no es válido.",
        ], 422);
        return;
      }
    }

    $hexColor = $validation["validated"]["hex_color"];
    $projectName = $rawName !== "" ? $rawName : ("Paleta Base " . $hexColor);

    $extra = [
      "seeds_json"   => $validationInput["seeds_json"],
      "harmony_key"  => $validationInput["harmony_key"] ?? "analogous",
      "combine_mode" => $validationInput["combine_mode"] ?? "single",
      "color_engine" => $validationInput["color_engine"] ?? "hsv",
      "variations"   => $validationInput["variations"] ?? 6,
      "folder"       => CapabilityMiddleware::hasCapability("project.tags") ? $validationInput["folder"] : null,
      "tags_json"    => CapabilityMiddleware::hasCapability("project.tags") ? $validationInput["tags_json"] : null,
      "notes"        => CapabilityMiddleware::hasCapability("project.tags") ? $validationInput["notes"] : null,
      "is_favorite"  => $validationInput["is_favorite"] ?? 0,
    ];

    $projectId = ProjectModels::saveProject($userId, $projectName, $hexColor, $extra);

    if (!$projectId) {
      LogModels::record("error", "project.save_failed", "Failed to save project '{$projectName}'", null, (int)$userId);
      ResponseModule::json([
        "status"  => "error",
        "message" => "Error al guardar el proyecto en la base de datos.",
      ], 500);
      return;
    }

    LogModels::record("info", "project.saved", "Project saved: {$projectName} ({$hexColor})", null, (int)$userId);

    $savedProject = ProjectModels::getById($projectId, $userId);

    ResponseModule::json([
      "status"  => "success",
      "message" => "¡Proyecto '{$projectName}' guardado correctamente!",
      "project" => $this->formatProject($savedProject ?: [
        "id"           => $projectId,
        "project_name" => $projectName,
        "hex_color"    => $hexColor,
      ]),
    ]);
  }

  /**
   * Formatea un registro de proyecto para respuesta JSON retrocompatible y multi-semilla.
   *
   * @param array<string, mixed> $p Registro de proyecto.
   * @return array<string, mixed>
   */
  private function formatProject(array $p): array
  {
    $seeds = json_decode((string)($p["seeds_json"] ?? "[]"), true);
    if (!is_array($seeds) || $seeds === []) {
      $seeds = [["hex" => $p["hex_color"] ?? "#C42127", "role" => "primary"]];
    }

    $tags = json_decode((string)($p["tags_json"] ?? "[]"), true);

    return [
      "id"           => (int)($p["id"] ?? 0),
      "project_name" => (string)($p["project_name"] ?? ""),
      "hex_color"    => (string)($p["hex_color"] ?? "#C42127"),
      "seeds"        => $seeds,
      "harmony_key"  => (string)($p["harmony_key"] ?? "analogous"),
      "combine_mode" => (string)($p["combine_mode"] ?? "single"),
      "color_engine" => (string)($p["color_engine"] ?? "hsv"),
      "variations"   => (int)($p["variations"] ?? 6),
      "folder"       => $p["folder"] ?? null,
      "tags"         => is_array($tags) ? $tags : [],
      "notes"        => $p["notes"] ?? null,
      "is_favorite"  => (int)($p["is_favorite"] ?? 0) === 1,
      "created_at"   => $p["created_at"] ?? null,
    ];
  }

  /**
   * Lista los proyectos pertenecientes al usuario activo.
   *
   * @return void
   */
  public function list(): void
  {
    if (PHP_SAPI !== "cli" && session_status() === PHP_SESSION_NONE) {
      Session::start();
    }

    if (!AuthMiddleware::check()) {
      ResponseModule::json([
        "status"  => "error",
        "message" => "No autenticado.",
      ], 401);
      return;
    }

    $userId = AuthMiddleware::id();
    $rawProjects = ProjectModels::getByUserId($userId);

    $projects = array_map(fn(array $p): array => $this->formatProject($p), $rawProjects);

    ResponseModule::json([
      "status"   => "success",
      "projects" => $projects,
    ]);
  }

  /**
   * Actualiza metadatos extendidos de un proyecto existente (carpeta, etiquetas, favorito, notas, semillas).
   *
   * @param mixed $requestData Datos de la solicitud actual.
   * @return void
   */
  public function update(mixed $requestData = null): void
  {
    if (PHP_SAPI !== "cli" && session_status() === PHP_SESSION_NONE) {
      Session::start();
    }

    if (!AuthMiddleware::check()) {
      ResponseModule::json([
        "status"  => "error",
        "message" => "Debes iniciar sesión para realizar esta acción.",
      ], 401);
      return;
    }

    $input = $this->resolveInput($requestData);

    if (!SecurityModule::verifyCsrf(false, null, $input)) {
      ResponseModule::json([
        "status"  => "error",
        "message" => "Token de seguridad inválido.",
      ], 403);
      return;
    }

    $validationInput = [
      "id"           => $input["id"] ?? 0,
      "project_name" => array_key_exists("project_name", $input) && $input["project_name"] !== null ? trim((string)$input["project_name"]) : null,
      "hex_color"    => array_key_exists("hex_color", $input) && trim((string)$input["hex_color"]) !== "" ? trim((string)$input["hex_color"]) : null,
      "seeds_json"   => array_key_exists("seeds_json", $input) && $input["seeds_json"] !== null ? (string)$input["seeds_json"] : null,
      "harmony_key"  => array_key_exists("harmony_key", $input) && $input["harmony_key"] !== null ? trim((string)$input["harmony_key"]) : null,
      "combine_mode" => array_key_exists("combine_mode", $input) && $input["combine_mode"] !== null ? trim((string)$input["combine_mode"]) : null,
      "color_engine" => array_key_exists("color_engine", $input) && $input["color_engine"] !== null ? trim((string)$input["color_engine"]) : null,
      "variations"   => array_key_exists("variations", $input) && $input["variations"] !== "" && $input["variations"] !== null ? (int)$input["variations"] : null,
      "folder"       => array_key_exists("folder", $input) && $input["folder"] !== null ? trim((string)$input["folder"]) : null,
      "tags_json"    => array_key_exists("tags_json", $input) && $input["tags_json"] !== null ? (string)$input["tags_json"] : null,
      "notes"        => array_key_exists("notes", $input) && $input["notes"] !== null ? trim((string)$input["notes"]) : null,
      "is_favorite"  => array_key_exists("is_favorite", $input) && $input["is_favorite"] !== "" && $input["is_favorite"] !== null ? (int)$input["is_favorite"] : null,
    ];

    $request = new UpdateProjectRequest();
    $validation = $request->validate($validationInput);

    if (!$validation["valid"]) {
      ResponseModule::json([
        "status"  => "error",
        "message" => $this->firstValidationError($validation["errors"], "Datos inválidos para actualizar el proyecto."),
        "errors"  => $validation["errors"],
      ], 422);
      return;
    }

    $projectId = (int)$validation["validated"]["id"];
    $userId = AuthMiddleware::id();
    if ($projectId <= 0 || !ProjectModels::getById($projectId, $userId)) {
      ResponseModule::json([
        "status"  => "error",
        "message" => "Proyecto no encontrado.",
      ], 404);
      return;
    }

    if (($validationInput["color_engine"] ?? null) === "oklch" && !CapabilityMiddleware::hasCapability("engine.oklch")) {
      ResponseModule::json([
        "status"              => "error",
        "message"             => "El motor perceptual OKLCH requiere acceso al Estudio Pro.",
        "required_capability" => "engine.oklch",
      ], 403);
      return;
    }

    if (array_key_exists("seeds_json", $input) && $validationInput["seeds_json"] !== null && trim($validationInput["seeds_json"]) !== "") {
      $decodedSeeds = json_decode($validationInput["seeds_json"], true);
      if (!is_array($decodedSeeds)) {
        ResponseModule::json([
          "status"  => "error",
          "message" => "El formato de semillas JSON no es válido.",
        ], 422);
        return;
      }
      if (count($decodedSeeds) > 6) {
        ResponseModule::json([
          "status"  => "error",
          "message" => "El máximo permitido es de 6 semillas por proyecto.",
        ], 422);
        return;
      }
      if (count($decodedSeeds) > 3 && !CapabilityMiddleware::hasCapability("seeds.multi.pro")) {
        ResponseModule::json([
          "status"              => "error",
          "message"             => "Guardar proyectos con 4 o más semillas requiere el Estudio Pro (máximo 3 en modo estándar).",
          "required_capability" => "seeds.multi.pro",
        ], 403);
        return;
      }
    }

    if (array_key_exists("tags_json", $input) && $validationInput["tags_json"] !== null && trim($validationInput["tags_json"]) !== "") {
      $decodedTags = json_decode($validationInput["tags_json"], true);
      if (!is_array($decodedTags)) {
        ResponseModule::json([
          "status"  => "error",
          "message" => "El formato de etiquetas JSON no es válido.",
        ], 422);
        return;
      }
    }

    $updateFields = [];
    foreach (["project_name", "hex_color", "seeds_json", "harmony_key", "combine_mode", "color_engine", "variations", "is_favorite"] as $f) {
      if (array_key_exists($f, $input) && $validationInput[$f] !== null) {
        $updateFields[$f] = $validationInput[$f];
      }
    }

    if (CapabilityMiddleware::hasCapability("project.tags")) {
      foreach (["folder", "tags_json", "notes"] as $f) {
        if (array_key_exists($f, $input)) {
          $updateFields[$f] = $validationInput[$f];
        }
      }
    }

    ProjectModels::updateProjectExtended($projectId, $userId, $updateFields);
    $updated = ProjectModels::getById($projectId, $userId);

    ResponseModule::json([
      "status"  => "success",
      "message" => "Proyecto actualizado correctamente.",
      "project" => $this->formatProject($updated ?: ["id" => $projectId]),
    ]);
  }

  /**
   * Actualiza el nombre de un proyecto existente del usuario.
   *
   * @param mixed $requestData Datos de la solicitud actual.
   * @return void
   */
  public function rename(mixed $requestData = null): void
  {
    if (PHP_SAPI !== "cli" && session_status() === PHP_SESSION_NONE) {
      Session::start();
    }

    if (!AuthMiddleware::check()) {
      ResponseModule::json([
        "status"  => "error",
        "message" => "Debes iniciar sesión para realizar esta acción.",
      ], 401);
      return;
    }

    $input = $this->resolveInput($requestData);

    if (!SecurityModule::verifyCsrf(false, null, $input)) {
      ResponseModule::json([
        "status"  => "error",
        "message" => "Token de seguridad inválido.",
      ], 403);
      return;
    }

    $request = new RenameProjectRequest();
    $validation = $request->validate([
      "id"           => $input["id"] ?? 0,
      "project_name" => trim((string)($input["project_name"] ?? "")),
    ]);

    if (!$validation["valid"]) {
      ResponseModule::json([
        "status"  => "error",
        "message" => $this->firstValidationError($validation["errors"], "Datos inválidos para actualizar el nombre."),
        "errors"  => $validation["errors"],
      ], 422);
      return;
    }

    $projectId = (int)$validation["validated"]["id"];
    $newName = $validation["validated"]["project_name"];
    $userId = AuthMiddleware::id();
    $project = ProjectModels::getById($projectId, $userId);

    if (!$project) {
      ResponseModule::json([
        "status"  => "error",
        "message" => "Proyecto no encontrado.",
      ], 404);
      return;
    }

    ProjectModels::updateProject($projectId, $userId, $newName, $project["hex_color"]);
    LogModels::record("info", "project.renamed", "Project ID {$projectId} renamed to {$newName}", null, (int)$userId);

    ResponseModule::json([
      "status"       => "success",
      "message"      => "Nombre de paleta actualizado correctamente.",
      "project_name" => $newName,
    ]);
  }

  /**
   * Elimina un proyecto perteneciente al usuario activo.
   *
   * @param mixed $requestData Datos de la solicitud actual.
   * @return void
   */
  public function delete(mixed $requestData = null): void
  {
    if (PHP_SAPI !== "cli" && session_status() === PHP_SESSION_NONE) {
      Session::start();
    }

    if (!AuthMiddleware::check()) {
      ResponseModule::json([
        "status"  => "error",
        "message" => "Debes iniciar sesión para realizar esta acción.",
      ], 401);
      return;
    }

    $input = $this->resolveInput($requestData);

    if (!SecurityModule::verifyCsrf(false, null, $input)) {
      ResponseModule::json([
        "status"  => "error",
        "message" => "Token de seguridad inválido.",
      ], 403);
      return;
    }

    $request = new DeleteProjectRequest();
    $validation = $request->validate([
      "id" => $input["id"] ?? 0,
    ]);

    if (!$validation["valid"]) {
      ResponseModule::json([
        "status"  => "error",
        "message" => $this->firstValidationError($validation["errors"], "ID de proyecto inválido."),
        "errors"  => $validation["errors"],
      ], 422);
      return;
    }

    $projectId = (int)$validation["validated"]["id"];
    $userId = AuthMiddleware::id();
    $deleted = ProjectModels::deleteProject($projectId, $userId);

    if (!$deleted) {
      ResponseModule::json([
        "status"  => "error",
        "message" => "No se pudo eliminar el proyecto o no tienes permisos.",
      ], 404);
      return;
    }

    LogModels::record("info", "project.deleted", "Project ID {$projectId} deleted", null, (int)$userId);

    ResponseModule::json([
      "status"  => "success",
      "message" => "Proyecto eliminado con éxito.",
    ]);
  }
}
