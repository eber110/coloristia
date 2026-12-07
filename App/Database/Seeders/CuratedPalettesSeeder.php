<?php

namespace App\Database\Seeders;

use Base\Builder\Builder;
use PDO;

/**
 * Siembra la colección inicial de paletas curadas para la Galería de Inspiración.
 */
class CuratedPalettesSeeder
{
  /**
   * Ejecuta la carga inicial de paletas curadas de forma idempotente.
   *
   * @param PDO $pdo Conexión PDO activa.
   * @param string $driver Controlador SQL.
   * @return void
   */
  public function run(PDO $pdo, string $driver): void
  {
    $now = date("Y-m-d H:i:s");

    $palettes = [
      [
        "title"        => "Linear Midnight SaaS",
        "category"     => "saas",
        "seeds_json"   => json_encode([["hex" => "#5E6AD2", "role" => "primary"], ["hex" => "#26B5CE", "role" => "accent"]]),
        "harmony_key"  => "analogous",
        "combine_mode" => "roles",
        "is_premium"   => 0,
        "sort_order"   => 1,
      ],
      [
        "title"        => "Stripe Indigo Pulse",
        "category"     => "saas",
        "seeds_json"   => json_encode([["hex" => "#635BFF", "role" => "primary"], ["hex" => "#00D4B6", "role" => "secondary"], ["hex" => "#FF7A59", "role" => "accent"]]),
        "harmony_key"  => "triad",
        "combine_mode" => "cross",
        "is_premium"   => 1,
        "sort_order"   => 2,
      ],
      [
        "title"        => "Editorial Terracota",
        "category"     => "editorial",
        "seeds_json"   => json_encode([["hex" => "#C45B3B", "role" => "primary"], ["hex" => "#2E403B", "role" => "secondary"]]),
        "harmony_key"  => "complementary",
        "combine_mode" => "bridge",
        "is_premium"   => 0,
        "sort_order"   => 3,
      ],
      [
        "title"        => "Revista Kinfolk",
        "category"     => "editorial",
        "seeds_json"   => json_encode([["hex" => "#8C6D56", "role" => "primary"], ["hex" => "#D8C3A5", "role" => "secondary"], ["hex" => "#3E4A3D", "role" => "accent"]]),
        "harmony_key"  => "split_complementary",
        "combine_mode" => "roles",
        "is_premium"   => 1,
        "sort_order"   => 4,
      ],
      [
        "title"        => "Cyber Tokyo Neon",
        "category"     => "neon",
        "seeds_json"   => json_encode([["hex" => "#FF2E93", "role" => "primary"], ["hex" => "#00F5D4", "role" => "accent"]]),
        "harmony_key"  => "complementary",
        "combine_mode" => "bridge",
        "is_premium"   => 0,
        "sort_order"   => 5,
      ],
      [
        "title"        => "Synthwave Volt",
        "category"     => "neon",
        "seeds_json"   => json_encode([["hex" => "#7B2CBF", "role" => "primary"], ["hex" => "#FF006E", "role" => "secondary"], ["hex" => "#3A86FF", "role" => "accent"]]),
        "harmony_key"  => "triad",
        "combine_mode" => "cross",
        "is_premium"   => 1,
        "sort_order"   => 6,
      ],
      [
        "title"        => "Bosque Patagónico",
        "category"     => "nature",
        "seeds_json"   => json_encode([["hex" => "#2D6A4F", "role" => "primary"], ["hex" => "#95D5B2", "role" => "secondary"]]),
        "harmony_key"  => "monochromatic",
        "combine_mode" => "single",
        "is_premium"   => 0,
        "sort_order"   => 7,
      ],
      [
        "title"        => "Atardecer Atacama",
        "category"     => "nature",
        "seeds_json"   => json_encode([["hex" => "#E76F51", "role" => "primary"], ["hex" => "#264653", "role" => "secondary"], ["hex" => "#E9C46A", "role" => "accent"]]),
        "harmony_key"  => "tetrad",
        "combine_mode" => "roles",
        "is_premium"   => 1,
        "sort_order"   => 8,
      ],
      [
        "title"        => "Swiss Minimalist",
        "category"     => "minimal",
        "seeds_json"   => json_encode([["hex" => "#1D3557", "role" => "primary"], ["hex" => "#E63946", "role" => "accent"]]),
        "harmony_key"  => "complementary",
        "combine_mode" => "roles",
        "is_premium"   => 0,
        "sort_order"   => 9,
      ],
      [
        "title"        => "Nordic Slate Pro",
        "category"     => "minimal",
        "seeds_json"   => json_encode([["hex" => "#334155", "role" => "primary"], ["hex" => "#0EA5E9", "role" => "secondary"], ["hex" => "#F59E0B", "role" => "accent"]]),
        "harmony_key"  => "split_complementary",
        "combine_mode" => "cross",
        "is_premium"   => 1,
        "sort_order"   => 10,
      ],
    ];

    $builder = (new Builder("curated_palettes", $pdo))->fillable([
      "title",
      "category",
      "seeds_json",
      "harmony_key",
      "combine_mode",
      "is_premium",
      "sort_order",
      "created_at",
    ]);

    foreach ($palettes as $item) {
      $existing = $builder->select("id")->where("title", $item["title"])->get_one();
      if ($existing && isset($existing[0]["id"])) {
        $builder->update("id", (string)$existing[0]["id"], $item);
      } else {
        $builder->create(array_merge($item, ["created_at" => $now]));
      }
    }
  }
}
