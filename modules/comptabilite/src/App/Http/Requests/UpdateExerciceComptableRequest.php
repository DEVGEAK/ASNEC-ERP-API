<?php

namespace Asnec\Comptabilite\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateExerciceComptableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $exerciceId = $this->route('id');
        
        return [
            'entreprise_id' => 'sometimes|exists:entreprises,id',
            'numero_exercice' => 'sometimes|integer|min:2000|max:2100',
            'code_exercice' => 'sometimes|string|max:20|unique:exercices_comptables,code_exercice,' . $exerciceId,
            'libelle' => 'sometimes|string|max:100',
            'date_debut' => 'sometimes|date',
            'date_fin' => 'sometimes|date|after:date_debut',
            'duree_mois' => 'sometimes|integer|in:12,18',
            'devise_id' => 'sometimes|exists:devises,id',
            'statut' => 'sometimes|in:ouvert,cloture,en_cours_de_cloture',
            'est_exercice_courant' => 'boolean',
            'exercice_precedent_id' => 'nullable|exists:exercices_comptables,id',
            'date_reprise_soldes' => 'nullable|date',
            'repris_par' => 'nullable|exists:users,id',
            'verrouille' => 'boolean',
            'commentaire' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'entreprise_id.exists' => 'L\'entreprise sélectionnée n\'existe pas',
            'numero_exercice.integer' => 'Le numéro d\'exercice doit être un nombre',
            'numero_exercice.min' => 'Le numéro d\'exercice doit être supérieur à 2000',
            'numero_exercice.max' => 'Le numéro d\'exercice doit être inférieur à 2100',
            'code_exercice.unique' => 'Ce code exercice existe déjà',
            'date_debut.date' => 'La date de début doit être une date valide',
            'date_fin.date' => 'La date de fin doit être une date valide',
            'date_fin.after' => 'La date de fin doit être postérieure à la date de début',
            'duree_mois.in' => 'La durée doit être de 12 ou 18 mois',
            'devise_id.exists' => 'La devise sélectionnée n\'existe pas',
        ];
    }
}

