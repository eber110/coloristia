<?php

use Core\Route;
use App\Controllers\AdminRoleControllers;
use App\Controllers\AuthControllers;
use App\Controllers\CuratedControllers;
use App\Controllers\HomeControllers;
use App\Controllers\ProjectControllers;
use App\Controllers\SeoControllers;
use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\VisitMiddleware;
use Base\Middleware\RateLimitMiddleware;

/**
 * Definición principal de rutas de Coloristia.
 */

// Rutas públicas con middleware de registro de visitas y soporte bfcache
Route::middleware([VisitMiddleware::class])->group(function () {
  Route::get("/", [HomeControllers::class, "home"])->name("home")->public(csrf: true);
});

// Rutas SEO, sitemap y directivas para crawlers/LLMs
Route::public()->group(function () {
  Route::get("/sitemap.xml", [SeoControllers::class, "sitemap"])->name("seo.sitemap");
  Route::get("/robots.txt", [SeoControllers::class, "robots"])->name("seo.robots");
  Route::get("/llms.txt", [SeoControllers::class, "llms"])->name("seo.llms");
});

// Rutas de autenticación con protección contra fuerza bruta
Route::prefix("/autenticacion")->group(function () {
  Route::middleware([RateLimitMiddleware::class])->group(function () {
    Route::post("/ingresar", [AuthControllers::class, "login"])->name("auth.login");
    Route::post("/registro", [AuthControllers::class, "register"])->name("auth.register");
  });

  Route::post("/salir", [AuthControllers::class, "logout"])->name("auth.logout");
});

// Preferencias de usuario autenticado (Sesión o Bearer JWT)
Route::middleware([AuthMiddleware::class])->group(function () {
  Route::post("/usuario/sistema-color", [AuthControllers::class, "updateColorSystem"])->name("user.colorSystem");
  Route::post("/usuario/preferencias", [AuthControllers::class, "updatePreferences"])->name("user.preferences");
});

// Gestión de paletas/proyectos del usuario autenticado (Sesión o Bearer JWT)
Route::prefix("/proyectos")->middleware([AuthMiddleware::class])->group(function () {
  Route::post("/guardar", [ProjectControllers::class, "save"])->name("projects.save");
  Route::get("/listar", [ProjectControllers::class, "list"])->name("projects.list");
  Route::post("/renombrar", [ProjectControllers::class, "rename"])->name("projects.rename");
  Route::post("/actualizar", [ProjectControllers::class, "update"])->name("projects.update");
  Route::post("/eliminar", [ProjectControllers::class, "delete"])->name("projects.delete");
});

// Galería curada de inspiración (pública con detección de capacidades)
Route::get("/curadas", [CuratedControllers::class, "list"])->name("curated.list")->public();

// Administración de roles aditivos (exclusivo admin)
Route::prefix("/admin")->middleware([AuthMiddleware::class, AdminMiddleware::class])->group(function () {
  Route::get("/roles", [AdminRoleControllers::class, "index"])->name("admin.roles.index");
  Route::post("/roles/asignar", [AdminRoleControllers::class, "assign"])->name("admin.roles.assign");
  Route::post("/roles/revocar", [AdminRoleControllers::class, "revoke"])->name("admin.roles.revoke");
});
