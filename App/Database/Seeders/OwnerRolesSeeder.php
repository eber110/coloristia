<?php

namespace App\Database\Seeders;

use App\Models\RoleModels;
use Base\Builder\Builder;
use PDO;

/**
 * Asigna roles aditivos (`admin` + `subscriber` + `premium`) al usuario dueño
 * y asegura el rol base `subscriber` para usuarios existentes sin roles.
 */
class OwnerRolesSeeder
{
  /**
   * Ejecuta la asignación de roles del dueño e inicialización de usuarios existentes.
   *
   * @param PDO $pdo Conexión PDO activa.
   * @param string $driver Controlador SQL.
   * @return void
   */
  public function run(PDO $pdo, string $driver): void
  {
    $userBuilder = new Builder("users", $pdo);
    $allUsers = $userBuilder->select("id", "username", "email")->get();
    if (!is_array($allUsers) || $allUsers === []) {
      return;
    }

    $ownerEmail = strtolower(trim((string)($_ENV["OWNER_EMAIL"] ?? "eber.sanchez.c@gmail.com")));
    $ownerUsername = strtolower(trim((string)($_ENV["OWNER_USERNAME"] ?? "eber")));

    foreach ($allUsers as $u) {
      $uid = (int)($u["id"] ?? 0);
      if ($uid <= 0) {
        continue;
      }

      // Todos los usuarios registrados reciben `subscriber` si no lo tienen
      RoleModels::assignRole($uid, "subscriber", "system", null, null, $pdo);

      $email = strtolower(trim((string)($u["email"] ?? "")));
      $username = strtolower(trim((string)($u["username"] ?? "")));

      if (($ownerEmail !== "" && $email === $ownerEmail) || ($ownerUsername !== "" && $username === $ownerUsername)) {
        RoleModels::assignRole($uid, "premium", "system", null, null, $pdo);
        RoleModels::assignRole($uid, "admin", "system", null, null, $pdo);
      }
    }
  }
}
