<?php

require_once dirname(__DIR__) . '/bootstrap.php';

use App\DatabaseComponent\SQLiteSetup;
use App\Models\CuratedPaletteModels;
use App\Models\ProjectModels;
use App\Models\RoleModels;
use App\Models\SubscriptionModels;
use App\Models\UserModels;
use App\Providers\RoleServiceProvider;
use App\Requests\AssignRoleRequest;
use App\Requests\UpdatePreferencesRequest;
use Base\Database\Migrator;
use Base\Database\Seeder;
use Base\Module\AuthModule;
use Base\Module\Session;
use Core\Conexion;

$runner = new ModularSuiteRunner('Unit/AdditiveRolesAndBillingTest');

$setupMigratedMemoryDb = static function (): PDO {
  Conexion::resetConnection();
  $pdo = new PDO('sqlite::memory:');
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
  Conexion::setConnection($pdo);

  $res = SQLiteSetup::setupTables();
  if (isset($res['error']) || isset($res['exception'])) {
    throw new RuntimeException('Error configurando tablas base: ' . json_encode($res));
  }

  $migrator = new Migrator($pdo, ROOT_PATH, 'sqlite');
  $migrator->migrate();

  $seeder = new Seeder($pdo, ROOT_PATH, 'sqlite');
  $seeder->run();

  return $pdo;
};

$runner->test('Migraciones, seeders, roles aditivos del dueño y Session::admin()', function (ModularSuiteRunner $r) use ($setupMigratedMemoryDb): void {
  $pdo = $setupMigratedMemoryDb();
  (new RoleServiceProvider())->boot();

  // Crear usuario dueño (eber) y usuario estándar
  $ownerId = (int)UserModels::registerUser([
    'username' => 'eber',
    'email'    => 'eber.sanchez.c@gmail.com',
    'password' => AuthModule::hashPassword('ownerPass123'),
  ]);
  $subId = (int)UserModels::registerUser([
    'username' => 'normal_user',
    'email'    => 'normal@coloristia.test',
    'password' => AuthModule::hashPassword('userPass123'),
  ]);

  // Ejecutar OwnerRolesSeeder sobre los usuarios recién creados
  $seeder = new Seeder($pdo, ROOT_PATH, 'sqlite');
  $seeder->run('OwnerRolesSeeder');

  $ownerSummary = RoleModels::getUserRoleSummary($ownerId, $pdo);
  $r->assertSame('admin', $ownerSummary['role_name']);
  $r->assert(in_array('admin', $ownerSummary['roles'], true), 'Dueño debe tener rol admin');
  $r->assert(in_array('premium', $ownerSummary['roles'], true), 'Dueño debe tener rol premium');
  $r->assert(in_array('subscriber', $ownerSummary['roles'], true), 'Dueño debe tener rol subscriber');
  $r->assert($ownerSummary['is_premium'] === true, 'Dueño debe tener is_premium true');
  $r->assert($ownerSummary['is_admin'] === true, 'Dueño debe tener is_admin true');
  $r->assert(in_array('mode.premium', $ownerSummary['capabilities'], true), 'Debe sumar mode.premium');
  $r->assert(in_array('admin.access', $ownerSummary['capabilities'], true), 'Debe sumar admin.access');
  $r->assert(in_array('palette.generate', $ownerSummary['capabilities'], true), 'Debe sumar capacidades base de guest');

  // Validar Session::admin() y Session::role() con RoleServiceProvider
  $_SESSION = [];
  $ownerRow = UserModels::findById($ownerId);
  @Session::create_user_session($ownerRow, ['password']);
  $r->assert(Session::admin() === true, 'Session::admin() debe ser true para el dueño');

  // Validar usuario normal (solo subscriber)
  $subSummary = RoleModels::getUserRoleSummary($subId, $pdo);
  $r->assertSame('subscriber', $subSummary['role_name']);
  $r->assert($subSummary['is_premium'] === false, 'Suscriptor no debe ser premium');
  $r->assert($subSummary['is_admin'] === false, 'Suscriptor no debe ser admin');
  $r->assert(in_array('project.save.basic', $subSummary['capabilities'], true), 'Suscriptor debe tener project.save.basic');
  $r->assert(!in_array('mode.premium', $subSummary['capabilities'], true), 'Suscriptor no debe tener mode.premium');

  $_SESSION = [];
  $subRow = UserModels::findById($subId);
  @Session::create_user_session($subRow, ['password']);
  $r->assert(Session::admin() === false, 'Session::admin() debe ser false para subscriber');

  $_SESSION = [];
  Conexion::resetConnection();
});

