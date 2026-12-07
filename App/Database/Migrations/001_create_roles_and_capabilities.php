<?php

/**
 * Migración 001: Crea tablas de roles aditivos, capacidades, pivote role_capabilities y user_roles.
 */
return new class
{
  /**
   * Ejecuta la migración hacia adelante.
   *
   * @param PDO $pdo Conexión PDO activa.
   * @param string $driver Controlador SQL (sqlite|mysql|pgsql).
   * @return void
   */
  public function up(PDO $pdo, string $driver): void
  {
    if ($driver === "sqlite") {
      $pdo->exec("PRAGMA foreign_keys = ON;");

      $pdo->exec("CREATE TABLE IF NOT EXISTS roles (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        slug TEXT NOT NULL UNIQUE,
        name TEXT NOT NULL,
        description TEXT DEFAULT NULL,
        priority INTEGER NOT NULL DEFAULT 0,
        is_system INTEGER NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT NULL
      );");

      $pdo->exec("CREATE TABLE IF NOT EXISTS capabilities (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        slug TEXT NOT NULL UNIQUE,
        module TEXT NOT NULL DEFAULT 'general',
        description TEXT DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
      );");

      $pdo->exec("CREATE TABLE IF NOT EXISTS role_capabilities (
        role_id INTEGER NOT NULL,
        capability_id INTEGER NOT NULL,
        PRIMARY KEY (role_id, capability_id),
        FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
        FOREIGN KEY (capability_id) REFERENCES capabilities(id) ON DELETE CASCADE
      );");

      $pdo->exec("CREATE TABLE IF NOT EXISTS user_roles (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        role_id INTEGER NOT NULL,
        source TEXT NOT NULL DEFAULT 'manual',
        expires_at DATETIME DEFAULT NULL,
        granted_by INTEGER DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE (user_id, role_id),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
        FOREIGN KEY (granted_by) REFERENCES users(id) ON DELETE SET NULL
      );");

      $pdo->exec("CREATE INDEX IF NOT EXISTS idx_user_roles_user_id ON user_roles(user_id);");
      $pdo->exec("CREATE INDEX IF NOT EXISTS idx_user_roles_expires_at ON user_roles(expires_at);");
      return;
    }

    if ($driver === "pgsql") {
      $pdo->exec("CREATE TABLE IF NOT EXISTS roles (
        id SERIAL PRIMARY KEY,
        slug VARCHAR(64) NOT NULL UNIQUE,
        name VARCHAR(120) NOT NULL,
        description TEXT DEFAULT NULL,
        priority INTEGER NOT NULL DEFAULT 0,
        is_system SMALLINT NOT NULL DEFAULT 0,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT NULL
      );");

      $pdo->exec("CREATE TABLE IF NOT EXISTS capabilities (
        id SERIAL PRIMARY KEY,
        slug VARCHAR(120) NOT NULL UNIQUE,
        module VARCHAR(64) NOT NULL DEFAULT 'general',
        description TEXT DEFAULT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
      );");

      $pdo->exec("CREATE TABLE IF NOT EXISTS role_capabilities (
        role_id INTEGER NOT NULL REFERENCES roles(id) ON DELETE CASCADE,
        capability_id INTEGER NOT NULL REFERENCES capabilities(id) ON DELETE CASCADE,
        PRIMARY KEY (role_id, capability_id)
      );");

      $pdo->exec("CREATE TABLE IF NOT EXISTS user_roles (
        id SERIAL PRIMARY KEY,
        user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        role_id INTEGER NOT NULL REFERENCES roles(id) ON DELETE CASCADE,
        source VARCHAR(32) NOT NULL DEFAULT 'manual',
        expires_at TIMESTAMP DEFAULT NULL,
        granted_by INTEGER DEFAULT NULL REFERENCES users(id) ON DELETE SET NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT uq_user_roles_user_role UNIQUE (user_id, role_id)
      );");

      $pdo->exec("CREATE INDEX IF NOT EXISTS idx_user_roles_user_id ON user_roles(user_id);");
      $pdo->exec("CREATE INDEX IF NOT EXISTS idx_user_roles_expires_at ON user_roles(expires_at);");
      return;
    }

    // MySQL / MariaDB
    $pdo->exec("CREATE TABLE IF NOT EXISTS `roles` (
      `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `slug` VARCHAR(64) NOT NULL,
      `name` VARCHAR(120) NOT NULL,
      `description` TEXT DEFAULT NULL,
      `priority` INT NOT NULL DEFAULT 0,
      `is_system` TINYINT(1) NOT NULL DEFAULT 0,
      `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      `updated_at` DATETIME DEFAULT NULL,
      PRIMARY KEY (`id`),
      UNIQUE KEY `uq_roles_slug` (`slug`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `capabilities` (
      `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `slug` VARCHAR(120) NOT NULL,
      `module` VARCHAR(64) NOT NULL DEFAULT 'general',
      `description` TEXT DEFAULT NULL,
      `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      UNIQUE KEY `uq_capabilities_slug` (`slug`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `role_capabilities` (
      `role_id` INT UNSIGNED NOT NULL,
      `capability_id` INT UNSIGNED NOT NULL,
      PRIMARY KEY (`role_id`, `capability_id`),
      CONSTRAINT `fk_rc_role` FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE CASCADE,
      CONSTRAINT `fk_rc_cap` FOREIGN KEY (`capability_id`) REFERENCES `capabilities`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `user_roles` (
      `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `user_id` INT UNSIGNED NOT NULL,
      `role_id` INT UNSIGNED NOT NULL,
      `source` VARCHAR(32) NOT NULL DEFAULT 'manual',
      `expires_at` DATETIME DEFAULT NULL,
      `granted_by` INT UNSIGNED DEFAULT NULL,
      `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      UNIQUE KEY `uq_user_roles_user_role` (`user_id`, `role_id`),
      KEY `idx_user_roles_user_id` (`user_id`),
      KEY `idx_user_roles_expires_at` (`expires_at`),
      CONSTRAINT `fk_ur_role` FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
  }

  /**
   * Revierte la migración eliminando las tablas creadas.
   *
   * @param PDO $pdo Conexión PDO activa.
   * @param string $driver Controlador SQL.
   * @return void
   */
  public function down(PDO $pdo, string $driver): void
  {
    $pdo->exec("DROP TABLE IF EXISTS user_roles;");
    $pdo->exec("DROP TABLE IF EXISTS role_capabilities;");
    $pdo->exec("DROP TABLE IF EXISTS capabilities;");
    $pdo->exec("DROP TABLE IF EXISTS roles;");
  }
};
