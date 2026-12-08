<?php

namespace App\Database\Seeders;

use Base\Builder\Builder;
use PDO;

/**
 * Siembra los roles aditivos del sistema (`guest`, `subscriber`, `premium`, `admin`)
 * y el mapa completo de capacidades asociadas a cada rol.
 */
class RolesAndCapabilitiesSeeder
{
  /**
   * Ejecuta la carga inicial de roles y capacidades de forma idempotente.
   *
   * @param PDO $pdo Conexión PDO activa.
   * @param string $driver Controlador SQL (sqlite|mysql|pgsql).
   * @return void
   */
  public function run(PDO $pdo, string $driver): void
  {
    $now = date("Y-m-d H:i:s");

    $roles = [
      [
        "slug"        => "guest",
        "name"        => "Visitante",
        "description" => "Acceso base sin cuenta: generador HSV, columnas, tiras verticales, bloqueo y exportación estándar.",
        "priority"    => 10,
        "is_system"   => 1,
      ],
      [
        "slug"        => "subscriber",
        "name"        => "Suscriptor",
        "description" => "Usuario registrado gratuito: guardado de proyectos, 6-8 seeds, combinador básico de 2 seeds y extractor básico.",
        "priority"    => 20,
        "is_system"   => 1,
      ],
      [
        "slug"        => "premium",
        "name"        => "Premium",
        "description" => "Estudio cromático completo: motor OKLCH, 3+ seeds con armonización cruzada, 5 vistas, neutrales, semánticos, extractor pro y exportación avanzada.",
        "priority"    => 30,
        "is_system"   => 1,
      ],
      [
        "slug"        => "admin",
        "name"        => "Administrador",
        "description" => "Superusuario / Dueño de la plataforma con control total de roles, planes y galería curada.",
        "priority"    => 100,
        "is_system"   => 1,
      ],
    ];

    $roleBuilder = (new Builder("roles", $pdo))->fillable([
      "slug",
      "name",
      "description",
      "priority",
      "is_system",
      "created_at",
      "updated_at",
    ]);

    $roleIds = [];
    foreach ($roles as $role) {
      $existing = $roleBuilder->select("id")->where("slug", $role["slug"])->get_one();
      if ($existing && isset($existing[0]["id"])) {
        $roleId = (int)$existing[0]["id"];
        $roleBuilder->update("id", (string)$roleId, [
          "name"        => $role["name"],
          "description" => $role["description"],
          "priority"    => $role["priority"],
          "is_system"   => $role["is_system"],
          "updated_at"  => $now,
        ]);
      } else {
        $roleId = (int)$roleBuilder->create(array_merge($role, ["created_at" => $now]));
      }
      $roleIds[$role["slug"]] = $roleId;
    }

    $capabilitiesByRole = [
      "guest" => [
        ["palette.generate", "palette", "Generar paletas cromáticas con 12 armonías"],
        ["palette.view.columns", "palette", "Visualizar paleta en modo columnas"],
        ["palette.view.strips", "palette", "Visualizar paleta en tiras verticales con reordenamiento"],
        ["palette.lock", "palette", "Bloquear y desbloquear swatches o paletas durante la edición"],
        ["palette.export.basic", "export", "Exportar CSS :root, Tailwind v3 y JSON"],
        ["palette.url_share", "palette", "Compartir paleta mediante URL persistente"],
      ],
      "subscriber" => [
        ["project.save.basic", "project", "Guardar proyectos de color en la biblioteca personal"],
        ["seeds.multi.basic", "palette", "Combinar hasta 3 seeds en puente perceptual y sistema UI 60-30-10"],
        ["image.extract.basic", "image", "Extraer paleta básica desde una imagen en el navegador"],
        ["preferences.save", "user", "Guardar preferencias de sistema de color y modo en cuenta"],
      ],
      "premium" => [
        ["mode.premium", "mode", "Acceso completo al Estudio Cromático Premium"],
        ["seeds.multi.pro", "palette", "Compositor multi-semilla de hasta 6 seeds y armonización cruzada"],
        ["engine.oklch", "palette", "Motor perceptual OKLCH y hasta 20 variaciones por paleta"],
        ["palette.neutrals", "palette", "Generar escala de neutrales tintados 50-950"],
        ["palette.semantics", "palette", "Generar colores semánticos armónicos (Success, Warning, Danger, Info)"],
        ["palette.view.wheel", "palette", "Rueda cromática SVG interactiva en tiempo real"],
        ["palette.view.mockup", "palette", "Previsualización Live UI Mockup en tema claro y oscuro"],
        ["palette.view.matrix", "palette", "Matriz de contraste WCAG N x N"],
        ["palette.vision_sim", "palette", "Simulador de daltonismo (Protanopia, Deuteranopia, Tritanopia, Acromatopsia)"],
        ["image.extract.pro", "image", "Extractor pro con perfiles, lupa y envío multi-semilla"],
        ["palette.gradients", "palette", "Generador de gradientes armónicos en CSS y OKLCH"],
        ["palette.export.pro", "export", "Exportar Tailwind v4, SCSS, Figma W3C Tokens, SVG y tarjeta PNG"],
        ["project.save.unlimited", "project", "Guardar proyectos multi-semilla ilimitados"],
        ["project.tags", "project", "Organizar proyectos con carpetas, etiquetas, notas y favoritos"],
      ],
      "admin" => [
        ["admin.access", "admin", "Acceso al panel administrativo de Coloristia"],
        ["admin.roles.manage", "admin", "Asignar y revocar roles aditivos a usuarios"],
        ["admin.curated.manage", "admin", "Administrar galería de paletas curadas"],
        ["admin.plans.manage", "admin", "Administrar planes de suscripción y facturación"],
      ],
    ];

    $capBuilder = (new Builder("capabilities", $pdo))->fillable([
      "slug",
      "module",
      "description",
      "created_at",
    ]);
    $pivotBuilder = (new Builder("role_capabilities", $pdo))->fillable([
      "role_id",
      "capability_id",
    ]);

    foreach ($capabilitiesByRole as $roleSlug => $caps) {
      $roleId = $roleIds[$roleSlug] ?? 0;
      if ($roleId <= 0) {
        continue;
      }

      foreach ($caps as [$capSlug, $module, $description]) {
        $existingCap = $capBuilder->select("id")->where("slug", $capSlug)->get_one();
        if ($existingCap && isset($existingCap[0]["id"])) {
          $capId = (int)$existingCap[0]["id"];
        } else {
          $capId = (int)$capBuilder->create([
            "slug"        => $capSlug,
            "module"      => $module,
            "description" => $description,
            "created_at"  => $now,
          ]);
        }

        $existsPivot = $pivotBuilder->select("role_id")
          ->where("role_id", (string)$roleId)
          ->where("capability_id", (string)$capId)
          ->get_one();

        if (!$existsPivot) {
          $pivotBuilder->create([
            "role_id"       => $roleId,
            "capability_id" => $capId,
          ]);
        }
      }
    }
  }
}
