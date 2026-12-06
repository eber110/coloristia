<?php

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Models\LogModels;
use App\Models\ProjectModels;
use App\Requests\DeleteProjectRequest;
use App\Requests\RenameProjectRequest;
use App\Requests\SaveProjectRequest;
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

    $request = new SaveProjectRequest();
    $validation = $request->validate([
      "project_name" => $rawName,
      "hex_color"    => $rawHex,
    ]);

    if (!$validation["valid"]) {
      ResponseModule::json([
        "status"  => "error",
        "message" => $this->firstValidationError($validation["errors"], "El formato de color HEX no es válido."),
        "errors"  => $validation["errors"],
      ], 422);
      return;
    }

    $hexColor = $validation["validated"]["hex_color"];
    $projectName = $rawName !== "" ? $rawName : ("Paleta Base " . $hexColor);

    $userId = AuthMiddleware::id();
    $projectId = ProjectModels::saveProject($userId, $projectName, $hexColor);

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
      "project" => [
        "id"           => (int)($savedProject["id"] ?? $projectId),
        "project_name" => $savedProject["project_name"] ?? $projectName,
        "hex_color"    => $savedProject["hex_color"] ?? $hexColor,
      ],
    ]);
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

    $projects = array_map(static function (array $p): array {
      return [
        "id"           => (int)$p["id"],
        "project_name" => $p["project_name"],
        "hex_color"    => $p["hex_color"],
      ];
    }, $rawProjects);

    ResponseModule::json([
      "status"   => "success",
      "projects" => $projects,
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
