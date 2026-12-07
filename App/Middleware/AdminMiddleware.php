<?php

namespace App\Middleware;

/**
 * Middleware específico que exige la capacidad administrativa `admin.access`.
 */
class AdminMiddleware extends CapabilityMiddleware
{
  protected string $requiredCapability = "admin.access";
}
