<?php

/**
 * Migración 003: Extiende de forma segura las tablas existentes `users` y `projects`.
 */
return new class
{
  /**
   * Obtiene los nombres de columnas existentes de una tabla.
   *
   * @param PDO $pdo Conexión PDO activa.
   * @param string $driver Controlador SQL.
   * @param string $table Nombre de la tabla.
   * @return array<int, string>
   */
  private function getColumns(PDO $pdo, string $driver, string $table): array
  {
    if ($driver === "sqlite") {
      $rows = $pdo->query("PRAGMA table_info({$table})")->fetchAll(PDO::FETCH_ASSOC);
      return array_map(static fn(array $r): string => (string)$r["name"], $rows ?: []);
    }

    if ($driver === "pgsql") {
      $stmt = $pdo->prepare(
        "SELECT column_name FROM information_schema.columns WHERE table_name = :t"
      );
      $stmt->execute([":t" => $table]);
      return array_map("strval", $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
    }

    $stmt = $pdo->query("SHOW COLUMNS FROM `{$table}`");
    $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    return array_map(static fn(array $r): string => (string)$r["Field"], $rows);
  }

  /**
   * Agrega una columna solo si no existe previamente en la tabla.
   *
   * @param PDO $pdo Conexión PDO activa.
   * @param string $driver Controlador SQL.
   * @param string $table Nombre de la tabla.
   * @param string $column Nombre de la columna.
   * @param string $definition Definición SQL de la columna.
   * @return void
   */
  private function addColumnIfMissing(PDO $pdo, string $driver, string $table, string $column, string $definition): void
  {
    $existing = $this->getColumns($pdo, $driver, $table);
    if (in_array($column, $existing, true)) {
      return;
    }

    $pdo->exec("ALTER TABLE {$table} ADD COLUMN {$column} {$definition};");
  }

  /**
   * Ejecuta la migración hacia adelante.
   *
   * @param PDO $pdo Conexión PDO activa.
   * @param string $driver Controlador SQL.
   * @return void
   */
  public function up(PDO $pdo, string $driver): void
  {
    // Extensión de `users` con preferencias de modo, motor y vista
    $this->addColumnIfMissing($pdo, $driver, "users", "preferred_mode", "VARCHAR(20) NOT NULL DEFAULT 'standard'");
    $this->addColumnIfMissing($pdo, $driver, "users", "preferred_engine", "VARCHAR(20) NOT NULL DEFAULT 'hsv'");
    $this->addColumnIfMissing($pdo, $driver, "users", "preferred_view", "VARCHAR(20) NOT NULL DEFAULT 'columns'");

    // Extensión retrocompatible de `projects` para multi-semilla, etiquetas, carpetas y notas
    $this->addColumnIfMissing($pdo, $driver, "projects", "seeds_json", "TEXT DEFAULT NULL");
    $this->addColumnIfMissing($pdo, $driver, "projects", "harmony_key", "VARCHAR(40) DEFAULT 'analogous'");
    $this->addColumnIfMissing($pdo, $driver, "projects", "combine_mode", "VARCHAR(20) DEFAULT 'single'");
    $this->addColumnIfMissing($pdo, $driver, "projects", "color_engine", "VARCHAR(20) DEFAULT 'hsv'");
    $this->addColumnIfMissing($pdo, $driver, "projects", "variations", "INTEGER NOT NULL DEFAULT 6");
    $this->addColumnIfMissing($pdo, $driver, "projects", "folder", "VARCHAR(80) DEFAULT NULL");
    $this->addColumnIfMissing($pdo, $driver, "projects", "tags_json", "TEXT DEFAULT NULL");
    $this->addColumnIfMissing($pdo, $driver, "projects", "notes", "TEXT DEFAULT NULL");
    $this->addColumnIfMissing($pdo, $driver, "projects", "is_favorite", "INTEGER NOT NULL DEFAULT 0");
  }

  /**
   * Revierte la migración (en SQLite requiere recreación o no-op seguro; en MySQL/PGSQL elimina columnas).
   *
   * @param PDO $pdo Conexión PDO activa.
   * @param string $driver Controlador SQL.
   * @return void
   */
  public function down(PDO $pdo, string $driver): void
  {
    $userCols = ["preferred_mode", "preferred_engine", "preferred_view"];
    $projectCols = [
      "seeds_json",
      "harmony_key",
      "combine_mode",
      "color_engine",
      "variations",
      "folder",
      "tags_json",
      "notes",
      "is_favorite",
    ];

    $existingUsers = $this->getColumns($pdo, $driver, "users");
    foreach ($userCols as $col) {
      if (in_array($col, $existingUsers, true)) {
        $pdo->exec("ALTER TABLE users DROP COLUMN {$col};");
      }
    }

    $existingProjects = $this->getColumns($pdo, $driver, "projects");
    foreach ($projectCols as $col) {
      if (in_array($col, $existingProjects, true)) {
        $pdo->exec("ALTER TABLE projects DROP COLUMN {$col};");
      }
    }
  }
};
