<?php

namespace App\Models;

use Base\Builder\Builder;
use PDO;

/**
 * Modelo para consultar planes, suscripciones y transacciones preparadas para pasarela de pagos.
 */
class SubscriptionModels extends Builder
{
  protected $table = "subscriptions";
  protected array $fillable = [
    "user_id",
    "plan_id",
    "provider",
    "provider_customer_id",
    "provider_subscription_id",
    "status",
    "current_period_start",
    "current_period_end",
    "cancel_at_period_end",
    "canceled_at",
    "metadata_json",
    "created_at",
    "updated_at"
  ];

  /**
   * Lista los planes configurados en el sistema.
   *
   * @param bool $includeInactive Si es true retorna todos los planes; si es false solo los activos.
   * @param PDO|null $pdo Conexión PDO opcional.
   * @return array<int, array<string, mixed>>
   */
  public static function getPlans(bool $includeInactive = false, ?PDO $pdo = null): array
  {
    $builder = new Builder("plans", $pdo);
    if (!$builder->table_exist("plans")) {
      return [];
    }

    $builder->select("*");
    if (!$includeInactive) {
      $builder->where("is_active", "1");
    }
    $rows = $builder->orderBy("price_cents", "ASC")->get();
    return is_array($rows) ? $rows : [];
  }

  /**
   * Obtiene la suscripción activa o en prueba de un usuario.
   *
   * @param int|string $userId ID del usuario.
   * @param PDO|null $pdo Conexión PDO opcional.
   * @return array<string, mixed>|null Suscripción activa con datos del plan o null.
   */
  public static function getUserActiveSubscription(int|string $userId, ?PDO $pdo = null): ?array
  {
    $instance = new self(null, $pdo);
    if (!$instance->table_exist("subscriptions") || !$instance->table_exist("plans")) {
      return null;
    }

    $sql = "SELECT s.*, p.slug AS plan_slug, p.name AS plan_name, p.price_cents, p.currency, p.billing_interval
            FROM subscriptions s
            INNER JOIN plans p ON p.id = s.plan_id
            WHERE s.user_id = ? AND s.status IN ('active', 'trialing')
            ORDER BY s.id DESC
            LIMIT 1";

    $row = $instance->rawQueryOne($sql, [(int)$userId]);
    if ($row && isset($row[0]) && is_array($row[0])) {
      return $row[0];
    }
    return null;
  }

  /**
   * Lista el historial de transacciones de pago del usuario.
   *
   * @param int|string $userId ID del usuario.
   * @param int $limit Máximo de registros.
   * @param PDO|null $pdo Conexión PDO opcional.
   * @return array<int, array<string, mixed>>
   */
  public static function getUserTransactions(int|string $userId, int $limit = 20, ?PDO $pdo = null): array
  {
    $builder = new Builder("payment_transactions", $pdo);
    if (!$builder->table_exist("payment_transactions")) {
      return [];
    }

    $rows = $builder->select("*")
      ->where("user_id", (string)(int)$userId)
      ->orderBy("id", "DESC")
      ->limit($limit)
      ->get();

    return is_array($rows) ? $rows : [];
  }
}
