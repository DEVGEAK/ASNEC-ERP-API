<?php

namespace Asnec\Projet\App\Http\Request\Projet;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProjetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nom'              => 'sometimes|required|string|max:255',

            // Équipes (synchronisation complète si fourni)
            'equipes'                            => 'nullable|array',
            'equipes.*.equipe_id'                => 'required|integer|exists:crm_equipes,id',
            'equipes.*.agents'                   => 'nullable|array',
            'equipes.*.agents.*.agent_id'        => 'required|integer|exists:agents,id',
            'equipes.*.agents.*.role_projet'     => 'nullable|string|max:255',
            'chef_projet_id'   => 'nullable|integer|exists:users,id',
            'tiers_id'         => 'nullable|integer|exists:tiers,id',
            'facture_id'       => 'nullable|integer|exists:factures,id',
            'description'      => 'nullable|string',
            'statut'           => 'nullable|string|in:planifie,en_cours,en_pause,termine,annule',
            'priorite'         => 'nullable|string|in:basse,normale,haute,urgente',
            'visibilite'       => 'nullable|string|in:prive,equipe,public',
            'date_debut_prevue'  => 'nullable|date',
            'date_fin_prevue'    => 'nullable|date|after_or_equal:date_debut_prevue',
            'date_debut_reelle'  => 'nullable|date',
            'date_fin_reelle'    => 'nullable|date|after_or_equal:date_debut_reelle',
            'budget_estime'    => 'nullable|numeric|min:0',
            'couleur'          => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'est_publique'     => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required'                   => 'Le nom du projet est obligatoire.',
            'date_fin_prevue.after_or_equal'  => 'La date de fin prévue doit être après ou égale à la date de début.',
            'date_fin_reelle.after_or_equal'  => 'La date de fin réelle doit être après ou égale à la date de début réelle.',
            'couleur.regex'                   => 'La couleur doit être au format hexadécimal (#RRGGBB).',
        ];
    }
}
