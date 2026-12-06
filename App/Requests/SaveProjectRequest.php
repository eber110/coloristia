<?php

namespace App\Requests;

use Base\Http\FormRequest;

/**
 * Validación declarativa para guardar una nueva paleta/proyecto.
 */
class SaveProjectRequest extends FormRequest
{
  /**
   * Reglas de validación para guardado de proyecto.
   *
   * @return array<string, string>
   */
  public function rules(): array
  {
    return [
      "project_name" => "nullable|string|max_length:80",
      "hex_color"    => "required|regex:/^#?([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/",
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
      "hex_color.required" => "El formato de color HEX no es válido.",
      "hex_color.regex"    => "El formato de color HEX no es válido.",
    ];
  }
}
