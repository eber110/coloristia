<?php

namespace App\Middleware;

use App\Middleware\MiddlewareInterface\MiddlewareInterface;
use App\Models\RoleModels;
use Base\Module\ResponseModule;
use Base\Module\Session;

/**
 * Middleware de control de acceso basado en capacidades aditivas (Capability-Based Access Control).
 */
class CapabilityMiddleware implements MiddlewareInterface
{
  /**
   * Capacidad requerida cuando el middleware se adjunta a una ruta.
   */
  protected string $requiredCapability = "mode.premium";

  /**
   * Obtiene el resumen efectivo de roles y capacidades del usuario actual (sesión o Bearer JWT),
   * aplicando el acceso gratuito completo para usuarios registrados mientras `PREMIUM_ENABLED` es `false`.
   *
   * @return array{role_id: int, role_name: string, roles: array<int, string>, capabilities: array<int, string>, is_premium: bool, is_admin: bool, has_full_studio: bool}
   */
  public static function currentSummary(): array
  {
    $userId = AuthMiddleware::check() ? AuthMiddleware::id() : null;
    $uid = is_numeric($userId) && (int)$userId > 0 ? (int)$userId : null;

    if ($uid !== null && Session::session_active()) {
      $roleData = Session::role();
      if (isset($roleData["capabilities"]) && is_array($roleData["capabilities"])) {
        $summary = [
          "role_id"      => (int)($roleData["role_id"] ?? 0),
          "role_name"    => (string)($roleData["role_name"] ?? "guest"),
          "roles"        => (array)($roleData["roles"] ?? ["guest"]),
          "capabilities" => (array)$roleData["capabilities"],
          "is_premium"   => !empty($roleData["is_premium"]),
          "is_admin"     => !empty($roleData["is_admin"]),
        ];
        return RoleModels::applyDormantStudioAccess($summary, $uid);
      }
    }

    return RoleModels::getEffectiveRoleSummary($uid);
  }

  /**
   * Verifica si el usuario actual posee una capacidad determinada.
   *
   * @param string $capability Slug de capacidad (ej. 'mode.premium', 'admin.access').
   * @return bool
   */
  public static function hasCapability(string $capability): bool
  {
    $summary = self::currentSummary();
    return in_array(trim($capability), $summary["capabilities"], true);
  }

  /**
   * Resuelve la capacidad requerida por la URI actual si no fue sobreescrita por subclase.
   *
   * @return string
   */
  protected function resolveRequiredCapability(): string
  {
    $uri = (string)(parse_url($_SERVER["REQUEST_URI"] ?? "/", PHP_URL_PATH) ?? "/");
    if (str_starts_with($uri, "/admin")) {
      return "admin.access";
    }
    return $this->requiredCapability;
  }

  /**
   * Evalúa la capacidad requerida antes de ejecutar el controlador de la ruta.
   *
   * @param mixed $requestData Datos de la solicitud actual.
   * @param callable $next Siguiente handler.
   * @return mixed
   */
  public function handle($requestData, callable $next)
  {
    $capability = $this->resolveRequiredCapability();

    if (!self::hasCapability($capability)) {
      $uri = (string)(parse_url($_SERVER["REQUEST_URI"] ?? "/", PHP_URL_PATH) ?? "/");
      $isApi = str_starts_with($uri, "/admin")
        || str_starts_with($uri, "/proyectos")
        || str_starts_with($uri, "/usuario")
        || str_starts_with($uri, "/curadas")
        || (!empty($_SERVER["HTTP_X_REQUESTED_WITH"]) && strtolower($_SERVER["HTTP_X_REQUESTED_WITH"]) === "xmlhttprequest")
        || str_contains($_SERVER["HTTP_ACCEPT"] ?? "", "application/json")
        || str_contains($_SERVER["CONTENT_TYPE"] ?? "", "application/json");

      if ($isApi) {
        ResponseModule::json([
          "status"              => "error",
          "message"             => "No cuentas con los permisos necesarios para esta función.",
          "required_capability" => $capability,
        ], 403);
        return null;
      }

      ResponseModule::redirect("/", "No tienes permisos para acceder a esta sección.", 1);
      return null;
    }

    return $next($requestData);
  }
}
