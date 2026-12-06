<?php

namespace App\Requests;

use Base\Http\FormRequest;

/**
 * Validación declarativa para registro de usuarios.
 */
class RegisterRequest extends FormRequest
{
  /**
   * Reglas de validación para registro.
   *
   * @return array<string, string>
   */
  public function rules(): array
  {
    return [
      "username"     => "required|string|min_length:3|max_length:60",
      "email"        => "required|email|max_length:120",
      "password"     => "required|string|min_length:6|max_length:128",
      "color_system" => "nullable|string",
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
      "username.required"   => "El nombre de usuario debe tener al menos 3 caracteres.",
      "username.min_length" => "El nombre de usuario debe tener al menos 3 caracteres.",
      "email.required"      => "El formato de correo electrónico no es válido.",
      "email.email"         => "El formato de correo electrónico no es válido.",
      "password.required"   => "La contraseña debe contener al menos 6 caracteres.",
      "password.min_length" => "La contraseña debe contener al menos 6 caracteres.",
    ];
  }
}
