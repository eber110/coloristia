<?php

namespace App\Controllers;

use Base\Control\Control;
use Base\Module\AuthModule;
use App\Models\UserModels;

/**
 * Controlador principal de la aplicación Coloristia.
 */
class HomeControllers extends Control
{
  /**
   * Renderiza la vista principal con el estado de sesión y preferencia de color del usuario.
   *
   * @return void
   */
  public function home(): void
  {
    $isLoggedIn = AuthModule::check();
    $user = null;
    $colorSystem = "hex";

    if ($isLoggedIn) {
      $user = AuthModule::user();
      $userId = AuthModule::id();

      if ($userId) {
        $dbUser = UserModels::findById($userId);
        if ($dbUser) {
          unset($dbUser["password"]);
          $user = array_merge($user ?? [], $dbUser);
          $colorSystem = $dbUser["color_system"] ?? "hex";
        }
      }
    }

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
      "user"        => $user,
      "isLoggedIn"  => $isLoggedIn,
      "colorSystem" => $colorSystem,
    ]);
  }
}
