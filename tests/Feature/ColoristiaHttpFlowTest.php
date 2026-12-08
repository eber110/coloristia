<?php

require_once dirname(__DIR__) . '/bootstrap.php';

use App\DatabaseComponent\SQLiteSetup;
use App\Middleware\AuthMiddleware;
use App\Models\UserModels;
use Base\Middleware\RateLimitMiddleware;
use Base\Module\AuthModule;
use Base\Module\CacheModule;
use Base\Module\ResponseModule;
use Base\Module\Security\SessionRegistry;
use Base\Module\SeoModule;
use Base\Module\Session;
use Base\Testing\TestCase;
use Core\Conexion;
use Core\Route;

$runner = new ModularSuiteRunner('Feature/ColoristiaHttpFlowTest');

$bootstrapIsolatedEnv = static function (): void {
  Conexion::resetConnection();
  SessionRegistry::reset();
  AuthMiddleware::reset();
  $pdo = new PDO('sqlite::memory:');
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
  Conexion::setConnection($pdo);
  SessionRegistry::setPdo($pdo);
  SQLiteSetup::setupTables();

  $_SESSION = [];
  $_COOKIE = [];
  SeoModule::resetRequestState();
  RateLimitMiddleware::reset();
  CacheModule::store('views')->flush();

  Route::reset();
  require ROOT_PATH . '/App/Route/web.php';
};

$runner->test('GET / renderiza vista principal, SEO en <head>, inline loader y caché pública bfcache', function (ModularSuiteRunner $r) use ($bootstrapIsolatedEnv): void {
  $bootstrapIsolatedEnv();

  $test = new TestCase();
  $test->setUp();

  // 1. Primera petición anónima (genera cacheView + publicCache bfcache)
  $test->get('/');
  $test->assertStatus(200);
  $body1 = $test->getBody();

  $r->assert(str_contains($body1, '<title>Coloristia'), 'Debe incluir título SEO');
  $r->assert(str_contains($body1, 'application/ld+json'), 'Debe incluir JSON-LD WebApplication en head');
  $r->assert(str_contains($body1, 'name="csrf-token"'), 'Ruta ->public(csrf: true) debe emitir meta csrf-token');
  $r->assert(str_contains($body1, 'window.jsConfig'), 'Debe inyectar window.jsConfig');
  $r->assert(str_contains($body1, 'rel="modulepreload"'), 'Debe inyectar modulepreload de js.min.js');
  $r->assert(str_contains($body1, 'import * as functionModule'), 'Debe inyectar arrancador JS modular inline');
  $r->assert(str_contains($body1, 'id="heroColorSwatch"'), 'Debe renderizar sección HeroSeed');
  $r->assert(!str_contains($body1, 'id="combineModeSelect"'), 'No debe renderizar el selector manual Modo');
  $r->assert(!str_contains($body1, 'id="openImageExtractorBtn"'), 'Visitante no debe ver botón Imagen (solo modo Pro)');
  $r->assert(!str_contains($body1, 'id="openCuratedGalleryBtn"'), 'Visitante no debe ver botón Curadas (solo modo Pro)');
  $r->assert(!str_contains($body1, 'id="toolbarAddSeedBtn"'), 'No debe renderizar el botón redundante Agregar Seed');
  $r->assert(!str_contains($body1, 'background-color: #C42127'), 'No debe inyectar semilla roja SSR #C42127');
  $r->assert(str_contains($body1, 'html.js-loading .coloristia-wrapper'), 'Debe incluir protección anti-FOUC en la vista inicial');
  $r->assert(str_contains($body1, 'id="harmoniesGrid"'), 'Debe renderizar sección Harmonies');
  $r->assert(str_contains($body1, 'id="loginModal"'), 'Debe renderizar modales');

  $r->assertSame('no-cache, must-revalidate', ResponseModule::getLastCacheControl(), 'Visitante anónimo debe recibir política bfcache (sin no-store)');

  // 2. Segunda petición anónima con nueva sesión: debe leer vista cacheada pero inyectar token CSRF fresco
  $_SESSION['csrf_token'] = ['token' => 'fresh_test_token_123456', 'expiry' => time() + 3600];
  $test->get('/');
  $test->assertStatus(200);
  $r->assert(str_contains($test->getBody(), 'content="fresh_test_token_123456"'), 'Vista cacheada debe refrescar el meta csrf-token');

  // 3. Usuario autenticado vía sesión real: degrada caché HTTP a no-store y personaliza color_system
  $authUserId = (int)UserModels::registerUser([
    'username'     => 'eber_tester',
    'email'        => 'eber@coloristia.test',
    'password'     => AuthModule::hashPassword('secret123'),
    'color_system' => 'hsl',
  ]);
  $authUser = UserModels::findById($authUserId);
  @Session::create_user_session($authUser, ['password']);
  $test->get('/');
  $test->assertStatus(200);
  $r->assert(str_contains($test->getBody(), 'eber_tester'), 'Vista autenticada debe mostrar nombre de usuario');
  $r->assert(str_contains($test->getBody(), 'data-color-system="hsl"'), 'Vista autenticada debe reflejar preferencia de color del usuario');
  $r->assertSame('no-store, no-cache, must-revalidate, max-age=0', ResponseModule::getLastCacheControl(), 'Usuario autenticado debe degradar a no-store');

  $test->tearDown();
  SessionRegistry::reset();
  Conexion::resetConnection();
});

