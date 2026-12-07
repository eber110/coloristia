<?php

namespace App\Database\Seeders;

use Base\Database\Seeder;
use PDO;

/**
 * Seeder maestro de Coloristia que ejecuta los seeders en orden de dependencia.
 */
class DatabaseSeeder
{
  /**
   * Ejecuta todos los seeders iniciales de Coloristia.
   *
   * @param PDO $pdo Conexión PDO activa.
   * @param string $driver Controlador SQL.
   * @return void
   */
  public function run(PDO $pdo, string $driver): void
  {
    $basePath = defined("ROOT_PATH") ? (string)ROOT_PATH : dirname(__DIR__, 3);
    $runner = new Seeder($pdo, $basePath, $driver);
    $runner->call([
      RolesAndCapabilitiesSeeder::class,
      PlansSeeder::class,
      CuratedPalettesSeeder::class,
      OwnerRolesSeeder::class,
    ]);
  }
}
