<?php

namespace App\Requests;

use Base\Http\FormRequest;

/**
 * Validación declarativa para eliminar una paleta/proyecto.
 */
class DeleteProjectRequest extends FormRequest
{
  /**
   * Reglas de validación para eliminación.
   *
   * @return array<string, string>
   */
  public function rules(): array
  {
    return [
      "id" => "required|integer|min:1",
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
      "id.required" => "ID de proyecto inválido.",
      "id.integer"  => "ID de proyecto inválido.",
      "id.min"      => "ID de proyecto inválido.",
    ];
  }
}
