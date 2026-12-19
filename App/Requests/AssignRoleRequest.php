<?php

namespace App\Requests;

use Base\Http\FormRequest;

/**
 * Validación declarativa para asignar o revocar roles aditivos desde administración.
 */
class AssignRoleRequest extends FormRequest
{
  /**
   * Reglas de validación para asignación/revocación de rol.
   *
   * @return array<string, string>
   */
  public function rules(): array
  {
    return [
      "user_id"    => "required|integer|min:1",
      "role_slug"  => "required|string|in:guest,subscriber,premium,admin",
      "source"     => "nullable|string|in:system,manual,subscription,promo",
      "expires_at" => "nullable|regex:/^\d{4}-\d{2}-\d{2}( \d{2}:\d{2}:\d{2})?$/",
    ];
  }

  /**
   * Mensajes personalizados en español.
   *
   * @return array<string, string>
   */
  public function messages(): array
  {
    return [
      "user_id.required"   => "Debes indicar el ID del usuario.",
      "user_id.integer"    => "El ID de usuario debe ser numérico.",
      "role_slug.required" => "Debes seleccionar un rol válido.",
      "role_slug.in"       => "El rol especificado no es válido.",
      "expires_at.regex"   => "La fecha de expiración debe usar formato YYYY-MM-DD o YYYY-MM-DD HH:MM:SS.",
    ];
  }
}
