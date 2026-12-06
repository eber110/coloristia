<?php

namespace App\Requests;

use Base\Http\FormRequest;

/**
 * Validación declarativa para actualizar la preferencia del sistema de color.
 */
class UpdateColorSystemRequest extends FormRequest
{
  /**
   * Reglas de validación para sistema de color.
   *
   * @return array<string, string>
   */
  public function rules(): array
  {
    return [
      "color_system" => "required|string|in:hex,rgb,hsl,hsv,cmyk",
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
      "color_system.required" => "Sistema de color no soportado.",
      "color_system.in"       => "Sistema de color no soportado.",
    ];
  }
}
