<?php

require_once dirname(__DIR__) . '/bootstrap.php';

use App\DatabaseComponent\SQLiteSetup;
use App\Models\LogModels;
use App\Models\ProjectModels;
use App\Models\UserModels;
use App\Models\VisitModels;
use App\Requests\DeleteProjectRequest;
use App\Requests\LoginRequest;
use App\Requests\RegisterRequest;
use App\Requests\RenameProjectRequest;
use App\Requests\SaveProjectRequest;
use App\Requests\UpdateColorSystemRequest;
use Base\Module\AuthModule;
use Core\Conexion;
use Core\ConfigLoader\LoadViewStyle;

$runner = new ModularSuiteRunner('Unit/ColoristiaModelsAndRequestsTest');

/**
 * Inicializa una base de datos SQLite en memoria aislada para pruebas unitarias.
 */
$setupMemoryDb = static function (): void {
  Conexion::resetConnection();
  $pdo = new PDO('sqlite::memory:');
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
  Conexion::setConnection($pdo);
  $res = SQLiteSetup::setupTables();
  if (isset($res['error']) || isset($res['exception'])) {
    throw new RuntimeException('Error configurando SQLite en memoria: ' . json_encode($res));
  }
};

$runner->test('UserModels: registro, búsquedas y actualización de sistema de color', function (ModularSuiteRunner $r) use ($setupMemoryDb): void {
  $setupMemoryDb();

  $userId = UserModels::registerUser([
    'username'     => '  paleta_dev  ',
    'email'        => 'DEV@Coloristia.Test',
    'password'     => AuthModule::hashPassword('secret123'),
    'color_system' => 'hsl',
  ]);
  $r->assert((int)$userId > 0, 'Debe insertar el usuario y retornar ID positivo');

  $byId = UserModels::findById($userId);
  $r->assert($byId !== null, 'findById debe encontrar el usuario');
  $r->assertSame('paleta_dev', $byId['username']);
  $r->assertSame('dev@coloristia.test', $byId['email']);
  $r->assertSame('hsl', $byId['color_system']);

  $r->assert(UserModels::usernameExists('paleta_dev') === true, 'usernameExists debe ser true');
  $r->assert(UserModels::emailExists('dev@coloristia.test') === true, 'emailExists debe ser true');
  $r->assert(UserModels::findByEmail('noexiste@coloristia.test') === null, 'findByEmail inexistente debe retornar null');

  UserModels::updateColorSystem($userId, 'cmyk');
  $r->assertSame('cmyk', UserModels::findById($userId)['color_system']);

  UserModels::updateColorSystem($userId, 'invalido');
  $r->assertSame('hex', UserModels::findById($userId)['color_system'], 'Sistema inválido debe caer a hex');

  Conexion::resetConnection();
});

$runner->test('ProjectModels: CRUD completo con aislamiento por usuario propietario (anti-IDOR)', function (ModularSuiteRunner $r) use ($setupMemoryDb): void {
  $setupMemoryDb();

  $userA = (int)UserModels::registerUser([
    'username' => 'owner_a',
    'email'    => 'a@coloristia.test',
    'password' => AuthModule::hashPassword('secret123'),
  ]);
  $userB = (int)UserModels::registerUser([
    'username' => 'owner_b',
    'email'    => 'b@coloristia.test',
    'password' => AuthModule::hashPassword('secret123'),
  ]);

  $projId = (int)ProjectModels::saveProject($userA, 'Marca Principal', 'c42127');
  $r->assert($projId > 0, 'Debe crear el proyecto');

  $fetched = ProjectModels::getById($projId, $userA);
  $r->assert($fetched !== null, 'El propietario debe ver su proyecto');
  $r->assertSame('#C42127', $fetched['hex_color'], 'Debe normalizar HEX a mayúsculas con #');
  $r->assertSame('Marca Principal', $fetched['project_name']);

  // Aislamiento entre usuarios
  $r->assert(ProjectModels::getById($projId, $userB) === null, 'Otro usuario no debe ver el proyecto');
  $r->assert(ProjectModels::updateProject($projId, $userB, 'Hackeado', '#000000') === false, 'Otro usuario no debe actualizar');
  $r->assert(ProjectModels::deleteProject($projId, $userB) === false, 'Otro usuario no debe eliminar');

  // Actualización y eliminación por propietario
  $r->assert(ProjectModels::updateProject($projId, $userA, 'Marca Editada', '#112233') === true);
  $updated = ProjectModels::getById($projId, $userA);
  $r->assertSame('Marca Editada', $updated['project_name']);
  $r->assertSame('#112233', $updated['hex_color']);

  $listA = ProjectModels::getByUserId($userA);
  $r->assertSame(1, count($listA));

  $r->assert(ProjectModels::deleteProject($projId, $userA) === true);
  $r->assert(ProjectModels::getById($projId, $userA) === null);

  Conexion::resetConnection();
});

