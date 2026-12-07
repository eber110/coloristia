<?php

namespace App\Models;

use Base\Builder\Builder;

/**
 * Model for user entity and color system preferences.
 */
class UserModels extends Builder
{
  protected $table = "users";
  protected array $fillable = [
    "username",
    "email",
    "password",
    "color_system",
    "preferred_mode",
    "preferred_engine",
    "preferred_view",
    "status",
    "created_at",
    "updated_at"
  ];

  /**
   * Registers a new user in the database and assigns the default `subscriber` role when roles exist.
   *
   * @param array $data User registration data (username, email, password, color_system).
   * @return int|string|false Inserted user ID or false on failure.
   */
  public static function registerUser(array $data): int|string|false
  {
    $instance = new self();
    $insertData = [
      "username"     => trim($data["username"]),
      "email"        => strtolower(trim($data["email"])),
      "password"     => $data["password"],
      "color_system" => $data["color_system"] ?? "hex",
      "status"       => "active",
      "created_at"   => date("Y-m-d H:i:s")
    ];

    $userId = $instance->create($insertData);
    if ($userId && $instance->table_exist("roles") && $instance->table_exist("user_roles")) {
      RoleModels::assignRole($userId, "subscriber", "system");
    }

    return $userId;
  }

  /**
   * Finds a user by primary ID.
   *
   * @param int|string $id User ID.
   * @return array|null User record or null if not found.
   */
  public static function findById(int|string $id): ?array
  {
    $instance = new self();
    $result = $instance->select("*")->where("id", (string)$id)->get_one();

    if ($result && isset($result[0]) && is_array($result[0])) {
      return $result[0];
    }
    return null;
  }

  /**
   * Finds a user by email address.
   *
   * @param string $email User email address.
   * @return array|null User record or null if not found.
   */
  public static function findByEmail(string $email): ?array
  {
    $instance = new self();
    $result = $instance->select("*")->where("email", strtolower(trim($email)))->get_one();

    if ($result && isset($result[0]) && is_array($result[0])) {
      return $result[0];
    }
    return null;
  }

  /**
   * Finds a user by username.
   *
   * @param string $username Username string.
   * @return array|null User record or null if not found.
   */
  public static function findByUsername(string $username): ?array
  {
    $instance = new self();
    $result = $instance->select("*")->where("username", trim($username))->get_one();

    if ($result && isset($result[0]) && is_array($result[0])) {
      return $result[0];
    }
    return null;
  }

  /**
   * Updates user preferred color system.
   *
   * @param int|string $userId User ID.
   * @param string $colorSystem Preferred system (hex, rgb, hsl, hsv, cmyk).
   * @return bool True on success.
   */
  public static function updateColorSystem(int|string $userId, string $colorSystem): bool
  {
    $validSystems = ["hex", "rgb", "hsl", "hsv", "cmyk"];
    $colorSystem = strtolower(trim($colorSystem));
    if (!in_array($colorSystem, $validSystems, true)) {
      $colorSystem = "hex";
    }

    $instance = new self();
    $instance->update("id", (string)$userId, [
      "color_system" => $colorSystem,
      "updated_at"   => date("Y-m-d H:i:s")
    ]);

    return true;
  }

  /**
   * Actualiza preferencias extendidas de estudio del usuario (modo, motor, vista, sistema).
   *
   * @param int|string $userId ID del usuario.
   * @param array<string, mixed> $prefs Preferencias a actualizar.
   * @return bool True si se aplicaron cambios.
   */
  public static function updatePreferences(int|string $userId, array $prefs): bool
  {
    $updateData = ["updated_at" => date("Y-m-d H:i:s")];

    if (isset($prefs["color_system"])) {
      $validSystems = ["hex", "rgb", "hsl", "hsv", "cmyk", "oklch"];
      $cs = strtolower(trim((string)$prefs["color_system"]));
      if (in_array($cs, $validSystems, true)) {
        $updateData["color_system"] = $cs;
      }
    }

    if (isset($prefs["preferred_mode"])) {
      $mode = strtolower(trim((string)$prefs["preferred_mode"]));
      if (in_array($mode, ["standard", "premium"], true)) {
        $updateData["preferred_mode"] = $mode;
      }
    }

    if (isset($prefs["preferred_engine"])) {
      $engine = strtolower(trim((string)$prefs["preferred_engine"]));
      if (in_array($engine, ["hsv", "oklch"], true)) {
        $updateData["preferred_engine"] = $engine;
      }
    }

    if (isset($prefs["preferred_view"])) {
      $view = strtolower(trim((string)$prefs["preferred_view"]));
      if (in_array($view, ["columns", "strips", "wheel", "mockup", "matrix"], true)) {
        $updateData["preferred_view"] = $view;
      }
    }

    if (count($updateData) === 1) {
      return false;
    }

    $instance = new self();
    $instance->update("id", (string)$userId, $updateData);
    return true;
  }

  /**
   * Checks whether an email address is already registered.
   *
   * @param string $email Email address to check.
   * @return bool True if already exists.
   */
  public static function emailExists(string $email): bool
  {
    return self::findByEmail($email) !== null;
  }

  /**
   * Checks whether a username is already taken.
   *
   * @param string $username Username to check.
   * @return bool True if already exists.
   */
  public static function usernameExists(string $username): bool
  {
    return self::findByUsername($username) !== null;
  }
}
