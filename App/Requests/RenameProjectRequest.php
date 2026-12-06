<?php

namespace App\Requests;

use Base\Http\FormRequest;

/**
 * Validación declarativa para renombrar una paleta/proyecto.
 */
class RenameProjectRequest extends FormRequest
{
  /**
   * Reglas de validación para renombrado.
   *
   * @return array<string, string>
   */
  public function rules(): array
  {
    return [
      "id"           => "required|integer|min:1",
      "project_name" => "required|string|min_length:1|max_length:80",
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
      "id.required"           => "Datos inválidos para actualizar el nombre.",
      "id.integer"            => "Datos inválidos para actualizar el nombre.",
      "id.min"                => "Datos inválidos para actualizar el nombre.",
      "project_name.required" => "Datos inválidos para actualizar el nombre.",
    ];
  }
}
