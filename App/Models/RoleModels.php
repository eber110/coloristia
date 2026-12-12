<?php

namespace App\Models;

use Base\Builder\Builder;
use PDO;

/**
 * Modelo para gestión de roles aditivos, capacidades y permisos por usuario.
 */
class RoleModels extends Builder
{
  protected $table = "roles";
  protected array $fillable = [
    "slug",
    "name",
    "description",
    "priority",
    "is_system",
    "created_at",
    "updated_at"
  ];

  /**
   * Capacidades por defecto para visitantes invitados (fallback seguro).
   *
   * @var array<int, string>
   */
  public const DEFAULT_GUEST_CAPS = [
    "palette.generate",
    "palette.view.columns",
    "palette.view.strips",
    "palette.lock",
    "palette.export.basic",
    "palette.url_share",
  ];

  /**
   * Capacidades completas de estudio (sin administración) otorgadas a todo usuario registrado
   * mientras el modo Premium esté dormido (`PREMIUM_ENABLED = false`).
   *
   * @var array<int, string>
   */
  public const DEFAULT_REGISTERED_STUDIO_CAPS = [
    "project.save.basic",
    "seeds.multi.basic",
    "image.extract.basic",
    "preferences.save",
    "mode.premium",
    "seeds.multi.pro",
    "engine.oklch",
    "palette.neutrals",
    "palette.semantics",
    "palette.view.wheel",
    "palette.view.mockup",
    "palette.view.matrix",
    "palette.vision_sim",
    "image.extract.pro",
    "palette.gradients",
    "palette.export.pro",
    "project.save.unlimited",
    "project.tags",
  ];

  /**
   * Override opcional del flag `PREMIUM_ENABLED` para pruebas automatizadas.
   *
   * @var bool|null
   */
  public static ?bool $overridePremiumEnabled = null;

  /**
   * Indica si el sistema de suscripción/paywall Premium está activo.
   * Cuando retorna `false`, el modo Premium permanece dormido (conservando BD y roles)
   * y todo usuario registrado accede gratis a todas las herramientas del estudio.
   *
   * @return bool
   */
  public static function isPremiumEnabled(): bool
  {
    if (self::$overridePremiumEnabled !== null) {
      return self::$overridePremiumEnabled;
    }
    return defined("PREMIUM_ENABLED") ? (bool)PREMIUM_ENABLED : false;
  }

  /**
   * Obtiene todas las capacidades de estudio (guest + subscriber + premium, excluyendo admin).
   *
   * @param PDO|null $pdo Conexión PDO opcional.
   * @return array<int, string>
   */
  public static function getStudioCapabilities(?PDO $pdo = null): array
  {
    $fallback = array_values(array_unique(array_merge(
      self::DEFAULT_GUEST_CAPS,
      self::DEFAULT_REGISTERED_STUDIO_CAPS
    )));

    $instance = new self(null, $pdo);
    if (
      !$instance->table_exist("roles")
      || !$instance->table_exist("capabilities")
      || !$instance->table_exist("role_capabilities")
    ) {
      return $fallback;
    }

    $sql = "SELECT DISTINCT c.slug
            FROM capabilities c
            INNER JOIN role_capabilities rc ON rc.capability_id = c.id
            INNER JOIN roles r ON r.id = rc.role_id
            WHERE r.slug IN ('guest', 'subscriber', 'premium')
            ORDER BY c.slug ASC";

    $rows = $instance->rawQuery($sql);
    if (!$rows) {
      return $fallback;
    }

    $dbCaps = array_map(static fn(array $row): string => (string)($row["slug"] ?? ""), $rows);
    $dbCaps = array_filter($dbCaps, static fn(string $slug): bool => $slug !== "" && !str_starts_with($slug, "admin."));

    return array_values(array_unique(array_merge($fallback, $dbCaps)));
  }

