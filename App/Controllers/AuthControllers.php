<?php

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Models\LogModels;
use App\Models\UserModels;
use App\Requests\LoginRequest;
use App\Requests\RegisterRequest;
use App\Requests\UpdateColorSystemRequest;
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

    if ($dbUser) {
      Session::create_user_session($dbUser, ["password"]);
    } elseif (isset($_SESSION["user"])) {
      $_SESSION["user"]["color_system"] = $colorSystem;
    }

    $jwtUser = $dbUser;
    if (is_array($jwtUser)) {
      unset($jwtUser["password"]);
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
        "id"           => $userId,
        "username"     => $user["username"] ?? "",
        "email"        => $user["email"] ?? "",
        "color_system" => $colorSystem,
      ],
      "color_system" => $colorSystem,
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
    $registeredUser = UserModels::findById($userId);
    if ($registeredUser) {
      Session::create_user_session($registeredUser, ["password"]);
    }

    $jwtRegUser = $registeredUser;
    if (is_array($jwtRegUser)) {
      unset($jwtRegUser["password"]);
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
        "id"           => (int)$userId,
        "username"     => $username,
        "email"        => $email,
        "color_system" => $colorSystem,
      ],
      "color_system" => $colorSystem,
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
}
