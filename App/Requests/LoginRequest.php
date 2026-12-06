<?php

namespace App\Requests;

use Base\Http\FormRequest;

/**
 * Validación declarativa para inicio de sesión.
 */
class LoginRequest extends FormRequest
{
  /**
   * Reglas de validación para login.
   *
   * @return array<string, string>
   */
  public function rules(): array
  {
    return [
      "identifier" => "required|string|max_length:120",
      "password"   => "required|string|max_length:128",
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
      "identifier.required" => "Debes ingresar tu usuario/correo y contraseña.",
      "password.required"   => "Debes ingresar tu usuario/correo y contraseña.",
    ];
  }
}
