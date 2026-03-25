<?php

namespace Asnec\Projet\App\Http\Request\Phase;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePhaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nom'              => 'sometimes|required|string|max:255',
            'responsable_id'   => 'nullable|integer|exists:users,id',
            'description'      => 'nullable|string',
            'statut'           => 'nullable|string|in:a_venir,en_cours,terminee,bloquee',
            'couleur'          => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'date_debut_prevue'  => 'nullable|date',
            'date_fin_prevue'    => 'nullable|date|after_or_equal:date_debut_prevue',
            'date_debut_reelle'  => 'nullable|date',
            'date_fin_reelle'    => 'nullable|date|after_or_equal:date_debut_reelle',
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required'                    => 'Le nom de la phase est obligatoire.',
            'date_fin_prevue.after_or_equal'  => 'La date de fin prévue doit être après ou égale à la date de début.',
            'date_fin_reelle.after_or_equal'  => 'La date de fin réelle doit être après ou égale à la date de début réelle.',
            'couleur.regex'                   => 'La couleur doit être au format hexadécimal (#RRGGBB).',
        ];
    }
}
