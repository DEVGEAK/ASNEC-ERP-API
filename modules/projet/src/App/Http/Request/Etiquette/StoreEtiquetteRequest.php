<?php

namespace Asnec\Projet\App\Http\Request\Etiquette;

use Illuminate\Foundation\Http\FormRequest;

class StoreEtiquetteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'projet_id' => 'required|integer|exists:projets,id',
            'nom'       => 'required|string|max:100',
            'couleur'   => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
        ];
    }

    public function messages(): array
    {
        return [
            'projet_id.required' => 'Le projet est obligatoire.',
            'projet_id.exists'   => 'Le projet sélectionné est invalide.',
            'nom.required'       => 'Le nom de l\'étiquette est obligatoire.',
            'nom.max'            => 'Le nom ne peut pas dépasser 100 caractères.',
            'couleur.regex'      => 'La couleur doit être au format hexadécimal (#RRGGBB).',
        ];
    }
}
