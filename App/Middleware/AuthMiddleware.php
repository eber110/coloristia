<?php

namespace App\Middleware;

use App\Middleware\MiddlewareInterface\MiddlewareInterface;
use App\Models\UserModels;
use Base\Module\AuthModule;
use Base\Module\ResponseModule;
use Base\Module\Security\SessionRegistry;
use Base\Module\TokenModule;
use Core\Request;

/**
 * Middleware que garantiza que el cliente cuente con una sesión activa o token JWT Bearer válido.
 */
class AuthMiddleware implements MiddlewareInterface
{
  /**
   * Usuario autenticado mediante Bearer JWT para la petición actual (sin estado de sesión PHP).
   *
   * @var array<string, mixed>|null
   */
  private static ?array $bearerUser = null;

  /**
   * Reinicia el usuario Bearer resuelto (útil entre pruebas in-process).
   *
   * @return void
   */
  public static function reset(): void
  {
    self::$bearerUser = null;
  }

  /**
   * Devuelve el usuario autenticado por sesión o por Bearer JWT.
   *
   * @return array<string, mixed>|null
   */
  public static function user(): ?array
  {
    if (AuthModule::check()) {
      return AuthModule::user();
    }
    return self::$bearerUser;
  }

  /**
   * Devuelve el ID del usuario autenticado por sesión o por Bearer JWT.
   *
   * @return int|string|null
   */
  public static function id(): int|string|null
  {
    if (AuthModule::check()) {
      return AuthModule::id();
    }
    $user = self::$bearerUser;
    if (!$user) {
      return null;
    }
    return $user["id"] ?? $user["id_user"] ?? $user["user_id"] ?? null;
  }

  /**
   * Indica si existe autenticación activa por sesión o por Bearer JWT.
   *
   * @return bool
   */
  public static function check(): bool
  {
    return AuthModule::check() || self::$bearerUser !== null;
  }

  /**
   * Valida la sesión activa o token JWT Bearer antes de transferir la petición al controlador.
   *
   * @param mixed $requestData Datos de la solicitud actual.
   * @param callable $next Siguiente handler.
   * @return mixed
   */
  public function handle($requestData, callable $next)
  {
    self::$bearerUser = null;

    if (!AuthModule::check()) {
      $token = null;
      if (class_exists(Request::class)) {
        $token = Request::current()->bearerToken();
      }

      if ($token === null || $token === "") {
        $authHeader = $_SERVER["HTTP_AUTHORIZATION"] ?? $_SERVER["REDIRECT_HTTP_AUTHORIZATION"] ?? "";
        if (empty($authHeader) && function_exists("apache_request_headers")) {
          $headers = apache_request_headers();
          $authHeader = $headers["Authorization"] ?? $headers["authorization"] ?? "";
        }
        if (preg_match('/Bearer\s+(\S+)/i', $authHeader, $matches)) {
          $token = $matches[1];
        }
      }

      if ($token !== null && $token !== "" && class_exists(TokenModule::class)) {
        try {
          $userData = TokenModule::validateJWT($token);
        } catch (\Throwable) {
          $userData = false;
        }

        if ($userData && is_array($userData)) {
          $sid = isset($userData["sid"]) && is_string($userData["sid"]) ? trim($userData["sid"]) : "";
          $strictSessionOk = true;
          if (class_exists(SessionRegistry::class) && SessionRegistry::isStrictMode() && SessionRegistry::isAvailable()) {
            $strictSessionOk = $sid !== "" && SessionRegistry::isSessionActive($sid);
          }

          $status = $userData["user_status"] ?? $userData["status"] ?? "";
          if ($strictSessionOk && (in_array($status, ["active", "1", 1, true], true) || empty($status))) {
            $userId = $userData["id"] ?? $userData["user_id"] ?? null;
            if ($userId) {
              $dbUser = UserModels::findById($userId);
              if ($dbUser && in_array($dbUser["status"] ?? "", ["active", "1", 1, true], true)) {
                unset($dbUser["password"]);
                self::$bearerUser = $dbUser;
              }
            }
          }
        }
      }
    }

    if (!self::check()) {
      $uri = (string)(parse_url($_SERVER["REQUEST_URI"] ?? "/", PHP_URL_PATH) ?? "/");
      $isApiRoute = str_starts_with($uri, "/proyectos/")
        || str_starts_with($uri, "/usuario/")
        || str_starts_with($uri, "/admin");
      $isAjax = $isApiRoute
        || (!empty($_SERVER["HTTP_X_REQUESTED_WITH"]) && strtolower($_SERVER["HTTP_X_REQUESTED_WITH"]) === "xmlhttprequest")
        || str_contains($_SERVER["HTTP_ACCEPT"] ?? "", "application/json")
        || str_contains($_SERVER["CONTENT_TYPE"] ?? "", "application/json");

      if ($isAjax) {
        ResponseModule::json([
          "status"  => "error",
          "message" => "No autenticado. Por favor inicia sesión."
        ], 401);
        return null;
      }

      ResponseModule::redirect("/", "Inicia sesión para acceder.", 1);
      return null;
    }

    return $next($requestData);
  }
}