$runner->test('Rutas SEO (/sitemap.xml, /robots.txt, /llms.txt) responden sin exit y con política pública', function (ModularSuiteRunner $r) use ($bootstrapIsolatedEnv): void {
  $bootstrapIsolatedEnv();

  $test = new TestCase();
  $test->setUp();

  $test->get('/sitemap.xml');
  $test->assertStatus(200);
  $r->assert(str_contains($test->getBody(), '<urlset'), 'sitemap.xml debe contener <urlset');
  $r->assert(!str_contains($test->getBody(), '/proyectos/'), 'sitemap.xml no debe incluir rutas privadas');
  $r->assertSame('no-cache, must-revalidate', ResponseModule::getLastCacheControl());

  $test->get('/robots.txt');
  $test->assertStatus(200);
  $r->assert(str_contains($test->getBody(), 'User-agent: *') && str_contains($test->getBody(), 'Sitemap:'), 'robots.txt debe incluir directivas y Sitemap');

  $test->get('/llms.txt');
  $test->assertStatus(200);
  $r->assert(str_contains($test->getBody(), '# Coloristia'), 'llms.txt debe incluir encabezado Markdown');

  $test->tearDown();
  Conexion::resetConnection();
});

$runner->test('Flujo completo de Autenticación: registro, validación, login, JWT y logout', function (ModularSuiteRunner $r) use ($bootstrapIsolatedEnv): void {
  $bootstrapIsolatedEnv();

  $test = new TestCase();
  $test->setUp();

  // CSRF inválido debe fallar con 403
  $test->post('/autenticacion/registro', [
    'username' => 'nuevo',
    'email'    => 'nuevo@coloristia.test',
    'password' => '123456',
  ], ['X-Requested-With' => 'XMLHttpRequest']);
  $test->assertStatus(403);

  // Validación declarativa (422)
  $test->withCsrf()->post('/autenticacion/registro', [
    'username' => 'ab',
    'email'    => 'invalido',
    'password' => '123',
  ], ['X-Requested-With' => 'XMLHttpRequest']);
  $test->assertStatus(422)->assertJsonPath('status', 'error');

  // Registro exitoso (200 + JWT)
  $test->withCsrf()->post('/autenticacion/registro', [
    'username'     => 'color_master',
    'email'        => 'master@coloristia.test',
    'password'     => 'claveSegura123',
    'color_system' => 'rgb',
  ], ['X-Requested-With' => 'XMLHttpRequest']);
  $test->assertStatus(200)
    ->assertJsonPath('status', 'success')
    ->assertJsonPath('user.username', 'color_master')
    ->assertJsonPath('color_system', 'rgb');

  $regJson = $test->getJson();
  $r->assert(!empty($regJson['token']), 'Debe emitir JWT en registro');

  // Duplicado (409)
  $test->withCsrf()->post('/autenticacion/registro', [
    'username' => 'color_master',
    'email'    => 'otro@coloristia.test',
    'password' => 'claveSegura123',
  ], ['X-Requested-With' => 'XMLHttpRequest']);
  $test->assertStatus(409)->assertJsonPath('status', 'error');

  // Logout (POST AJAX 200; GET debe responder 405)
  $test->withCsrf()->post('/autenticacion/salir', [], ['X-Requested-With' => 'XMLHttpRequest']);
  $test->assertStatus(200)->assertJsonPath('status', 'success');

  $test->get('/autenticacion/salir');
  $test->assertStatus(405);

  // Login con campos vacíos -> 422 (no debe caer al 401!)
  $test->withCsrf()->post('/autenticacion/ingresar', [
    'identifier' => '',
    'password'   => '',
  ], ['X-Requested-With' => 'XMLHttpRequest']);
  $test->assertStatus(422)->assertJsonPath('status', 'error');

  // Login con credenciales incorrectas -> 401
  $test->withCsrf()->post('/autenticacion/ingresar', [
    'identifier' => 'color_master',
    'password'   => 'wrongpass',
  ], ['X-Requested-With' => 'XMLHttpRequest']);
  $test->assertStatus(401)->assertJsonPath('status', 'error');

  // Login exitoso con email -> 200 + JWT
  $test->withCsrf()->post('/autenticacion/ingresar', [
    'identifier' => 'master@coloristia.test',
    'password'   => 'claveSegura123',
  ], ['X-Requested-With' => 'XMLHttpRequest']);
  $test->assertStatus(200)
    ->assertJsonPath('status', 'success')
    ->assertJsonPath('user.color_system', 'rgb');

  $test->tearDown();
  Conexion::resetConnection();
});