$runner->test('Expiración de roles y revocación selectiva de roles aditivos', function (ModularSuiteRunner $r) use ($setupMigratedMemoryDb): void {
  $pdo = $setupMigratedMemoryDb();

  $userId = (int)UserModels::registerUser([
    'username' => 'trial_user',
    'email'    => 'trial@coloristia.test',
    'password' => AuthModule::hashPassword('secret123'),
  ]);

  // Rol premium expirado -> no debe otorgar capacidades premium
  $past = date('Y-m-d H:i:s', time() - 3600);
  RoleModels::assignRole($userId, 'premium', 'subscription', $past, null, $pdo);
  $expiredSummary = RoleModels::getUserRoleSummary($userId, $pdo);
  $r->assert($expiredSummary['is_premium'] === false, 'Rol premium expirado no debe estar activo');
  $r->assert(!in_array('engine.oklch', $expiredSummary['capabilities'], true), 'No debe incluir engine.oklch si expiró');

  // Renovar con fecha futura -> debe activar premium manteniendo subscriber
  $future = date('Y-m-d H:i:s', time() + 86400);
  RoleModels::assignRole($userId, 'premium', 'subscription', $future, null, $pdo);
  $activeSummary = RoleModels::getUserRoleSummary($userId, $pdo);
  $r->assert($activeSummary['is_premium'] === true, 'Rol premium vigente debe estar activo');
  $r->assert(in_array('subscriber', $activeSummary['roles'], true), 'Debe conservar rol subscriber');
  $r->assert(in_array('engine.oklch', $activeSummary['capabilities'], true), 'Debe incluir engine.oklch');

  // Revocar solo premium -> conserva subscriber
  $r->assert(RoleModels::revokeRole($userId, 'premium', $pdo) === true);
  $afterRevoke = RoleModels::getUserRoleSummary($userId, $pdo);
  $r->assert($afterRevoke['is_premium'] === false);
  $r->assert(in_array('subscriber', $afterRevoke['roles'], true));

  Conexion::resetConnection();
});

$runner->test('Planes, paletas curadas y proyectos multi-semilla extendidos', function (ModularSuiteRunner $r) use ($setupMigratedMemoryDb): void {
  $setupMigratedMemoryDb();

  $allPlans = SubscriptionModels::getPlans(true);
  $r->assertSame(3, count($allPlans), 'Debe haber 3 planes sembrados');
  $activePlans = SubscriptionModels::getPlans(false);
  $r->assertSame(1, count($activePlans), 'Solo el plan free debe estar activo antes de conectar pasarela');

  $curated = CuratedPaletteModels::getAll();
  $r->assert(count($curated) >= 10, 'Debe haber al menos 10 paletas curadas');
  $saasCurated = CuratedPaletteModels::getAll('saas');
  $r->assert(count($saasCurated) >= 2, 'Debe filtrar categoría saas');

  $uid = (int)UserModels::registerUser([
    'username' => 'pro_creator',
    'email'    => 'pro@coloristia.test',
    'password' => AuthModule::hashPassword('secret123'),
  ]);

  $seeds = json_encode([
    ['hex' => '#635BFF', 'role' => 'primary'],
    ['hex' => '#00D4B6', 'role' => 'secondary'],
    ['hex' => '#FF7A59', 'role' => 'accent'],
  ]);
  $projId = (int)ProjectModels::saveProject($uid, 'Design System 2026', '#635BFF', [
    'seeds_json'   => $seeds,
    'harmony_key'  => 'triad',
    'combine_mode' => 'cross',
    'color_engine' => 'oklch',
    'variations'   => 12,
    'folder'       => 'Clientes',
    'tags_json'    => json_encode(['saas', 'dark']),
    'notes'        => 'Sistema principal',
    'is_favorite'  => 1,
  ]);

  $saved = ProjectModels::getById($projId, $uid);
  $r->assert($saved !== null);
  $r->assertSame('oklch', $saved['color_engine']);
  $r->assertSame(12, (int)$saved['variations']);
  $r->assertSame('Clientes', $saved['folder']);
  $r->assertSame(1, (int)$saved['is_favorite']);
  $r->assertSame(1, ProjectModels::countByUserId($uid));

  $prefReq = new UpdatePreferencesRequest();
  $r->assert($prefReq->validate(['preferred_mode' => 'premium', 'preferred_engine' => 'oklch'])['valid'] === true);
  $r->assert($prefReq->validate(['preferred_engine' => 'cmyk-x'])['valid'] === false);

  $roleReq = new AssignRoleRequest();
  $r->assert($roleReq->validate(['user_id' => 1, 'role_slug' => 'premium'])['valid'] === true);
  $r->assert($roleReq->validate(['user_id' => 1, 'role_slug' => 'super_invalid'])['valid'] === false);

  Conexion::resetConnection();
});

exit($runner->finish() ? 0 : 1);
