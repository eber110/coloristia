<?php

namespace App\Providers;

use App\Middleware\AuthMiddleware;
use App\Models\RoleModels;
use Base\Module\Session;

/**
 * Service Provider que conecta el sistema de roles aditivos con Session::setRoleResolver().
 */
class RoleServiceProvider
{
  /**
   * Registra servicios iniciales del proveedor.
   *
   * @return void
   */
  public function register(): void
  {
    // Sin bindings adicionales requeridos en fase register.
  }

  /**
   * Configura el resolvedor de roles aditivos y capacidades en Session.
   *
   * @return void
   */
  public function boot(): void
  {
    Session::setRoleResolver(static function (mixed $userId = null, mixed $sessionData = null): array {
      $resolvedId = null;

      if (is_numeric($userId) && (int)$userId > 0) {
        $resolvedId = (int)$userId;
      } elseif (is_array($userId)) {
        $candidate = $userId["id"] ?? $userId["user_id"] ?? null;
        if (is_numeric($candidate) && (int)$candidate > 0) {
          $resolvedId = (int)$candidate;
        }
      } elseif (is_array($sessionData)) {
        $candidate = $sessionData["id"]
          ?? $sessionData["user_id"]
          ?? ($sessionData["user"]["id"] ?? null);
        if (is_numeric($candidate) && (int)$candidate > 0) {
          $resolvedId = (int)$candidate;
        }
      }

      if ($resolvedId === null && AuthMiddleware::check()) {
        $authId = AuthMiddleware::id();
        if (is_numeric($authId) && (int)$authId > 0) {
          $resolvedId = (int)$authId;
        }
      }

      try {
        return RoleModels::getUserRoleSummary($resolvedId);
      } catch (\Throwable) {
        return [
          "role_id"      => 0,
          "role_name"    => "guest",
          "roles"        => ["guest"],
          "capabilities" => RoleModels::DEFAULT_GUEST_CAPS,
          "is_premium"   => false,
          "is_admin"     => false,
        ];
      }
    });
  }
}
