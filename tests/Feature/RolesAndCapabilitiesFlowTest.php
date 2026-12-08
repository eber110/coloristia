<?php

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Controllers\CuratedControllers;
use App\DatabaseComponent\SQLiteSetup;
use App\Middleware\AuthMiddleware;
use App\Models\UserModels;
use App\Providers\RoleServiceProvider;
use Base\Database\Migrator;
use Base\Database\Seeder;
use Base\Middleware\RateLimitMiddleware;
use Base\Module\AuthModule;
use Base\Module\CacheModule;
use Base\Module\SeoModule;
use Base\Module\Security\SessionRegistry;
use Base\Testing\TestCase;
use Core\Conexion;
use Core\Route;

$runner = new ModularSuiteRunner('Feature/RolesAndCapabilitiesFlowTest');

$bootstrapIsolatedMigratedEnv = static function (): PDO {
  Conexion::resetConnection();
  SessionRegistry::reset();
  AuthMiddleware::reset();

  $pdo = new PDO('sqlite::memory:');
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
  Conexion::setConnection($pdo);
  SessionRegistry::setPdo($pdo);

  SQLiteSetup::setupTables();
  (new Migrator($pdo, ROOT_PATH, 'sqlite'))->migrate();
  (new Seeder($pdo, ROOT_PATH, 'sqlite'))->run();
  (new RoleServiceProvider())->boot();

  $_SESSION = [];
  $_COOKIE = [];
  SeoModule::resetRequestState();
  RateLimitMiddleware::reset();
  CacheModule::store('views')->flush();

  Route::reset();
  require ROOT_PATH . '/App/Route/web.php';

  return $pdo;
};

