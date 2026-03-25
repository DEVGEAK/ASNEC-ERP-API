<?php

namespace Asnec\Projet\App\Http\Request\Phase;

use Illuminate\Foundation\Http\FormRequest;

class StorePhaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'projet_id'        => 'required|integer|exists:projets,id',
            'nom'              => 'required|string|max:255',
            'responsable_id'   => 'nullable|integer|exists:users,id',
            'description'      => 'nullable|string',
            'ordre'            => 'nullable|integer|min:1',
            'statut'           => 'nullable|string|in:a_venir,en_cours,terminee,bloquee',
            'couleur'          => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'date_debut_prevue'  => 'nullable|date',
            'date_fin_prevue'    => 'nullable|date|after_or_equal:date_debut_prevue',
        ];
    }

    public function messages(): array
    {
        return [
            'projet_id.required'             => 'Le projet est obligatoire.',
            'projet_id.exists'               => 'Le projet sélectionné est invalide.',
            'nom.required'                   => 'Le nom de la phase est obligatoire.',
            'date_fin_prevue.after_or_equal' => 'La date de fin doit être après ou égale à la date de début.',
            'couleur.regex'                  => 'La couleur doit être au format hexadécimal (#RRGGBB).',
        ];
    }
}
