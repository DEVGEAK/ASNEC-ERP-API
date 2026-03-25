<?php

namespace Asnec\Projet\App\Http\Request\Tache;

use Illuminate\Foundation\Http\FormRequest;

class StoreTacheRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'projet_id'        => 'required|integer|exists:projets,id',
            'phase_id'         => 'nullable|integer|exists:phases,id',
            'parent_tache_id'  => 'nullable|integer|exists:taches,id',
            'titre'            => 'required|string|max:255',
            'description'      => 'nullable|string',
            'statut'           => 'nullable|string|in:a_faire,en_cours,en_revue,terminee,bloquee',
            'priorite'         => 'nullable|string|in:basse,normale,haute,urgente',
            'date_debut'       => 'nullable|date',
            'date_echeance'    => 'nullable|date|after_or_equal:date_debut',
            'duree_estimee'    => 'nullable|integer|min:1',
            'ordre'            => 'nullable|integer|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'projet_id.required'            => 'Le projet est obligatoire.',
            'projet_id.exists'              => 'Le projet sélectionné est invalide.',
            'titre.required'                => 'Le titre de la tâche est obligatoire.',
            'phase_id.exists'               => 'La phase sélectionnée est invalide.',
            'parent_tache_id.exists'        => 'La tâche parente sélectionnée est invalide.',
            'date_echeance.after_or_equal'  => 'La date d\'échéance doit être après ou égale à la date de début.',
            'duree_estimee.min'             => 'La durée estimée doit être d\'au moins 1 minute.',
        ];
    }
}
