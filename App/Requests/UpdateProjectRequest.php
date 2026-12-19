<?php

namespace App\Requests;

use Base\Http\FormRequest;

/**
 * Validación declarativa para actualizar metadatos y semillas de un proyecto existente.
 */
class UpdateProjectRequest extends FormRequest
{
  /**
   * Reglas de validación para actualización de proyecto.
   *
   * @return array<string, string>
   */
  public function rules(): array
  {
    return [
      "id"           => "required|integer|min:1",
      "project_name" => "nullable|string|max_length:80",
      "hex_color"    => "nullable|regex:/^#?([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/",
      "seeds_json"   => "nullable|string|max_length:4000",
      "harmony_key"  => "nullable|string|max_length:40",
      "combine_mode" => "nullable|string|in:single,bridge,roles,cross",
      "color_engine" => "nullable|string|in:hsv,oklch",
      "variations"   => "nullable|integer|min:6|max:20",
      "folder"       => "nullable|string|max_length:80",
      "tags_json"    => "nullable|string|max_length:1000",
      "notes"        => "nullable|string|max_length:500",
      "is_favorite"  => "nullable|integer|min:0|max:1",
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
      "id.required"     => "ID de proyecto inválido.",
      "id.integer"      => "ID de proyecto inválido.",
      "id.min"          => "ID de proyecto inválido.",
      "hex_color.regex" => "El formato de color HEX no es válido.",
    ];
  }
}
