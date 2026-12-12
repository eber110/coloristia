<?php

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Middleware\CapabilityMiddleware;
use App\Models\LogModels;
use App\Models\RoleModels;
use App\Models\UserModels;
use App\Requests\LoginRequest;
use App\Requests\RegisterRequest;
use App\Requests\UpdateColorSystemRequest;
use App\Requests\UpdatePreferencesRequest;
use Base\Control\Control;
use Base\Module\AuthModule;
use Base\Module\CookieModule;
use Base\Module\ResponseModule;
use Base\Module\SecurityModule;
use Base\Module\Session;
use Base\Module\TokenModule;

/**
 * Controlador de autenticación, registro y preferencias del sistema de color.
 */
class AuthControllers extends Control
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
   * Procesa el inicio de sesión del usuario.
   *
   * @param mixed $requestData Datos de la solicitud actual.
   * @return void
   */
  public function login(mixed $requestData = null): void
  {
    if (PHP_SAPI !== "cli" && session_status() === PHP_SESSION_NONE) {
      Session::start();
    }

    $input = $this->resolveInput($requestData);

    if (!SecurityModule::verifyCsrf(false, null, $input)) {
      ResponseModule::json([
        "status"  => "error",
        "message" => "Token de seguridad inválido o expirado. Recarga la página.",
      ], 403);
      return;
    }

    $request = new LoginRequest();
    $validation = $request->validate([
      "identifier" => trim((string)($input["identifier"] ?? "")),
      "password"   => (string)($input["password"] ?? ""),
    ]);

    if (!$validation["valid"]) {
      ResponseModule::json([
        "status"  => "error",
        "message" => $this->firstValidationError($validation["errors"], "Debes ingresar tu usuario/correo y contraseña."),
        "errors"  => $validation["errors"],
      ], 422);
      return;
    }

    $identifier = $validation["validated"]["identifier"];
    $password = $validation["validated"]["password"];

    $column = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? "email" : "username";
    $attempt = AuthModule::attempt($identifier, $password, "users", $column, "password");

    if (!$attempt) {
      LogModels::record("warning", "auth.failed", "Failed login attempt for identifier: {$identifier}");
      ResponseModule::json([
        "status"  => "error",
        "message" => "Credenciales incorrectas. Verifica tus datos.",
      ], 401);
      return;
    }

    $user = AuthModule::user();
    $userId = AuthModule::id();
    $dbUser = UserModels::findById($userId);
    $colorSystem = $dbUser["color_system"] ?? "hex";
    $roleSummary = RoleModels::getEffectiveRoleSummary(is_numeric($userId) ? (int)$userId : null);

    if ($dbUser) {
      $dbUser["roles"] = $roleSummary["roles"];
      $dbUser["capabilities"] = $roleSummary["capabilities"];
      Session::create_user_session($dbUser, ["password"]);
    } elseif (isset($_SESSION["user"])) {
      $_SESSION["user"]["color_system"] = $colorSystem;
      $_SESSION["user"]["roles"] = $roleSummary["roles"];
      $_SESSION["user"]["capabilities"] = $roleSummary["capabilities"];
    }

    $jwtUser = $dbUser;
    if (is_array($jwtUser)) {
      unset($jwtUser["password"]);
      $jwtUser["roles"] = $roleSummary["roles"];
      $jwtUser["capabilities"] = $roleSummary["capabilities"];
    }
    $jwtToken = (class_exists(TokenModule::class) && $jwtUser)
      ? TokenModule::configJWT($jwtUser)
      : null;

    LogModels::record("info", "auth.login", "User successfully authenticated: " . ($user["username"] ?? ""), null, (int)$userId);

    ResponseModule::json([
      "status"       => "success",
      "message"      => "¡Bienvenido de vuelta, " . ($user["username"] ?? "") . "!",
      "token"        => $jwtToken,
      "user"         => [
        "id"               => $userId,
        "username"         => $user["username"] ?? "",
        "email"            => $user["email"] ?? "",
        "color_system"     => $colorSystem,
        "preferred_mode"   => $dbUser["preferred_mode"] ?? "standard",
        "preferred_engine" => $dbUser["preferred_engine"] ?? "hsv",
        "preferred_view"   => $dbUser["preferred_view"] ?? "columns",
        "roles"            => $roleSummary["roles"],
        "capabilities"     => $roleSummary["capabilities"],
        "is_premium"       => $roleSummary["is_premium"],
        "is_admin"         => $roleSummary["is_admin"],
        "has_full_studio"  => $roleSummary["has_full_studio"],
      ],
      "color_system" => $colorSystem,
      "roles"        => $roleSummary["roles"],
      "capabilities" => $roleSummary["capabilities"],
    ]);
  }

  /**
   * Registra una nueva cuenta de usuario.
   *
   * @param mixed $requestData Datos de la solicitud actual.
   * @return void
   */
  public function register(mixed $requestData = null): void
  {
    if (PHP_SAPI !== "cli" && session_status() === PHP_SESSION_NONE) {
      Session::start();
    }

    $input = $this->resolveInput($requestData);

    if (!SecurityModule::verifyCsrf(false, null, $input)) {
      ResponseModule::json([
        "status"  => "error",
        "message" => "Token de seguridad inválido o expirado.",
      ], 403);
      return;
    }

    $normalizedInput = [
      "username"     => trim((string)($input["username"] ?? "")),
      "email"        => strtolower(trim((string)($input["email"] ?? ""))),
      "password"     => (string)($input["password"] ?? ""),
      "color_system" => strtolower(trim((string)($input["color_system"] ?? "hex"))),
    ];

    $request = new RegisterRequest();
    $validation = $request->validate($normalizedInput);

    if (!$validation["valid"]) {
      ResponseModule::json([
        "status"  => "error",
        "message" => $this->firstValidationError($validation["errors"], "Los datos de registro no son válidos."),
        "errors"  => $validation["errors"],
      ], 422);
      return;
    }

    $username = $validation["validated"]["username"];
    $email = $validation["validated"]["email"];
    $password = $validation["validated"]["password"];
    $colorSystem = $normalizedInput["color_system"];

    if (UserModels::usernameExists($username)) {
      ResponseModule::json([
        "status"  => "error",
        "message" => "Ese nombre de usuario ya está en uso.",
      ], 409);
      return;
    }

    if (UserModels::emailExists($email)) {
      ResponseModule::json([
        "status"  => "error",
        "message" => "Ese correo electrónico ya está registrado.",
      ], 409);
      return;
    }

    $validSystems = ["hex", "rgb", "hsl", "hsv", "cmyk"];
    if (!in_array($colorSystem, $validSystems, true)) {
      $colorSystem = "hex";
    }

    $passwordHash = AuthModule::hashPassword($password);

    $userId = UserModels::registerUser([
      "username"     => $username,
      "email"        => $email,
      "password"     => $passwordHash,
      "color_system" => $colorSystem,
    ]);

    if (!$userId) {
      LogModels::record("error", "auth.register_error", "Failed to register user: {$username}");
      ResponseModule::json([
        "status"  => "error",
        "message" => "No se pudo completar el registro. Intenta nuevamente.",
      ], 500);
      return;
    }

    AuthModule::loginUsingId($userId);
    $roleSummary = RoleModels::getEffectiveRoleSummary((int)$userId);
    $registeredUser = UserModels::findById($userId);
    if ($registeredUser) {
      $registeredUser["roles"] = $roleSummary["roles"];
      $registeredUser["capabilities"] = $roleSummary["capabilities"];
      Session::create_user_session($registeredUser, ["password"]);
    }

    $jwtRegUser = $registeredUser;
    if (is_array($jwtRegUser)) {
      unset($jwtRegUser["password"]);
      $jwtRegUser["roles"] = $roleSummary["roles"];
      $jwtRegUser["capabilities"] = $roleSummary["capabilities"];
    }
    $jwtToken = (class_exists(TokenModule::class) && $jwtRegUser)
      ? TokenModule::configJWT($jwtRegUser)
      : null;

    LogModels::record("info", "auth.register", "New user registered: {$username}", null, (int)$userId);

    ResponseModule::json([
      "status"       => "success",
      "message"      => "¡Cuenta creada exitosamente! Bienvenido, {$username}.",
      "token"        => $jwtToken,
      "user"         => [
        "id"               => (int)$userId,
        "username"         => $username,
        "email"            => $email,
        "color_system"     => $colorSystem,
        "preferred_mode"   => $registeredUser["preferred_mode"] ?? "standard",
        "preferred_engine" => $registeredUser["preferred_engine"] ?? "hsv",
        "preferred_view"   => $registeredUser["preferred_view"] ?? "columns",
        "roles"            => $roleSummary["roles"],
        "capabilities"     => $roleSummary["capabilities"],
        "is_premium"       => $roleSummary["is_premium"],
        "is_admin"         => $roleSummary["is_admin"],
        "has_full_studio"  => $roleSummary["has_full_studio"],
      ],
      "color_system" => $colorSystem,
      "roles"        => $roleSummary["roles"],
      "capabilities" => $roleSummary["capabilities"],
    ]);
  }

  /**
   * Cierra la sesión activa del usuario.
   *
   * @return void
   */
  public function logout(): void
  {
    if (PHP_SAPI !== "cli" && session_status() === PHP_SESSION_NONE) {
      Session::start();
    }

    if (AuthModule::check()) {
      $userId = AuthModule::id();
      LogModels::record("info", "auth.logout", "User logged out", null, (int)$userId);
      AuthModule::logout();
    }

    Session::session_end_all();
    if (class_exists(CookieModule::class)) {
      CookieModule::delete("auth_token");
    }

    $isAjax = (!empty($_SERVER["HTTP_X_REQUESTED_WITH"]) && strtolower($_SERVER["HTTP_X_REQUESTED_WITH"]) === "xmlhttprequest")
      || str_contains($_SERVER["HTTP_ACCEPT"] ?? "", "application/json");

    if ($isAjax) {
      ResponseModule::json([
        "status"  => "success",
        "message" => "Sesión cerrada correctamente.",
      ]);
      return;
    }

    ResponseModule::redirect("/", "Has cerrado sesión correctamente.", 0);
  }

  /**
   * Actualiza la preferencia del sistema de color del usuario autenticado.
   *
   * @param mixed $requestData Datos de la solicitud actual.
   * @return void
   */
  public function updateColorSystem(mixed $requestData = null): void
  {
    if (PHP_SAPI !== "cli" && session_status() === PHP_SESSION_NONE) {
      Session::start();
    }

    if (!AuthMiddleware::check()) {
      ResponseModule::json([
        "status"  => "error",
        "message" => "Debes iniciar sesión para guardar tus preferencias.",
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

    $request = new UpdateColorSystemRequest();
    $validation = $request->validate([
      "color_system" => strtolower(trim((string)($input["color_system"] ?? ""))),
    ]);

    if (!$validation["valid"]) {
      ResponseModule::json([
        "status"  => "error",
        "message" => $this->firstValidationError($validation["errors"], "Sistema de color no soportado."),
        "errors"  => $validation["errors"],
      ], 422);
      return;
    }

    $colorSystem = $validation["validated"]["color_system"];
    $userId = AuthMiddleware::id();
    UserModels::updateColorSystem($userId, $colorSystem);

    if (isset($_SESSION["user"])) {
      $_SESSION["user"]["color_system"] = $colorSystem;
    }

    ResponseModule::json([
      "status"       => "success",
      "message"      => "Preferencia de sistema de color actualizada.",
      "color_system" => $colorSystem,
    ]);
  }

  /**
   * Actualiza preferencias extendidas de estudio (modo, motor, vista, sistema de color).
   *
   * @param mixed $requestData Datos de la solicitud actual.
   * @return void
   */
  public function updatePreferences(mixed $requestData = null): void
  {
    if (PHP_SAPI !== "cli" && session_status() === PHP_SESSION_NONE) {
      Session::start();
    }

    if (!AuthMiddleware::check()) {
      ResponseModule::json([
        "status"  => "error",
        "message" => "Debes iniciar sesión para guardar tus preferencias.",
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

    $request = new UpdatePreferencesRequest();
    $validation = $request->validate([
      "color_system"     => isset($input["color_system"]) ? strtolower(trim((string)$input["color_system"])) : null,
      "preferred_mode"   => isset($input["preferred_mode"]) ? strtolower(trim((string)$input["preferred_mode"])) : null,
      "preferred_engine" => isset($input["preferred_engine"]) ? strtolower(trim((string)$input["preferred_engine"])) : null,
      "preferred_view"   => isset($input["preferred_view"]) ? strtolower(trim((string)$input["preferred_view"])) : null,
    ]);

    if (!$validation["valid"]) {
      ResponseModule::json([
        "status"  => "error",
        "message" => $this->firstValidationError($validation["errors"], "Preferencias inválidas."),
        "errors"  => $validation["errors"],
      ], 422);
      return;
    }

    $validated = $validation["validated"];

    if (($validated["preferred_mode"] ?? null) === "premium" && !CapabilityMiddleware::hasCapability("mode.premium")) {
      ResponseModule::json([
        "status"              => "error",
        "message"             => "El Modo Premium requiere acceso al Estudio Pro.",
        "required_capability" => "mode.premium",
      ], 403);
      return;
    }

    if (($validated["preferred_engine"] ?? null) === "oklch" && !CapabilityMiddleware::hasCapability("engine.oklch")) {
      ResponseModule::json([
        "status"              => "error",
        "message"             => "El motor perceptual OKLCH requiere acceso al Estudio Pro.",
        "required_capability" => "engine.oklch",
      ], 403);
      return;
    }

    $userId = AuthMiddleware::id();
    UserModels::updatePreferences($userId, $validated);

    if (isset($_SESSION["user"])) {
      foreach (["color_system", "preferred_mode", "preferred_engine", "preferred_view"] as $key) {
        if (!empty($validated[$key])) {
          $_SESSION["user"][$key] = $validated[$key];
        }
      }
    }

    ResponseModule::json([
      "status"      => "success",
      "message"     => "Preferencias de estudio actualizadas.",
      "preferences" => array_filter($validated, static fn(mixed $v): bool => $v !== null && $v !== ""),
    ]);
  }
}
