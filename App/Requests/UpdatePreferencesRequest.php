<?php

namespace App\Requests;

use Base\Http\FormRequest;

/**
 * Validación declarativa para actualizar preferencias de estudio del usuario.
 */
class UpdatePreferencesRequest extends FormRequest
{
  /**
   * Reglas de validación para preferencias de estudio.
   *
   * @return array<string, string>
   */
  public function rules(): array
  {
    return [
      "color_system"     => "nullable|string|in:hex,rgb,hsl,hsv,cmyk,oklch",
      "preferred_mode"   => "nullable|string|in:standard,premium",
      "preferred_engine" => "nullable|string|in:hsv,oklch",
      "preferred_view"   => "nullable|string|in:columns,strips,wheel,mockup,matrix",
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
      "color_system.in"     => "Sistema de color no soportado.",
      "preferred_mode.in"   => "Modo de estudio no válido.",
      "preferred_engine.in" => "Motor cromático no válido.",
      "preferred_view.in"   => "Vista de paleta no válida.",
    ];
  }
}