  /**
   * Aplica el acceso completo de estudio sobre un resumen de roles cuando `PREMIUM_ENABLED` es `false`
   * y el usuario está registrado, sin alterar sus roles reales en base de datos ni otorgar permisos admin.
   *
   * @param array<string, mixed> $summary Resumen base de roles/capacidades.
   * @param int|null $userId ID del usuario autenticado o null para invitado.
   * @param PDO|null $pdo Conexión PDO opcional.
   * @return array<string, mixed>
   */
  public static function applyDormantStudioAccess(array $summary, ?int $userId, ?PDO $pdo = null): array
  {
    $isRegistered = $userId !== null && $userId > 0;
    if (!self::isPremiumEnabled() && $isRegistered) {
      $studioCaps = self::getStudioCapabilities($pdo);
      $existingCaps = is_array($summary["capabilities"] ?? null) ? $summary["capabilities"] : [];
      $summary["capabilities"] = array_values(array_unique(array_merge($existingCaps, $studioCaps)));
      $summary["has_full_studio"] = true;
      return $summary;
    }

    $summary["has_full_studio"] = $isRegistered && !empty($summary["is_premium"]);
    return $summary;
  }

  /**
   * Resuelve el resumen efectivo de roles y capacidades aplicando el modo Premium dormido
   * (todo usuario registrado recibe todas las capacidades de estudio; visitantes solo `guest`).
   *
   * @param int|null $userId ID del usuario o null para invitado.
   * @param PDO|null $pdo Conexión PDO opcional.
   * @return array{role_id: int, role_name: string, roles: array<int, string>, capabilities: array<int, string>, is_premium: bool, is_admin: bool, has_full_studio: bool}
   */
  public static function getEffectiveRoleSummary(?int $userId, ?PDO $pdo = null): array
  {
    $summary = self::getUserRoleSummary($userId, $pdo);
    return self::applyDormantStudioAccess($summary, $userId, $pdo);
  }

  /**
   * Obtiene un rol por su slug.
   *
   * @param string $slug Slug único del rol (ej. 'premium', 'admin').
   * @param PDO|null $pdo Conexión PDO opcional.
   * @return array<string, mixed>|null Registro del rol o null si no existe.
   */
  public static function getRoleBySlug(string $slug, ?PDO $pdo = null): ?array
  {
    $instance = new self(null, $pdo);
    if (!$instance->table_exist("roles")) {
      return null;
    }

    $result = $instance->select("*")->where("slug", strtolower(trim($slug)))->get_one();
    if ($result && isset($result[0]) && is_array($result[0])) {
      return $result[0];
    }
    return null;
  }

  /**
   * Lista todos los roles registrados ordenados por prioridad descendente.
   *
   * @param PDO|null $pdo Conexión PDO opcional.
   * @return array<int, array<string, mixed>>
   */
  public static function listAllRoles(?PDO $pdo = null): array
  {
    $instance = new self(null, $pdo);
    if (!$instance->table_exist("roles")) {
      return [];
    }

    $rows = $instance->select("*")->orderBy("priority", "DESC")->get();
    return is_array($rows) ? $rows : [];
  }

  /**
   * Obtiene los roles activos (no expirados) asignados a un usuario.
   *
   * @param int|string $userId ID del usuario.
   * @param PDO|null $pdo Conexión PDO opcional.
   * @return array<int, array<string, mixed>> Lista de roles activos con metadata de asignación.
   */
  public static function getUserRoles(int|string $userId, ?PDO $pdo = null): array
  {
    $instance = new self(null, $pdo);
    if (!$instance->table_exist("roles") || !$instance->table_exist("user_roles")) {
      return [];
    }

    $now = date("Y-m-d H:i:s");
    $sql = "SELECT r.id, r.slug, r.name, r.priority, ur.source, ur.expires_at, ur.created_at AS granted_at
            FROM user_roles ur
            INNER JOIN roles r ON r.id = ur.role_id
            WHERE ur.user_id = ? AND (ur.expires_at IS NULL OR ur.expires_at > ?)
            ORDER BY r.priority DESC, r.id ASC";

    $rows = $instance->rawQuery($sql, [(int)$userId, $now]);
    return is_array($rows) ? $rows : [];
  }