$runner->test('Flujo completo de Proyectos y Preferencias vía Sesión y Bearer JWT + RateLimit', function (ModularSuiteRunner $r) use ($bootstrapIsolatedEnv): void {
  $bootstrapIsolatedEnv();

  $test = new TestCase();
  $test->setUp();

  // Sin sesión ni JWT -> 401 en rutas protegidas por AuthMiddleware
  $test->get('/proyectos/listar');
  $test->assertStatus(401)->assertJsonPath('status', 'error');

  $test->withCsrf()->post('/usuario/sistema-color', ['color_system' => 'hsl'], ['X-Requested-With' => 'XMLHttpRequest']);
  $test->assertStatus(401);

  // Registrar usuario y obtener JWT, luego cerrar sesión PHP para probar autenticación por Bearer JWT puro
  $test->withCsrf()->post('/autenticacion/registro', [
    'username' => 'jwt_user',
    'email'    => 'jwt@coloristia.test',
    'password' => 'secret123',
  ], ['X-Requested-With' => 'XMLHttpRequest']);
  $jwt = (string)($test->getJson()['token'] ?? '');
  $r->assert($jwt !== '', 'Debe retornar token JWT');

  $_SESSION = [];
  $test->withToken($jwt);

  // Actualizar sistema de color (inválido -> 422, válido -> 200)
  $test->withCsrf()->post('/usuario/sistema-color', ['color_system' => 'oklch'], ['X-Requested-With' => 'XMLHttpRequest']);
  $test->assertStatus(422);

  $test->withCsrf()->post('/usuario/sistema-color', ['color_system' => 'cmyk'], ['X-Requested-With' => 'XMLHttpRequest']);
  $test->assertStatus(200)->assertJsonPath('color_system', 'cmyk');

  // Guardar proyecto (HEX inválido -> 422)
  $test->withCsrf()->post('/proyectos/guardar', [
    'project_name' => 'Inválido',
    'hex_color'    => 'not-hex',
  ], ['X-Requested-With' => 'XMLHttpRequest']);
  $test->assertStatus(422);

  // Guardar proyecto (nombre vacío usa default "Paleta Base #FF5500")
  $test->withCsrf()->post('/proyectos/guardar', [
    'project_name' => '',
    'hex_color'    => 'ff5500',
  ], ['X-Requested-With' => 'XMLHttpRequest']);
  $test->assertStatus(200)
    ->assertJsonPath('status', 'success')
    ->assertJsonPath('project.hex_color', '#FF5500')
    ->assertJsonPath('project.project_name', 'Paleta Base ff5500');

  $projId = (int)($test->getJson()['project']['id'] ?? 0);
  $r->assert($projId > 0);

  // Listar proyectos
  $test->get('/proyectos/listar');
  $test->assertStatus(200)->assertJsonPath('status', 'success');
  $r->assertSame(1, count($test->getJson()['projects'] ?? []));

  // Renombrar proyecto
  $test->withCsrf()->post('/proyectos/renombrar', [
    'id'           => $projId,
    'project_name' => 'Naranja Editorial',
  ], ['X-Requested-With' => 'XMLHttpRequest']);
  $test->assertStatus(200)->assertJsonPath('project_name', 'Naranja Editorial');

  // Eliminar proyecto
  $test->withCsrf()->post('/proyectos/eliminar', [
    'id' => $projId,
  ], ['X-Requested-With' => 'XMLHttpRequest']);
  $test->assertStatus(200)->assertJsonPath('status', 'success');

  $test->get('/proyectos/listar');
  $test->assertStatus(200);
  $r->assertSame(0, count($test->getJson()['projects'] ?? []));

  // Verificar RateLimitMiddleware en /autenticacion/ingresar
  RateLimitMiddleware::configure(2, 60);
  $test->flushHeaders();
  for ($i = 0; $i < 2; $i++) {
    $test->withCsrf()->post('/autenticacion/ingresar', [
      'identifier' => 'jwt_user',
      'password'   => 'wrong',
    ], ['X-Requested-With' => 'XMLHttpRequest']);
    $test->assertStatus(401);
  }
  $test->withCsrf()->post('/autenticacion/ingresar', [
    'identifier' => 'jwt_user',
    'password'   => 'wrong',
  ], ['X-Requested-With' => 'XMLHttpRequest']);
  $test->assertStatus(429);

  RateLimitMiddleware::reset();
  $test->tearDown();
  Conexion::resetConnection();
});

exit($runner->finish() ? 0 : 1);
