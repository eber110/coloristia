<?php

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Middleware\CapabilityMiddleware;
use App\Models\CuratedPaletteModels;
use App\Models\RoleModels;
use Base\Control\Control;
use Base\Module\ResponseModule;
use Core\Request;

/**
 * Controlador para servir la Galería de Paletas Curadas de inspiración.
 */
class CuratedControllers extends Control
{
  /**
   * Permite activar o desactivar el modo de visibilidad pública desde pruebas automatizadas.
   *
   * @var bool|null
   */
  public static ?bool $overridePremiumEnabled = null;

  /**
   * Lista paletas curadas filtradas opcionalmente por categoría.
   * Cuando `PREMIUM_ENABLED` es `false` (modo Premium dormido):
   * - Usuarios registrados acceden a todas las paletas curadas sin bloqueos ni badges Pro.
   * - Visitantes no registrados solo reciben las paletas base gratuitas.
   *
   * @return void
   */
  public function list(): void
  {
    $category = Request::current()->input("category");
    $category = is_string($category) ? strtolower(trim($category)) : null;

    $premiumEnabled = self::$overridePremiumEnabled ?? RoleModels::isPremiumEnabled();
    $isLoggedIn = AuthMiddleware::check();
    $userId = $isLoggedIn ? AuthMiddleware::id() : null;
    $uid = is_numeric($userId) && (int)$userId > 0 ? (int)$userId : null;

    if ($premiumEnabled) {
      $dbSummary = RoleModels::getUserRoleSummary($uid);
      $hasFullAccess = !empty($dbSummary["is_premium"]) || in_array("mode.premium", $dbSummary["capabilities"], true);
    } else {
      $hasFullAccess = $isLoggedIn || CapabilityMiddleware::hasCapability("admin.access");
    }

    $items = CuratedPaletteModels::getAll($category);

    if (!$premiumEnabled && !$hasFullAccess) {
      $items = array_values(array_filter($items, static fn(array $item): bool => empty($item["is_premium"])));
    }

    $palettes = array_map(static function (array $item) use ($hasFullAccess, $premiumEnabled): array {
      if ($premiumEnabled) {
        $item["locked"] = !empty($item["is_premium"]) && !$hasFullAccess;
      } else {
        $item["is_premium"] = false;
        $item["locked"] = false;
      }
      return $item;
    }, $items);

    ResponseModule::json([
      "status"          => "success",
      "is_premium"      => $hasFullAccess,
      "premium_enabled" => $premiumEnabled,
      "palettes"        => $palettes,
    ]);
  }
}