  /**
   * Obtiene las capacidades base asociadas al rol `guest`.
   *
   * @param PDO|null $pdo Conexión PDO opcional.
   * @return array<int, string> Slugs de capacidades de invitado.
   */
  public static function getGuestCapabilities(?PDO $pdo = null): array
  {
    $instance = new self(null, $pdo);
    if (
      !$instance->table_exist("roles")
      || !$instance->table_exist("capabilities")
      || !$instance->table_exist("role_capabilities")
    ) {
      return self::DEFAULT_GUEST_CAPS;
    }

    $sql = "SELECT c.slug
            FROM capabilities c
            INNER JOIN role_capabilities rc ON rc.capability_id = c.id
            INNER JOIN roles r ON r.id = rc.role_id
            WHERE r.slug = ?
            ORDER BY c.id ASC";

    $rows = $instance->rawQuery($sql, ["guest"]);
    if (!$rows) {
      return self::DEFAULT_GUEST_CAPS;
    }

    return array_values(array_unique(array_map(static fn(array $row): string => (string)$row["slug"], $rows)));
  }

  /**
   * Calcula la unión aditiva de capacidades activas de un usuario.
   * Incluye siempre las capacidades base de `guest` más las de sus roles activos.
   *
   * @param int|null $userId ID del usuario (null si es visitante anónimo).
   * @param PDO|null $pdo Conexión PDO opcional.
   * @return array<int, string> Lista única de slugs de capacidades.
   */
  public static function getUserCapabilities(?int $userId, ?PDO $pdo = null): array
  {
    $caps = self::getGuestCapabilities($pdo);
    if (!$userId || $userId <= 0) {
      return $caps;
    }

    $instance = new self(null, $pdo);
    if (
      !$instance->table_exist("user_roles")
      || !$instance->table_exist("role_capabilities")
      || !$instance->table_exist("capabilities")
    ) {
      return $caps;
    }

    $now = date("Y-m-d H:i:s");
    $sql = "SELECT DISTINCT c.slug
            FROM capabilities c
            INNER JOIN role_capabilities rc ON rc.capability_id = c.id
            INNER JOIN user_roles ur ON ur.role_id = rc.role_id
            WHERE ur.user_id = ? AND (ur.expires_at IS NULL OR ur.expires_at > ?)
            ORDER BY c.slug ASC";

    $rows = $instance->rawQuery($sql, [$userId, $now]);
    foreach ($rows as $row) {
      $slug = (string)($row["slug"] ?? "");
      if ($slug !== "") {
        $caps[] = $slug;
      }
    }

    return array_values(array_unique($caps));
  }

  /**
   * Verifica si un usuario posee una capacidad específica.
   *
   * @param int|null $userId ID del usuario o null para invitado.
   * @param string $capability Slug de la capacidad requerida.
   * @param PDO|null $pdo Conexión PDO opcional.
   * @return bool True si posee la capacidad.
   */
  public static function userHasCapability(?int $userId, string $capability, ?PDO $pdo = null): bool
  {
    $caps = self::getUserCapabilities($userId, $pdo);
    return in_array(trim($capability), $caps, true);
  }

  /**
   * Resuelve el resumen completo de roles y capacidades para Session::setRoleResolver().
   *
   * @param int|null $userId ID del usuario o null para invitado.
   * @param PDO|null $pdo Conexión PDO opcional.
   * @return array{role_id: int, role_name: string, roles: array<int, string>, capabilities: array<int, string>, is_premium: bool, is_admin: bool}
   */
  public static function getUserRoleSummary(?int $userId, ?PDO $pdo = null): array
  {
    $guestCaps = self::getGuestCapabilities($pdo);

    if (!$userId || $userId <= 0) {
      return [
        "role_id"      => 0,
        "role_name"    => "guest",
        "roles"        => ["guest"],
        "capabilities" => $guestCaps,
        "is_premium"   => false,
        "is_admin"     => false,
      ];
    }

    $activeRoles = self::getUserRoles($userId, $pdo);
    $roleSlugs = array_values(array_unique(array_map(static fn(array $r): string => (string)$r["slug"], $activeRoles)));
    if ($roleSlugs === []) {
      $roleSlugs = ["subscriber"];
    }

    $primaryRoleId = 0;
    $primaryRoleName = $roleSlugs[0];

    // Prioriza 'admin' como role_name para compatibilidad directa con Session::admin()
    foreach ($activeRoles as $r) {
      if (($r["slug"] ?? "") === "admin") {
        $primaryRoleId = (int)$r["id"];
        $primaryRoleName = "admin";
        break;
      }
    }
    if ($primaryRoleName !== "admin" && isset($activeRoles[0])) {
      $primaryRoleId = (int)$activeRoles[0]["id"];
      $primaryRoleName = (string)$activeRoles[0]["slug"];
    }

    $capabilities = self::getUserCapabilities($userId, $pdo);
    $isAdmin = in_array("admin", $roleSlugs, true) || in_array("admin.access", $capabilities, true);
    $isPremium = $isAdmin || in_array("premium", $roleSlugs, true) || in_array("mode.premium", $capabilities, true);

    return [
      "role_id"      => $primaryRoleId,
      "role_name"    => $primaryRoleName,
      "roles"        => $roleSlugs,
      "capabilities" => $capabilities,
      "is_premium"   => $isPremium,
      "is_admin"     => $isAdmin,
    ];
  }

