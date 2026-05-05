<?php

namespace Asnec\Projet\App\Http\Request\Projet;

use Illuminate\Foundation\Http\FormRequest;

class StoreProjetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Champs obligatoires
            'entreprise_id'    => 'required|integer|exists:entreprises,id',
            'nom'              => 'required|string|max:255',
            'type'             => 'required|string|in:projet,feuille_route',
            'parent_id'        => 'required_if:type,feuille_route|nullable|integer|exists:projets,id',

            // Champs optionnels
            'tiers_id'         => 'nullable|integer|exists:tiers,id',
            'facture_id'       => 'nullable|integer|exists:factures,id',
            'opportunite_id'   => 'nullable|integer',
            'chef_projet_id'   => 'nullable|integer|exists:users,id',
            'description'      => 'nullable|string',
            'statut'           => 'nullable|string|in:planifie,en_cours,en_pause,termine,annule',
            'priorite'         => 'nullable|string|in:basse,normale,haute,urgente',
            'visibilite'       => 'nullable|string|in:prive,equipe,public',
            'date_debut_prevue'  => 'nullable|date',
            'date_fin_prevue'    => 'nullable|date|after_or_equal:date_debut_prevue',
            'budget_estime'    => 'nullable|numeric|min:0',
            'couleur'          => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'est_publique'     => 'nullable|boolean',

            // Équipes (optionnelles à la création)
            'equipes'                            => 'nullable|array',
            'equipes.*.equipe_id'                => 'required|integer|exists:crm_equipes,id',
            'equipes.*.agents'                   => 'nullable|array',
            'equipes.*.agents.*.agent_id'        => 'required|integer|exists:agents,id',
            'equipes.*.agents.*.role_projet'     => 'nullable|string|max:255',

            // Membres (optionnels à la création)
            'membres'                => 'nullable|array',
            'membres.*.user_id'      => 'required|integer|exists:users,id',
            'membres.*.role'         => 'required|string|in:chef_projet,membre,observateur,client',
            'membres.*.date_ajout'   => 'nullable|date',

            // Phases (optionnelles à la création)
            'phases'                         => 'nullable|array',
            'phases.*.nom'                   => 'required|string|max:255',
            'phases.*.description'           => 'nullable|string',
            'phases.*.ordre'                 => 'nullable|integer|min:1',
            'phases.*.statut'                => 'nullable|string|in:a_venir,en_cours,terminee,bloquee',
            'phases.*.couleur'               => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'phases.*.date_debut_prevue'     => 'nullable|date',
            'phases.*.date_fin_prevue'       => 'nullable|date',

            // Jalons dans les phases
            'phases.*.jalons'                => 'nullable|array',
            'phases.*.jalons.*.nom'          => 'required|string|max:255',
            'phases.*.jalons.*.date_cible'   => 'required|date',
            'phases.*.jalons.*.description'  => 'nullable|string',

            // Tâches dans les phases
            'phases.*.taches'                          => 'nullable|array',
            'phases.*.taches.*.titre'                  => 'required|string|max:255',
            'phases.*.taches.*.description'            => 'nullable|string',
            'phases.*.taches.*.statut'                 => 'nullable|string|in:a_faire,en_cours,en_revue,terminee,bloquee',
            'phases.*.taches.*.priorite'               => 'nullable|string|in:basse,normale,haute,urgente',
            'phases.*.taches.*.date_debut'             => 'nullable|date',
            'phases.*.taches.*.date_echeance'          => 'nullable|date',
            'phases.*.taches.*.duree_estimee'          => 'nullable|integer|min:1',

            // Assignations des tâches
            'phases.*.taches.*.assignations'           => 'nullable|array',
            'phases.*.taches.*.assignations.*.user_id' => 'required|integer|exists:users,id',
        ];
    }

    public function messages(): array
    {
        return [
            'entreprise_id.required'       => 'L\'entreprise est obligatoire.',
            'entreprise_id.exists'         => 'L\'entreprise sélectionnée est invalide.',
            'nom.required'                 => 'Le nom du projet est obligatoire.',
            'type.required'                => 'Le type (projet ou feuille_route) est obligatoire.',
            'type.in'                      => 'Le type doit être projet ou feuille_route.',
            'parent_id.required_if'        => 'Le projet parent est obligatoire pour une feuille de route.',
            'parent_id.exists'             => 'Le projet parent sélectionné est invalide.',
            'date_fin_prevue.after_or_equal' => 'La date de fin doit être après ou égale à la date de début.',
            'couleur.regex'                => 'La couleur doit être au format hexadécimal (#RRGGBB).',
            'phases.*.nom.required'        => 'Le nom de la phase est obligatoire.',
            'phases.*.jalons.*.nom.required'       => 'Le nom du jalon est obligatoire.',
            'phases.*.jalons.*.date_cible.required' => 'La date cible du jalon est obligatoire.',
            'phases.*.taches.*.titre.required'     => 'Le titre de la tâche est obligatoire.',
        ];
    }
}
