<?php

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Models\LogModels;
use App\Models\RoleModels;
use App\Models\UserModels;
use App\Requests\AssignRoleRequest;
use Base\Control\Control;
use Base\Module\ResponseModule;
use Base\Module\SecurityModule;
use Base\Module\Session;
use Core\Request;

/**
 * Controlador exclusivo para administradores que gestiona roles aditivos de usuarios.
 */
class AdminRoleControllers extends Control
{
  /**
   * Extrae datos de entrada desde POST o JSON.
   *
   * @param mixed $requestData Datos del router.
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
   * Lista usuarios con sus roles activos y el catálogo de roles disponibles.
   *
   * @return void
   */
  public function index(): void
  {
    $req = Request::current();
    $rawLimit = $req->input("limit");
    $rawPage = $req->input("page");
    $limit = is_numeric($rawLimit) ? max(1, min(200, (int)$rawLimit)) : 100;
    $page = is_numeric($rawPage) ? max(1, (int)$rawPage) : 1;
    $offset = ($page - 1) * $limit;

    $users = UserModels::listUsersPaginated($limit, $offset);
    $totalUsers = UserModels::countAll();

    $enrichedUsers = [];
    foreach ($users as $u) {
      $uid = (int)$u["id"];
      $summary = RoleModels::getUserRoleSummary($uid);
      $enrichedUsers[] = [
        "id"             => $uid,
        "username"       => (string)$u["username"],
        "email"          => (string)$u["email"],
        "preferred_mode" => (string)($u["preferred_mode"] ?? "standard"),
        "roles"          => $summary["roles"],
        "is_premium"     => $summary["is_premium"],
        "is_admin"       => $summary["is_admin"],
      ];
    }

    ResponseModule::json([
      "status"     => "success",
      "roles"      => RoleModels::listAllRoles(),
      "users"      => $enrichedUsers,
      "pagination" => [
        "page"        => $page,
        "limit"       => $limit,
        "total"       => $totalUsers,
        "total_pages" => (int)ceil($totalUsers / $limit),
      ],
    ]);
  }

  /**
   * Asigna un rol aditivo a un usuario específico.
   *
   * @param mixed $requestData Datos de la petición.
   * @return void
   */
  public function assign(mixed $requestData = null): void
  {
    if (PHP_SAPI !== "cli" && session_status() === PHP_SESSION_NONE) {
      Session::start();
    }

    $input = $this->resolveInput($requestData);
    if (!SecurityModule::verifyCsrf(false, null, $input)) {
      ResponseModule::json([
        "status"  => "error",
        "message" => "Token de seguridad inválido.",
      ], 403);
      return;
    }

    $request = new AssignRoleRequest();
    $validation = $request->validate([
      "user_id"    => (int)($input["user_id"] ?? 0),
      "role_slug"  => strtolower(trim((string)($input["role_slug"] ?? ""))),
      "source"     => isset($input["source"]) ? strtolower(trim((string)$input["source"])) : "manual",
      "expires_at" => isset($input["expires_at"]) && trim((string)$input["expires_at"]) !== "" ? trim((string)$input["expires_at"]) : null,
    ]);

    if (!$validation["valid"]) {
      ResponseModule::json([
        "status"  => "error",
        "message" => "Datos inválidos para asignar rol.",
        "errors"  => $validation["errors"],
      ], 422);
      return;
    }

    $targetUserId = (int)$validation["validated"]["user_id"];
    $roleSlug = (string)$validation["validated"]["role_slug"];
    $source = (string)($validation["validated"]["source"] ?? "manual");
    $expiresAt = $validation["validated"]["expires_at"] ?? null;

    if ($expiresAt !== null && $expiresAt !== "") {
      $normalizedDate = strlen($expiresAt) === 10 ? ($expiresAt . " 23:59:59") : $expiresAt;
      $dt = \DateTimeImmutable::createFromFormat("Y-m-d H:i:s", $normalizedDate);
      if ($dt === false || $dt->format("Y-m-d H:i:s") !== $normalizedDate) {
        ResponseModule::json([
          "status"  => "error",
          "message" => "La fecha de expiración no es una fecha calendario válida.",
        ], 422);
        return;
      }
      $expiresAt = $normalizedDate;
    }

    if (!UserModels::findById($targetUserId)) {
      ResponseModule::json([
        "status"  => "error",
        "message" => "Usuario objetivo no encontrado.",
      ], 404);
      return;
    }

    $grantedBy = AuthMiddleware::id();
    $assigned = RoleModels::assignRole(
      $targetUserId,
      $roleSlug,
      $source,
      $expiresAt,
      is_numeric($grantedBy) ? (int)$grantedBy : null
    );

    if (!$assigned) {
      ResponseModule::json([
        "status"  => "error",
        "message" => "No se pudo asignar el rol solicitado.",
      ], 400);
      return;
    }

    LogModels::record("info", "admin.role_assigned", "Assigned role '{$roleSlug}' to user ID {$targetUserId}", null, (int)$grantedBy);

    ResponseModule::json([
      "status"  => "success",
      "message" => "Rol '{$roleSlug}' asignado correctamente.",
      "summary" => RoleModels::getUserRoleSummary($targetUserId),
    ]);
  }

  /**
   * Revoca un rol específico de un usuario sin eliminar sus demás roles.
   *
   * @param mixed $requestData Datos de la petición.
   * @return void
   */
  public function revoke(mixed $requestData = null): void
  {
    if (PHP_SAPI !== "cli" && session_status() === PHP_SESSION_NONE) {
      Session::start();
    }

    $input = $this->resolveInput($requestData);
    if (!SecurityModule::verifyCsrf(false, null, $input)) {
      ResponseModule::json([
        "status"  => "error",
        "message" => "Token de seguridad inválido.",
      ], 403);
      return;
    }

    $request = new AssignRoleRequest();
    $validation = $request->validate([
      "user_id"   => (int)($input["user_id"] ?? 0),
      "role_slug" => strtolower(trim((string)($input["role_slug"] ?? ""))),
    ]);

    if (!$validation["valid"]) {
      ResponseModule::json([
        "status"  => "error",
        "message" => "Datos inválidos para revocar rol.",
        "errors"  => $validation["errors"],
      ], 422);
      return;
    }

    $targetUserId = (int)$validation["validated"]["user_id"];
    $roleSlug = (string)$validation["validated"]["role_slug"];
    $actorId = (int)AuthMiddleware::id();

    if ($targetUserId === $actorId && $roleSlug === "admin") {
      ResponseModule::json([
        "status"  => "error",
        "message" => "No puedes revocar tu propio rol de administrador.",
      ], 422);
      return;
    }

    $revoked = RoleModels::revokeRole($targetUserId, $roleSlug);
    if (!$revoked) {
      ResponseModule::json([
        "status"  => "error",
        "message" => "El usuario no tenía asignado ese rol.",
      ], 404);
      return;
    }

    LogModels::record("info", "admin.role_revoked", "Revoked role '{$roleSlug}' from user ID {$targetUserId}", null, $actorId);

    ResponseModule::json([
      "status"  => "success",
      "message" => "Rol '{$roleSlug}' revocado correctamente.",
      "summary" => RoleModels::getUserRoleSummary($targetUserId),
    ]);
  }
}
