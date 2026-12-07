<?php

namespace App\Models;

use Base\Builder\Builder;
use PDO;

/**
 * Modelo para la galería de paletas curadas de inspiración.
 */
class CuratedPaletteModels extends Builder
{
  protected $table = "curated_palettes";
  protected array $fillable = [
    "title",
    "category",
    "seeds_json",
    "harmony_key",
    "combine_mode",
    "is_premium",
    "sort_order",
    "created_at"
  ];

  /**
   * Obtiene las paletas curadas ordenadas, con filtro opcional por categoría.
   *
   * @param string|null $category Categoría opcional (saas, editorial, neon, nature, minimal).
   * @param PDO|null $pdo Conexión PDO opcional.
   * @return array<int, array<string, mixed>>
   */
  public static function getAll(?string $category = null, ?PDO $pdo = null): array
  {
    $instance = new self(null, $pdo);
    if (!$instance->table_exist("curated_palettes")) {
      return [];
    }

    $instance->select("*");
    if ($category !== null && trim($category) !== "" && $category !== "all") {
      $instance->where("category", strtolower(trim($category)));
    }
    $rows = $instance->orderBy("sort_order", "ASC")->orderBy("id", "ASC")->get();

    if (!is_array($rows)) {
      return [];
    }

    return array_map(static function (array $row): array {
      $seeds = json_decode((string)($row["seeds_json"] ?? "[]"), true);
      return [
        "id"           => (int)$row["id"],
        "title"        => (string)$row["title"],
        "category"     => (string)$row["category"],
        "seeds"        => is_array($seeds) ? $seeds : [],
        "harmony_key"  => (string)($row["harmony_key"] ?? "analogous"),
        "combine_mode" => (string)($row["combine_mode"] ?? "single"),
        "is_premium"   => (int)($row["is_premium"] ?? 0) === 1,
        "sort_order"   => (int)($row["sort_order"] ?? 0),
      ];
    }, $rows);
  }
}
