<?php

namespace App\Controllers;

use App\Middleware\CapabilityMiddleware;
use App\Models\CuratedPaletteModels;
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
   * Cuando `PREMIUM_ENABLED` es `false` y el usuario no es admin, oculta las paletas Pro y cualquier indicador de bloqueo.
   *
   * @return void
   */
  public function list(): void
  {
    $category = Request::current()->input("category");
    $category = is_string($category) ? strtolower(trim($category)) : null;

    $premiumEnabled = self::$overridePremiumEnabled ?? (defined("PREMIUM_ENABLED") ? (bool)PREMIUM_ENABLED : false);
    $isAdmin = CapabilityMiddleware::hasCapability("admin.access");
    $hasPremium = $isAdmin ? CapabilityMiddleware::hasCapability("mode.premium") : ($premiumEnabled && CapabilityMiddleware::hasCapability("mode.premium"));
    $showLockedItems = $premiumEnabled || $isAdmin;

    $items = CuratedPaletteModels::getAll($category);

    if (!$showLockedItems) {
      $items = array_values(array_filter($items, static fn(array $item): bool => empty($item["is_premium"])));
    }

    $palettes = array_map(static function (array $item) use ($hasPremium, $showLockedItems): array {
      if ($showLockedItems) {
        $item["locked"] = $item["is_premium"] && !$hasPremium;
      } else {
        $item["is_premium"] = false;
        $item["locked"] = false;
      }
      return $item;
    }, $items);

    ResponseModule::json([
      "status"          => "success",
      "is_premium"      => $hasPremium,
      "premium_enabled" => $premiumEnabled,
      "palettes"        => $palettes,
    ]);
  }
}
