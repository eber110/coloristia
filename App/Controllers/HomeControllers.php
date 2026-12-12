<?php

namespace App\Controllers;

use Base\Control\Control;
use Base\Module\AuthModule;
use App\Models\RoleModels;
use App\Models\SubscriptionModels;
use App\Models\UserModels;

/**
 * Controlador principal de la aplicación Coloristia.
 */
class HomeControllers extends Control
{
  /**
   * Renderiza la vista principal con el estado de sesión, roles aditivos, capacidades y preferencias del usuario.
   *
   * @return void
   */
  public function home(): void
  {
    $isLoggedIn = AuthModule::check();
    $user = null;
    $userId = null;
    $colorSystem = "hex";
    $preferredMode = "standard";
    $preferredEngine = "hsv";
    $preferredView = "columns";

    if ($isLoggedIn) {
      $user = AuthModule::user();
      $userId = AuthModule::id();

      if ($userId) {
        $dbUser = UserModels::findById($userId);
        if ($dbUser) {
          unset($dbUser["password"]);
          $user = array_merge($user ?? [], $dbUser);
          $colorSystem = $dbUser["color_system"] ?? "hex";
          $preferredMode = $dbUser["preferred_mode"] ?? "standard";
          $preferredEngine = $dbUser["preferred_engine"] ?? "hsv";
          $preferredView = $dbUser["preferred_view"] ?? "columns";
        }
      }
    }

    $roleSummary = RoleModels::getEffectiveRoleSummary(is_numeric($userId) ? (int)$userId : null);
    $premiumEnabled = RoleModels::isPremiumEnabled();
    $isAdmin = !empty($roleSummary["is_admin"]);

    if ($premiumEnabled) {
      // Modo Premium activo (pasarela / roles): solo usuarios con rol premium o admin acceden al estudio completo
      $hasPremiumEntitlement = !empty($roleSummary["is_premium"]);
      $activeMode = ($hasPremiumEntitlement && $preferredMode === "premium") ? "premium" : "standard";
      $hasFullStudio = $hasPremiumEntitlement && $activeMode === "premium";
      $showPremiumUi = true;
      $showStudioFeatures = true;
    } else {
      // Modo Premium dormido: todo usuario registrado obtiene todas las herramientas gratis sin badges/teasers Pro;
      // los visitantes no registrados ven únicamente las funciones básicas.
      $hasPremiumEntitlement = $isLoggedIn;
      $activeMode = $isLoggedIn ? "premium" : "standard";
      $hasFullStudio = $isLoggedIn;
      $showPremiumUi = false;
      $showStudioFeatures = $isLoggedIn;
    }

    if (!$hasFullStudio) {
      $preferredEngine = "hsv";
      if (!in_array($preferredView, ["columns", "strips"], true)) {
        $preferredView = "columns";
      }
    }

    $plans = $showPremiumUi ? SubscriptionModels::getPlans(true) : [];

    $siteUrl = defined("DOMAIN") ? rtrim((string)DOMAIN, "/") : "/";
    $title = "Coloristia — Generador Profesional de Paletas Cromáticas";
    $description = "Generador profesional de paletas cromáticas armónicas y escalables de 6 a 16 colores con reglas geométricas y accesibilidad WCAG.";

    $this->seo([
      "title"        => $title,
      "description"  => $description,
      "site_name"    => "Coloristia",
      "type"         => "website",
      "image"        => defined("IMG_OG") ? IMG_OG : "/App/Public/Img/Custom/img-og.webp",
      "image_width"  => 1200,
      "image_height" => 630,
      "link"         => defined("DOMAIN") ? DOMAIN : "/",
      "locale"       => "es_CL",
      "schema"       => [
        "@context"            => "https://schema.org",
        "@type"               => "WebApplication",
        "name"                => "Coloristia",
        "url"                 => $siteUrl,
        "description"         => $description,
        "applicationCategory" => "DesignApplication",
        "operatingSystem"     => "All",
        "inLanguage"          => "es",
        "offers"              => [
          "@type"         => "Offer",
          "price"         => "0",
          "priceCurrency" => "USD",
        ],
      ],
    ]);

    if (!$isLoggedIn) {
      $this->cacheView(3600);
    }

    $this->view("Home.home", [
      "user"               => $user,
      "isLoggedIn"         => $isLoggedIn,
      "colorSystem"        => $colorSystem,
      "roles"              => ($showPremiumUi || $isAdmin) ? $roleSummary["roles"] : [$isLoggedIn ? "subscriber" : "guest"],
      "capabilities"       => $roleSummary["capabilities"],
      "roleName"           => ($showPremiumUi || $isAdmin) ? $roleSummary["role_name"] : ($isLoggedIn ? "Usuario" : "Invitado"),
      "isPremium"          => $hasPremiumEntitlement,
      "isAdmin"            => $isAdmin,
      "premiumEnabled"     => $premiumEnabled,
      "showPremiumUi"      => $showPremiumUi,
      "showStudioFeatures" => $showStudioFeatures,
      "hasFullStudio"      => $hasFullStudio,
      "activeMode"         => $activeMode,
      "preferredEngine"    => $preferredEngine,
      "preferredView"      => $preferredView,
      "plans"              => $plans,
    ]);
  }
}
