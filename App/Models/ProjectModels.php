<?php

namespace App\Models;

use Base\Builder\Builder;

/**
 * Model for user color projects and base seed colors.
 */
class ProjectModels extends Builder
{
  protected $table = "projects";
  protected array $fillable = [
    "user_id",
    "project_name",
    "hex_color",
    "seeds_json",
    "harmony_key",
    "combine_mode",
    "color_engine",
    "variations",
    "folder",
    "tags_json",
    "notes",
    "is_favorite",
    "created_at",
    "updated_at"
  ];

  /**
   * Verifica si la tabla `projects` cuenta con las columnas extendidas (post-migración 003).
   *
   * @return bool
   */
  private static function hasExtendedColumns(): bool
  {
    $instance = new self();
    $pdo = $instance->pdo_conexion();
    if (!$pdo) {
      return false;
    }

    $driver = strtolower((string)$pdo->getAttribute(\PDO::ATTR_DRIVER_NAME));
    if ($driver === "sqlite") {
      $rows = $instance->rawQuery("PRAGMA table_info(projects)");
      foreach ($rows as $row) {
        if (($row["name"] ?? "") === "seeds_json") {
          return true;
        }
      }
      return false;
    }

    if ($driver === "pgsql") {
      $rows = $instance->rawQuery(
        "SELECT column_name FROM information_schema.columns WHERE table_name = ? AND column_name = ?",
        ["projects", "seeds_json"]
      );
      return !empty($rows);
    }

    $rows = $instance->rawQuery("SHOW COLUMNS FROM projects LIKE ?", ["seeds_json"]);
    return !empty($rows);
  }

  /**
   * Normaliza un color HEX a formato #RRGGBB o #RGB en mayúsculas.
   *
   * @param string $hexColor Color HEX crudo.
   * @return string
   */
  private static function normalizeHex(string $hexColor): string
  {
    $hex = strtoupper(trim($hexColor));
    if (!str_starts_with($hex, "#")) {
      $hex = "#" . $hex;
    }
    return $hex;
  }

  /**
   * Saves a new project record with its base HEX color and optional multi-seed metadata.
   *
   * @param int|string $userId User identifier.
   * @param string $projectName Project name.
   * @param string $hexColor Base color in HEX format (e.g., #C42127).
   * @param array<string, mixed> $extra Optional extended fields (seeds_json, harmony_key, etc.).
   * @return int|string|false Created project ID or false on failure.
   */
  public static function saveProject(int|string $userId, string $projectName, string $hexColor, array $extra = []): int|string|false
  {
    $instance = new self();
    $projectName = trim($projectName);
    $hexColor = self::normalizeHex($hexColor);

    $insertData = [
      "user_id"      => (int)$userId,
      "project_name" => $projectName,
      "hex_color"    => $hexColor,
      "created_at"   => date("Y-m-d H:i:s")
    ];

    if (self::hasExtendedColumns()) {
      $insertData["seeds_json"] = $extra["seeds_json"] ?? json_encode([["hex" => $hexColor, "role" => "primary"]]);
      $insertData["harmony_key"] = (string)($extra["harmony_key"] ?? "analogous");
      $insertData["combine_mode"] = (string)($extra["combine_mode"] ?? "single");
      $insertData["color_engine"] = (string)($extra["color_engine"] ?? "hsv");
      $insertData["variations"] = max(6, min(20, (int)($extra["variations"] ?? 6)));
      $insertData["folder"] = isset($extra["folder"]) && trim((string)$extra["folder"]) !== "" ? trim((string)$extra["folder"]) : null;
      $insertData["tags_json"] = $extra["tags_json"] ?? json_encode([]);
      $insertData["notes"] = isset($extra["notes"]) && trim((string)$extra["notes"]) !== "" ? trim((string)$extra["notes"]) : null;
      $insertData["is_favorite"] = !empty($extra["is_favorite"]) ? 1 : 0;
    }

    return $instance->create($insertData);
  }

