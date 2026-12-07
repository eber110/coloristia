<?php

/**
 * Migración 002: Crea tablas preparadas para planes, suscripciones y transacciones de pago.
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

      $pdo->exec("CREATE TABLE IF NOT EXISTS plans (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        slug TEXT NOT NULL UNIQUE,
        name TEXT NOT NULL,
        description TEXT DEFAULT NULL,
        role_id INTEGER NOT NULL,
        price_cents INTEGER NOT NULL DEFAULT 0,
        currency TEXT NOT NULL DEFAULT 'USD',
        billing_interval TEXT NOT NULL DEFAULT 'month',
        features_json TEXT DEFAULT NULL,
        is_active INTEGER NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT NULL,
        FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT
      );");

      $pdo->exec("CREATE TABLE IF NOT EXISTS subscriptions (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        plan_id INTEGER NOT NULL,
        provider TEXT NOT NULL DEFAULT 'manual',
        provider_customer_id TEXT DEFAULT NULL,
        provider_subscription_id TEXT DEFAULT NULL,
        status TEXT NOT NULL DEFAULT 'active',
        current_period_start DATETIME DEFAULT NULL,
        current_period_end DATETIME DEFAULT NULL,
        cancel_at_period_end INTEGER NOT NULL DEFAULT 0,
        canceled_at DATETIME DEFAULT NULL,
        metadata_json TEXT DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT NULL,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (plan_id) REFERENCES plans(id) ON DELETE RESTRICT
      );");

      $pdo->exec("CREATE TABLE IF NOT EXISTS payment_transactions (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        subscription_id INTEGER DEFAULT NULL,
        provider TEXT NOT NULL,
        provider_payment_id TEXT NOT NULL,
        amount_cents INTEGER NOT NULL DEFAULT 0,
        currency TEXT NOT NULL DEFAULT 'USD',
        status TEXT NOT NULL DEFAULT 'pending',
        payload_json TEXT DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE (provider, provider_payment_id),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (subscription_id) REFERENCES subscriptions(id) ON DELETE SET NULL
      );");

      $pdo->exec("CREATE INDEX IF NOT EXISTS idx_subscriptions_user_status ON subscriptions(user_id, status);");
      $pdo->exec("CREATE INDEX IF NOT EXISTS idx_payment_tx_user_id ON payment_transactions(user_id);");
      return;
    }

    if ($driver === "pgsql") {
      $pdo->exec("CREATE TABLE IF NOT EXISTS plans (
        id SERIAL PRIMARY KEY,
        slug VARCHAR(64) NOT NULL UNIQUE,
        name VARCHAR(120) NOT NULL,
        description TEXT DEFAULT NULL,
        role_id INTEGER NOT NULL REFERENCES roles(id) ON DELETE RESTRICT,
        price_cents INTEGER NOT NULL DEFAULT 0,
        currency VARCHAR(10) NOT NULL DEFAULT 'USD',
        billing_interval VARCHAR(24) NOT NULL DEFAULT 'month',
        features_json TEXT DEFAULT NULL,
        is_active SMALLINT NOT NULL DEFAULT 0,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT NULL
      );");

      $pdo->exec("CREATE TABLE IF NOT EXISTS subscriptions (
        id SERIAL PRIMARY KEY,
        user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        plan_id INTEGER NOT NULL REFERENCES plans(id) ON DELETE RESTRICT,
        provider VARCHAR(32) NOT NULL DEFAULT 'manual',
        provider_customer_id VARCHAR(128) DEFAULT NULL,
        provider_subscription_id VARCHAR(128) DEFAULT NULL,
        status VARCHAR(32) NOT NULL DEFAULT 'active',
        current_period_start TIMESTAMP DEFAULT NULL,
        current_period_end TIMESTAMP DEFAULT NULL,
        cancel_at_period_end SMALLINT NOT NULL DEFAULT 0,
        canceled_at TIMESTAMP DEFAULT NULL,
        metadata_json TEXT DEFAULT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT NULL
      );");

      $pdo->exec("CREATE TABLE IF NOT EXISTS payment_transactions (
        id SERIAL PRIMARY KEY,
        user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        subscription_id INTEGER DEFAULT NULL REFERENCES subscriptions(id) ON DELETE SET NULL,
        provider VARCHAR(32) NOT NULL,
        provider_payment_id VARCHAR(128) NOT NULL,
        amount_cents INTEGER NOT NULL DEFAULT 0,
        currency VARCHAR(10) NOT NULL DEFAULT 'USD',
        status VARCHAR(32) NOT NULL DEFAULT 'pending',
        payload_json TEXT DEFAULT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT uq_payment_provider_id UNIQUE (provider, provider_payment_id)
      );");

      $pdo->exec("CREATE INDEX IF NOT EXISTS idx_subscriptions_user_status ON subscriptions(user_id, status);");
      $pdo->exec("CREATE INDEX IF NOT EXISTS idx_payment_tx_user_id ON payment_transactions(user_id);");
      return;
    }

    // MySQL / MariaDB
    $pdo->exec("CREATE TABLE IF NOT EXISTS `plans` (
      `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `slug` VARCHAR(64) NOT NULL,
      `name` VARCHAR(120) NOT NULL,
      `description` TEXT DEFAULT NULL,
      `role_id` INT UNSIGNED NOT NULL,
      `price_cents` INT NOT NULL DEFAULT 0,
      `currency` VARCHAR(10) NOT NULL DEFAULT 'USD',
      `billing_interval` VARCHAR(24) NOT NULL DEFAULT 'month',
      `features_json` TEXT DEFAULT NULL,
      `is_active` TINYINT(1) NOT NULL DEFAULT 0,
      `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      `updated_at` DATETIME DEFAULT NULL,
      PRIMARY KEY (`id`),
      UNIQUE KEY `uq_plans_slug` (`slug`),
      CONSTRAINT `fk_plans_role` FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `subscriptions` (
      `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `user_id` INT UNSIGNED NOT NULL,
      `plan_id` INT UNSIGNED NOT NULL,
      `provider` VARCHAR(32) NOT NULL DEFAULT 'manual',
      `provider_customer_id` VARCHAR(128) DEFAULT NULL,
      `provider_subscription_id` VARCHAR(128) DEFAULT NULL,
      `status` VARCHAR(32) NOT NULL DEFAULT 'active',
      `current_period_start` DATETIME DEFAULT NULL,
      `current_period_end` DATETIME DEFAULT NULL,
      `cancel_at_period_end` TINYINT(1) NOT NULL DEFAULT 0,
      `canceled_at` DATETIME DEFAULT NULL,
      `metadata_json` TEXT DEFAULT NULL,
      `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      `updated_at` DATETIME DEFAULT NULL,
      PRIMARY KEY (`id`),
      KEY `idx_subscriptions_user_status` (`user_id`, `status`),
      CONSTRAINT `fk_subs_plan` FOREIGN KEY (`plan_id`) REFERENCES `plans`(`id`) ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `payment_transactions` (
      `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `user_id` INT UNSIGNED NOT NULL,
      `subscription_id` INT UNSIGNED DEFAULT NULL,
      `provider` VARCHAR(32) NOT NULL,
      `provider_payment_id` VARCHAR(128) NOT NULL,
      `amount_cents` INT NOT NULL DEFAULT 0,
      `currency` VARCHAR(10) NOT NULL DEFAULT 'USD',
      `status` VARCHAR(32) NOT NULL DEFAULT 'pending',
      `payload_json` TEXT DEFAULT NULL,
      `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      UNIQUE KEY `uq_payment_provider_id` (`provider`, `provider_payment_id`),
      KEY `idx_payment_tx_user_id` (`user_id`),
      CONSTRAINT `fk_ptx_sub` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions`(`id`) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
  }

  /**
   * Revierte la migración eliminando las tablas de facturación.
   *
   * @param PDO $pdo Conexión PDO activa.
   * @param string $driver Controlador SQL.
   * @return void
   */
  public function down(PDO $pdo, string $driver): void
  {
    $pdo->exec("DROP TABLE IF EXISTS payment_transactions;");
    $pdo->exec("DROP TABLE IF EXISTS subscriptions;");
    $pdo->exec("DROP TABLE IF EXISTS plans;");
  }
};
