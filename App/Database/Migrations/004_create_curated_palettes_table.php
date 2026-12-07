<?php

/**
 * Migración 004: Crea tabla `curated_palettes` para la galería de inspiración.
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
      $pdo->exec("CREATE TABLE IF NOT EXISTS curated_palettes (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title TEXT NOT NULL,
        category TEXT NOT NULL DEFAULT 'editorial',
        seeds_json TEXT NOT NULL,
        harmony_key TEXT NOT NULL DEFAULT 'analogous',
        combine_mode TEXT NOT NULL DEFAULT 'single',
        is_premium INTEGER NOT NULL DEFAULT 0,
        sort_order INTEGER NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
      );");
      $pdo->exec("CREATE INDEX IF NOT EXISTS idx_curated_category ON curated_palettes(category);");
      return;
    }

    if ($driver === "pgsql") {
      $pdo->exec("CREATE TABLE IF NOT EXISTS curated_palettes (
        id SERIAL PRIMARY KEY,
        title VARCHAR(120) NOT NULL,
        category VARCHAR(48) NOT NULL DEFAULT 'editorial',
        seeds_json TEXT NOT NULL,
        harmony_key VARCHAR(40) NOT NULL DEFAULT 'analogous',
        combine_mode VARCHAR(20) NOT NULL DEFAULT 'single',
        is_premium SMALLINT NOT NULL DEFAULT 0,
        sort_order INTEGER NOT NULL DEFAULT 0,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
      );");
      $pdo->exec("CREATE INDEX IF NOT EXISTS idx_curated_category ON curated_palettes(category);");
      return;
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS `curated_palettes` (
      `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `title` VARCHAR(120) NOT NULL,
      `category` VARCHAR(48) NOT NULL DEFAULT 'editorial',
      `seeds_json` TEXT NOT NULL,
      `harmony_key` VARCHAR(40) NOT NULL DEFAULT 'analogous',
      `combine_mode` VARCHAR(20) NOT NULL DEFAULT 'single',
      `is_premium` TINYINT(1) NOT NULL DEFAULT 0,
      `sort_order` INT NOT NULL DEFAULT 0,
      `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      KEY `idx_curated_category` (`category`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
  }

  /**
   * Revierte la migración eliminando la tabla `curated_palettes`.
   *
   * @param PDO $pdo Conexión PDO activa.
   * @param string $driver Controlador SQL.
   * @return void
   */
  public function down(PDO $pdo, string $driver): void
  {
    $pdo->exec("DROP TABLE IF EXISTS curated_palettes;");
  }
};