$runner->test('LogModels y VisitModels: registro y lectura reciente', function (ModularSuiteRunner $r) use ($setupMemoryDb): void {
  $setupMemoryDb();

  $logId = LogModels::record('info', 'test.event', 'Mensaje de prueba', '{"ok":true}', 1);
  $r->assert((int)$logId > 0, 'LogModels::record debe insertar registro');
  $logs = LogModels::getRecent(5);
  $r->assertSame('test.event', $logs[0]['action'] ?? null);

  $visitId = VisitModels::recordVisit('127.0.0.1', 'ColoristiaTestAgent/1.0', '/', 'CL', 'Santiago');
  $r->assert((int)$visitId > 0, 'VisitModels::recordVisit debe insertar registro');
  $visits = VisitModels::getRecent(5);
  $r->assertSame('Santiago', $visits[0]['city'] ?? null);

  Conexion::resetConnection();
});

$runner->test('FormRequests: validación declarativa de autenticación y proyectos', function (ModularSuiteRunner $r): void {
  $loginReq = new LoginRequest();
  $r->assert($loginReq->validate(['identifier' => '', 'password' => ''])['valid'] === false);
  $r->assert($loginReq->validate(['identifier' => 'user', 'password' => '123456'])['valid'] === true);

  $regReq = new RegisterRequest();
  $r->assert($regReq->validate(['username' => 'ab', 'email' => 'bad', 'password' => '123'])['valid'] === false);
  $r->assert($regReq->validate(['username' => 'eber_ui', 'email' => 'eber@example.com', 'password' => '123456'])['valid'] === true);

  $sysReq = new UpdateColorSystemRequest();
  $r->assert($sysReq->validate(['color_system' => 'lab'])['valid'] === false);
  $r->assert($sysReq->validate(['color_system' => 'hsv'])['valid'] === true);

  $saveReq = new SaveProjectRequest();
  $r->assert($saveReq->validate(['project_name' => '', 'hex_color' => 'ZZZZZZ'])['valid'] === false);
  $r->assert($saveReq->validate(['project_name' => '', 'hex_color' => '#C42127'])['valid'] === true);
  $r->assert($saveReq->validate(['project_name' => 'Mini', 'hex_color' => 'f0a'])['valid'] === true);

  $renReq = new RenameProjectRequest();
  $r->assert($renReq->validate(['id' => '0', 'project_name' => 'Nuevo'])['valid'] === false);
  $r->assert($renReq->validate(['id' => '5', 'project_name' => 'Nuevo'])['valid'] === true);

  $delReq = new DeleteProjectRequest();
  $r->assert($delReq->validate(['id' => '-1'])['valid'] === false);
  $r->assert($delReq->validate(['id' => '12'])['valid'] === true);
});

$runner->test('Assets compilados, manifiesto y configuración SEO/JS válidos', function (ModularSuiteRunner $r): void {
  $minCss = ROOT_PATH . '/App/Public/Min/Css/css.min.css';
  $minJs = ROOT_PATH . '/App/Public/Min/Js/js.min.js';
  $manifestFile = ROOT_PATH . '/Cache/assets-manifest.php';
  $seoFile = ROOT_PATH . '/App/Config/seo.json';

  $r->assert(is_file($minCss) && filesize($minCss) > 1000, 'Debe existir css.min.css compilado');
  $r->assert(is_file($minJs) && filesize($minJs) > 1000, 'Debe existir js.min.js compilado');
  $r->assert(is_file($manifestFile), 'Debe existir Cache/assets-manifest.php');
  $r->assert(is_file($seoFile), 'Debe existir App/Config/seo.json');

  $cssContent = (string)file_get_contents($minCss);
  $r->assertSame(substr_count($cssContent, '{'), substr_count($cssContent, '}'), 'Llaves CSS deben estar balanceadas');

  $manifest = require $manifestFile;
  $r->assert(is_array($manifest) && !empty($manifest['min_js']), 'assets-manifest.php debe incluir min_js');

  $loadStyle = new LoadViewStyle();
  $urls = $loadStyle->getMinJsUrls();
  $r->assert(!empty($urls) && str_contains($urls[0], 'js.min.js?v='), 'getMinJsUrls() debe retornar URL versionada');
});

exit($runner->finish() ? 0 : 1);