  /**
   * Asigna un rol de forma aditiva e idempotente a un usuario.
   *
   * @param int|string $userId ID del usuario.
   * @param string $roleSlug Slug del rol (ej. 'subscriber', 'premium', 'admin').
   * @param string $source Origen (system|manual|subscription|promo).
   * @param string|null $expiresAt Fecha de expiración (YYYY-MM-DD HH:MM:SS) o null si es permanente.
   * @param int|null $grantedBy ID del usuario administrador que otorga el rol.
   * @param PDO|null $pdo Conexión PDO opcional.
   * @return bool True si se asignó o actualizó correctamente.
   */
  public static function assignRole(
    int|string $userId,
    string $roleSlug,
    string $source = "manual",
    ?string $expiresAt = null,
    ?int $grantedBy = null,
    ?PDO $pdo = null
  ): bool {
    $role = self::getRoleBySlug($roleSlug, $pdo);
    if (!$role) {
      return false;
    }

    $roleId = (int)$role["id"];
    $uid = (int)$userId;
    if ($uid <= 0) {
      return false;
    }

    $validSources = ["system", "manual", "subscription", "promo"];
    if (!in_array($source, $validSources, true)) {
      $source = "manual";
    }

    $pivot = (new Builder("user_roles", $pdo))->fillable([
      "user_id",
      "role_id",
      "source",
      "expires_at",
      "granted_by",
      "created_at",
    ]);

    $existing = $pivot->select("id")
      ->where("user_id", (string)$uid)
      ->where("role_id", (string)$roleId)
      ->get_one();

    if ($existing && isset($existing[0]["id"])) {
      $pivot->update("id", (string)$existing[0]["id"], [
        "source"     => $source,
        "expires_at" => $expiresAt,
        "granted_by" => $grantedBy,
      ]);
      return true;
    }

    $inserted = $pivot->create([
      "user_id"    => $uid,
      "role_id"    => $roleId,
      "source"     => $source,
      "expires_at" => $expiresAt,
      "granted_by" => $grantedBy,
      "created_at" => date("Y-m-d H:i:s"),
    ]);

    return $inserted !== false;
  }

  /**
   * Revoca un rol específico de un usuario sin afectar sus demás roles aditivos.
   *
   * @param int|string $userId ID del usuario.
   * @param string $roleSlug Slug del rol a revocar.
   * @param PDO|null $pdo Conexión PDO opcional.
   * @return bool True si existía y fue revocado.
   */
  public static function revokeRole(int|string $userId, string $roleSlug, ?PDO $pdo = null): bool
  {
    $role = self::getRoleBySlug($roleSlug, $pdo);
    if (!$role) {
      return false;
    }

    $pivot = new Builder("user_roles", $pdo);
    $existing = $pivot->select("id")
      ->where("user_id", (string)(int)$userId)
      ->where("role_id", (string)(int)$role["id"])
      ->get_one();

    if (!$existing || !isset($existing[0]["id"])) {
      return false;
    }

    $pivot->delete("id", (string)$existing[0]["id"]);
    return true;
  }
}
