<?php

namespace Asnec\Projet\App\Http\Request\Etiquette;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEtiquetteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nom'     => 'sometimes|required|string|max:100',
            'couleur' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required'  => 'Le nom de l\'étiquette est obligatoire.',
            'couleur.regex' => 'La couleur doit être au format hexadécimal (#RRGGBB).',
        ];
    }
}
