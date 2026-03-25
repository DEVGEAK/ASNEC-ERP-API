<?php

namespace Asnec\Projet\App\Http\Request\Jalon;

use Illuminate\Foundation\Http\FormRequest;

class StoreJalonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'projet_id'   => 'required|integer|exists:projets,id',
            'phase_id'    => 'nullable|integer|exists:phases,id',
            'nom'         => 'required|string|max:255',
            'description' => 'nullable|string',
            'date_cible'  => 'required|date',
        ];
    }

    public function messages(): array
    {
        return [
            'projet_id.required'  => 'Le projet est obligatoire.',
            'projet_id.exists'    => 'Le projet sélectionné est invalide.',
            'nom.required'        => 'Le nom du jalon est obligatoire.',
            'date_cible.required' => 'La date cible est obligatoire.',
            'date_cible.date'     => 'La date cible doit être une date valide.',
        ];
    }
}
