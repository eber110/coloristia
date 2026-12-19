<?php

namespace App\Controllers;

use Base\Control\Control;
use Base\Module\ResponseModule;
use Base\Module\SeoModule;

/**
 * Controlador de SEO para generación dinámica de sitemap.xml, robots.txt y llms.txt.
 */
class SeoControllers extends Control
{
  /**
   * Genera y sirve el sitemap XML de la aplicación.
   *
   * @return void
   */
  public function sitemap(): void
  {
    $excludeRoutes = [
      "/autenticacion*",
      "/proyectos*",
      "/usuario*",
      "/admin*",
      "/curadas*",
      "/sitemap.xml",
      "/robots.txt",
      "/llms.txt",
      "/test*",
      "/_frame/*",
    ];

    $routeOptions = [
      "/" => [
        "priority"   => 1.0,
        "changefreq" => "weekly",
        "lastmod"    => date("Y-m-d"),
      ],
    ];

    $xml = SeoModule::buildSitemapXml($excludeRoutes, $routeOptions);
    ResponseModule::sendContent($xml, "application/xml", 200);
  }

  /**
   * Genera y sirve el archivo robots.txt con directivas de indexación y enlace al sitemap.
   *
   * @return void
   */
  public function robots(): void
  {
    $robotsTxt = SeoModule::buildRobotsTxt([
      "robots" => [
        "user_agent"      => "*",
        "allow"           => ["/", "/App/Public/"],
        "disallow"        => ["/autenticacion/", "/proyectos/", "/usuario/", "/admin/", "/curadas", "/_frame/"],
        "include_sitemap" => true,
      ],
    ]);

    ResponseModule::sendContent($robotsTxt, "text/plain", 200);
  }

  /**
   * Genera y sirve el archivo llms.txt para consumo por agentes de IA y crawlers modernos.
   *
   * @return void
   */
  public function llms(): void
  {
    $baseUrl = rtrim(defined("DOMAIN") ? (string)DOMAIN : "http://localhost", "/");
    $summary = "Generador profesional de paletas cromáticas armónicas y escalables de 6 a 16 colores con reglas geométricas y accesibilidad WCAG.";
    $details = "Coloristia es una suite cromática avanzada para diseñadores y desarrolladores. Permite calcular armonías matemáticas de color (análogas, complementarias, triadas, tétradas, monocromáticas y split), generar escalas tonales de contraste y exportar tokens en múltiples formatos (HEX, RGB, HSL, OKLCH, CSS, Tailwind y JSON).";

    $markdown = implode("\n", [
      "# Coloristia",
      "",
      "> {$summary}",
      "",
      $details,
      "",
      "## Herramientas y Navegación",
      "",
      "- [Generador de Paletas Coloristia]({$baseUrl}/): Herramienta principal interactiva para formulación, balance y visualización de armonías cromáticas.",
    ]);

    ResponseModule::sendContent($markdown, "text/markdown", 200);
  }
}