  /**
   * Cuenta el total de proyectos guardados por un usuario.
   *
   * @param int|string $userId ID del usuario.
   * @return int Cantidad de proyectos.
   */
  public static function countByUserId(int|string $userId): int
  {
    $instance = new self();
    return $instance->where("user_id", (string)(int)$userId)->countRows();
  }

  /**
   * Retrieves all projects for a specific user.
   *
   * @param int|string $userId User identifier.
   * @return array List of projects sorted by ID descending.
   */
  public static function getByUserId(int|string $userId): array
  {
    $instance = new self();
    $results = $instance->select("*")
      ->where("user_id", (string)$userId)
      ->orderBy("id", "DESC")
      ->get();

    return is_array($results) ? $results : [];
  }

  /**
   * Retrieves a single project by ID verifying user ownership.
   *
   * @param int|string $id Project ID.
   * @param int|string $userId User ID.
   * @return array|null Project record or null if not found.
   */
  public static function getById(int|string $id, int|string $userId): ?array
  {
    $instance = new self();
    $result = $instance->select("*")
      ->where("id", (string)$id)
      ->where("user_id", (string)$userId)
      ->get_one();

    if ($result && isset($result[0]) && is_array($result[0])) {
      return $result[0];
    }
    return null;
  }

  /**
   * Updates an existing project's name or base color.
   *
   * @param int|string $id Project ID.
   * @param int|string $userId User ID.
   * @param string $projectName Project name.
   * @param string $hexColor Base HEX color.
   * @return bool True on success.
   */
  public static function updateProject(int|string $id, int|string $userId, string $projectName, string $hexColor): bool
  {
    $project = self::getById($id, $userId);
    if (!$project) {
      return false;
    }

    $hexColor = strtoupper(trim($hexColor));
    if (!str_starts_with($hexColor, "#")) {
      $hexColor = "#" . $hexColor;
    }

    $instance = new self();
    $instance->update("id", (string)$id, [
      "project_name" => trim($projectName),
      "hex_color"    => $hexColor,
      "updated_at"   => date("Y-m-d H:i:s")
    ]);

    return true;
  }

  /**
   * Actualiza campos extendidos de un proyecto verificando propiedad del usuario.
   *
   * @param int|string $id ID del proyecto.
   * @param int|string $userId ID del usuario propietario.
   * @param array<string, mixed> $data Campos permitidos a actualizar.
   * @return bool True si se actualizó.
   */
  public static function updateProjectExtended(int|string $id, int|string $userId, array $data): bool
  {
    $project = self::getById($id, $userId);
    if (!$project) {
      return false;
    }

    $payload = ["updated_at" => date("Y-m-d H:i:s")];
    if (isset($data["project_name"]) && trim((string)$data["project_name"]) !== "") {
      $payload["project_name"] = trim((string)$data["project_name"]);
    }
    if (isset($data["hex_color"]) && trim((string)$data["hex_color"]) !== "") {
      $payload["hex_color"] = self::normalizeHex((string)$data["hex_color"]);
    }

    if (self::hasExtendedColumns()) {
      foreach (["seeds_json", "harmony_key", "combine_mode", "color_engine", "folder", "tags_json", "notes"] as $field) {
        if (array_key_exists($field, $data)) {
          $payload[$field] = $data[$field];
        }
      }
      if (array_key_exists("variations", $data)) {
        $payload["variations"] = max(6, min(20, (int)$data["variations"]));
      }
      if (array_key_exists("is_favorite", $data)) {
        $payload["is_favorite"] = !empty($data["is_favorite"]) ? 1 : 0;
      }
    }

    $instance = new self();
    $instance->update("id", (string)$id, $payload);
    return true;
  }

  /**
   * Deletes a project owned by the user.
   *
   * @param int|string $id Project ID.
   * @param int|string $userId User ID.
   * @return bool True if deleted successfully.
   */
  public static function deleteProject(int|string $id, int|string $userId): bool
  {
    $project = self::getById($id, $userId);
    if (!$project) {
      return false;
    }

    $instance = new self();
    $instance->delete("id", (string)$id);
    return true;
  }
}
