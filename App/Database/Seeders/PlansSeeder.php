<?php

namespace App\Database\Seeders;

use App\Models\RoleModels;
use Base\Builder\Builder;
use PDO;

/**
 * Siembra los planes comerciales base preparados para futura pasarela de pagos.
 */
class PlansSeeder
{
  /**
   * Ejecuta la carga inicial de planes de forma idempotente.
   *
   * @param PDO $pdo Conexión PDO activa.
   * @param string $driver Controlador SQL.
   * @return void
   */
  public function run(PDO $pdo, string $driver): void
  {
    $subscriberRole = RoleModels::getRoleBySlug("subscriber", $pdo);
    $premiumRole = RoleModels::getRoleBySlug("premium", $pdo);
    if (!$subscriberRole || !$premiumRole) {
      return;
    }

    $now = date("Y-m-d H:i:s");
    $plans = [
      [
        "slug"             => "free",
        "name"             => "Estándar (Gratis)",
        "description"      => "Generador armónico HSV, 6–8 seeds, combinador básico de 2 colores y exportación CSS/Tailwind/JSON.",
        "role_id"          => (int)$subscriberRole["id"],
        "price_cents"      => 0,
        "currency"         => "USD",
        "billing_interval" => "free",
        "features_json"    => json_encode([
          "Motor HSV + 12 armonías",
          "Hasta 8 seeds + combinador básico 2 colores",
          "Tiras verticales con Lock",
          "Exportación CSS, Tailwind v3 y JSON",
        ], JSON_UNESCAPED_UNICODE),
        "is_active"        => 1,
      ],
      [
        "slug"             => "premium_monthly",
        "name"             => "Estudio Pro Mensual",
        "description"      => "Acceso total al motor OKLCH, compositor multi-semilla, 5 vistas interactivas, extractor pro y tokens Figma.",
        "role_id"          => (int)$premiumRole["id"],
        "price_cents"      => 900,
        "currency"         => "USD",
        "billing_interval" => "month",
        "features_json"    => json_encode([
          "Motor perceptual OKLCH + hasta 20 variaciones",
          "Compositor 3+ seeds con armonización cruzada",
          "Rueda SVG, Live UI Mockup, Matriz WCAG y Daltonismo",
          "Tailwind v4, SCSS, Figma Tokens, SVG y PNG",
        ], JSON_UNESCAPED_UNICODE),
        "is_active"        => 0,
      ],
      [
        "slug"             => "premium_yearly",
        "name"             => "Estudio Pro Anual",
        "description"      => "Plan anual con descuento sobre Estudio Pro Mensual.",
        "role_id"          => (int)$premiumRole["id"],
        "price_cents"      => 7900,
        "currency"         => "USD",
        "billing_interval" => "year",
        "features_json"    => json_encode([
          "Todo lo incluido en Estudio Pro Mensual",
          "2 meses gratis al año",
          "Proyectos multi-semilla ilimitados con carpetas y etiquetas",
        ], JSON_UNESCAPED_UNICODE),
        "is_active"        => 0,
      ],
    ];

    $planBuilder = (new Builder("plans", $pdo))->fillable([
      "slug",
      "name",
      "description",
      "role_id",
      "price_cents",
      "currency",
      "billing_interval",
      "features_json",
      "is_active",
      "created_at",
      "updated_at",
    ]);

    foreach ($plans as $plan) {
      $existing = $planBuilder->select("id")->where("slug", $plan["slug"])->get_one();
      if ($existing && isset($existing[0]["id"])) {
        $planBuilder->update("id", (string)$existing[0]["id"], array_merge($plan, ["updated_at" => $now]));
      } else {
        $planBuilder->create(array_merge($plan, ["created_at" => $now]));
      }
    }
  }
}