$runner->test('Gating de capacidades 403 para suscriptor y acceso total para dueño admin+premium', function (ModularSuiteRunner $r) use ($bootstrapIsolatedMigratedEnv): void {
  $pdo = $bootstrapIsolatedMigratedEnv();
  $test = new TestCase();
  $test->setUp();

  // 1. Registrar usuario normal (recibe automáticamente rol `subscriber`)
  $test->withCsrf()->post('/autenticacion/registro', [
    'username' => 'sub_tester',
    'email'    => 'sub@coloristia.test',
    'password' => 'claveSegura123',
  ], ['X-Requested-With' => 'XMLHttpRequest']);
  $test->assertStatus(200)
    ->assertJsonPath('status', 'success')
    ->assertJsonPath('user.is_premium', false);

  $subJwt = (string)($test->getJson()['token'] ?? '');
  $subId = (int)($test->getJson()['user']['id'] ?? 0);
  $r->assert($subJwt !== '' && $subId > 0);

  // 2. Suscriptor no puede activar modo premium ni motor OKLCH -> 403
  $test->withCsrf()->post('/usuario/preferencias', [
    'preferred_mode' => 'premium',
  ], ['X-Requested-With' => 'XMLHttpRequest']);
  $test->assertStatus(403)->assertJsonPath('required_capability', 'mode.premium');

  $test->withCsrf()->post('/usuario/preferencias', [
    'preferred_engine' => 'oklch',
  ], ['X-Requested-With' => 'XMLHttpRequest']);
  $test->assertStatus(403)->assertJsonPath('required_capability', 'engine.oklch');

  // 3. Suscriptor no puede guardar proyectos con 4+ semillas -> 403
  $test->withCsrf()->post('/proyectos/guardar', [
    'project_name' => 'Cuatro Semillas',
    'hex_color'    => '#112233',
    'seeds_json'   => json_encode([
      ['hex' => '#112233', 'role' => 'primary'],
      ['hex' => '#445566', 'role' => 'secondary'],
      ['hex' => '#778899', 'role' => 'accent'],
      ['hex' => '#AABBCC', 'role' => 'accent'],
    ]),
  ], ['X-Requested-With' => 'XMLHttpRequest']);
  $test->assertStatus(403)->assertJsonPath('required_capability', 'seeds.multi.pro');

  // 4. Suscriptor sí puede guardar proyectos de hasta 3 semillas (Sistema UI 60-30-10) -> 200
  $test->withCsrf()->post('/proyectos/guardar', [
    'project_name' => 'Tres Semillas Estándar',
    'hex_color'    => '#112233',
    'combine_mode' => 'roles',
    'seeds_json'   => json_encode([
      ['hex' => '#112233', 'role' => 'primary'],
      ['hex' => '#445566', 'role' => 'secondary'],
      ['hex' => '#778899', 'role' => 'accent'],
    ]),
  ], ['X-Requested-With' => 'XMLHttpRequest']);
  $test->assertStatus(200)->assertJsonPath('status', 'success');

  // 5. Suscriptor bloqueado en rutas /admin/* -> 403
  $test->get('/admin/roles', ['X-Requested-With' => 'XMLHttpRequest']);
  $test->assertStatus(403)->assertJsonPath('required_capability', 'admin.access');

  // 6a. Con PREMIUM_ENABLED=false, el suscriptor no ve rastros Pro ni candados en Home ni en /curadas
  $test->get('/');
  $test->assertStatus(200);
  $subBody = $test->getBody();
  $r->assert(!str_contains($subBody, 'id="openProBenefitsBtn"'), 'No debe renderizar botón Pro cuando PREMIUM_ENABLED=false');
  $r->assert(!str_contains($subBody, 'id="premiumTeaserModal"'), 'No debe renderizar modal teaser Pro cuando PREMIUM_ENABLED=false');
  $r->assert(!str_contains($subBody, 'id="extendedPalettesSection"'), 'No debe renderizar sección Pro extendida para suscriptor');
  $r->assert(!str_contains($subBody, 'class="pro-badge-pill"'), 'No debe renderizar badges PRO cuando PREMIUM_ENABLED=false');
  $r->assert(!str_contains($subBody, '🔒'), 'No debe mostrar candados en la interfaz pública');

  CuratedControllers::$overridePremiumEnabled = false;
  $test->get('/curadas', ['X-Requested-With' => 'XMLHttpRequest']);
  $test->assertStatus(200)->assertJsonPath('is_premium', false);
  $freeOnlyList = $test->getJson()['palettes'] ?? [];
  $r->assert(count($freeOnlyList) > 0, 'Suscriptor debe seguir viendo paletas curadas gratuitas');
  foreach ($freeOnlyList as $item) {
    $r->assert(empty($item['locked']) && empty($item['is_premium']), 'No debe filtrar paletas locked ni is_premium mientras PREMIUM_ENABLED=false');
  }

  // 6b. Con PREMIUM_ENABLED=true (cuando pasarela esté activa), galería curada marca locked=true para suscriptor
  CuratedControllers::$overridePremiumEnabled = true;
  $test->get('/curadas', ['X-Requested-With' => 'XMLHttpRequest']);
  $test->assertStatus(200)->assertJsonPath('is_premium', false);
  $curatedList = $test->getJson()['palettes'] ?? [];
  $hasLocked = false;
  foreach ($curatedList as $item) {
    if (!empty($item['is_premium']) && !empty($item['locked'])) {
      $hasLocked = true;
      break;
    }
  }
  CuratedControllers::$overridePremiumEnabled = null;
  $r->assert($hasLocked, 'Paletas premium deben marcar locked=true para suscriptor cuando PREMIUM_ENABLED=true');

  // 7. Crear dueño `eber` y sembrar roles del dueño (admin + subscriber + premium)
  UserModels::registerUser([
    'username' => 'eber',
    'email'    => 'eber.sanchez.c@gmail.com',
    'password' => AuthModule::hashPassword('ownerSecret123'),
  ]);
  (new Seeder($pdo, ROOT_PATH, 'sqlite'))->run('OwnerRolesSeeder');

  $_SESSION = [];
  $test->flushHeaders();
  $test->withCsrf()->post('/autenticacion/ingresar', [
    'identifier' => 'eber',
    'password'   => 'ownerSecret123',
  ], ['X-Requested-With' => 'XMLHttpRequest']);
  $test->assertStatus(200)
    ->assertJsonPath('user.is_premium', true)
    ->assertJsonPath('user.is_admin', true);

  // Dueño puede activar modo premium, motor oklch y acceder a /admin/roles
  $test->withCsrf()->post('/usuario/preferencias', [
    'preferred_mode'   => 'premium',
    'preferred_engine' => 'oklch',
    'preferred_view'   => 'wheel',
  ], ['X-Requested-With' => 'XMLHttpRequest']);
  $test->assertStatus(200)->assertJsonPath('preferences.preferred_mode', 'premium');

  $test->get('/');
  $test->assertStatus(200);
  $ownerBody = $test->getBody();
  $r->assert(str_contains($ownerBody, 'data-mode="premium"'), 'Home debe inyectar data-mode="premium" para el dueño');
  $r->assert(str_contains($ownerBody, 'data-is-admin="1"'), 'Home debe inyectar data-is-admin="1" para el dueño');
  $r->assert(str_contains($ownerBody, 'id="studioModeToggleBtn"'), 'Debe renderizar conmutador de modo para el dueño');
  $r->assert(str_contains($ownerBody, 'id="openAdminRolesBtn"'), 'Debe renderizar botón de roles para admin');
  $r->assert(str_contains($ownerBody, 'id="viewModesSwitcher"'), 'Debe renderizar conmutador de 5 vistas');
  $r->assert(str_contains($ownerBody, 'id="imageExtractorModal"'), 'Debe renderizar modal de extractor de imagen');
  $r->assert(str_contains($ownerBody, 'id="curatedGalleryModal"'), 'Debe renderizar modal de galería curada');
  $r->assert(str_contains($ownerBody, 'id="openImageExtractorBtn"'), 'Modo Pro debe mostrar botón Imagen');
  $r->assert(str_contains($ownerBody, 'id="openCuratedGalleryBtn"'), 'Modo Pro debe mostrar botón Curadas');
  $r->assert(str_contains($ownerBody, 'data-export-format="tailwind4"'), 'Debe incluir pestaña Tailwind v4');
  $r->assert(str_contains($ownerBody, 'data-export-format="figma"'), 'Debe incluir pestaña Figma DTCG');

  // Dueño Premium puede guardar hasta 6 semillas, pero 7+ semillas son rechazadas (422)
  $sixSeeds = array_map(
    static fn(int $i): array => ['hex' => sprintf('#%02X%02X%02X', 20 + $i * 30, 80, 180 - $i * 20), 'role' => $i === 0 ? 'primary' : 'accent'],
    range(0, 5)
  );
  $test->withCsrf()->post('/proyectos/guardar', [
    'project_name' => 'Seis Semillas Pro',
    'hex_color'    => '#1450B4',
    'combine_mode' => 'cross',
    'seeds_json'   => json_encode($sixSeeds),
  ], ['X-Requested-With' => 'XMLHttpRequest']);
  $test->assertStatus(200)->assertJsonPath('status', 'success');

  $sevenSeeds = array_merge($sixSeeds, [['hex' => '#112233', 'role' => 'accent']]);
  $test->withCsrf()->post('/proyectos/guardar', [
    'project_name' => 'Siete Semillas Inválido',
    'hex_color'    => '#1450B4',
    'seeds_json'   => json_encode($sevenSeeds),
  ], ['X-Requested-With' => 'XMLHttpRequest']);
  $test->assertStatus(422);

  // Admin asigna rol premium al suscriptor y luego lo revoca
  $test->get('/admin/roles', ['X-Requested-With' => 'XMLHttpRequest']);
  $test->assertStatus(200)->assertJsonPath('status', 'success');

  $test->withCsrf()->post('/admin/roles/asignar', [
    'user_id'   => $subId,
    'role_slug' => 'premium',
    'source'    => 'promo',
  ], ['X-Requested-With' => 'XMLHttpRequest']);
  $test->assertStatus(200)->assertJsonPath('summary.is_premium', true);

  $test->withCsrf()->post('/admin/roles/revocar', [
    'user_id'   => $subId,
    'role_slug' => 'premium',
  ], ['X-Requested-With' => 'XMLHttpRequest']);
  $test->assertStatus(200)->assertJsonPath('summary.is_premium', false);

  $test->tearDown();
  SessionRegistry::reset();
  Conexion::resetConnection();
});

exit($runner->finish() ? 0 : 1);
