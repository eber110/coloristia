<?php

namespace App\Middleware;

use Base\Middleware\RateLimitMiddleware;

/**
 * Middleware de límite de tasa estricto para endpoints críticos de alta sensibilidad (ej. registro).
 * Limita a 10 solicitudes por ventana de 10 minutos por IP y ruta.
 */
class StrictRateLimitMiddleware extends RateLimitMiddleware
{
  /**
   * Inicializa el middleware con un umbral estricto por defecto (10 intentos / 600s).
   *
   * @param int|null $maxAttempts Máximo de peticiones permitidas por ventana.
   * @param int|null $windowSeconds Duración de la ventana en segundos.
   * @param string $prefix Prefijo de namespace del bucket.
   * @param string|null $storagePath Ruta personalizada del almacén JSON.
   */
  public function __construct(
    ?int $maxAttempts = 10,
    ?int $windowSeconds = 600,
    string $prefix = "strict_rate_limit",
    ?string $storagePath = null
  ) {
    parent::__construct($maxAttempts, $windowSeconds, $prefix, $storagePath);
  }
}
