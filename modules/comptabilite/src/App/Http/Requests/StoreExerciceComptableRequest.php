<?php

namespace Asnec\Comptabilite\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreExerciceComptableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'entreprise_id' => 'required|exists:entreprises,id',
            'numero_exercice' => 'required|integer|min:2000|max:2100',
            'code_exercice' => 'required|string|max:20|unique:exercices_comptables,code_exercice',
            'libelle' => 'required|string|max:100',
            'date_debut' => 'required|date',
            'date_fin' => 'required|date|after:date_debut',
            'duree_mois' => 'required|integer|in:12,18',
            'devise_id' => 'required|exists:devises,id',
            'statut' => 'required|in:ouvert,cloture,en_cours_de_cloture',
            'est_exercice_courant' => 'boolean',
            'exercice_precedent_id' => 'nullable|exists:exercices_comptables,id',
            'date_reprise_soldes' => 'nullable|date',
            'repris_par' => 'nullable|exists:users,id',
            'commentaire' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'entreprise_id.required' => 'L\'entreprise est obligatoire',
            'entreprise_id.exists' => 'L\'entreprise sélectionnée n\'existe pas',
            'numero_exercice.required' => 'Le numéro d\'exercice est obligatoire',
            'numero_exercice.integer' => 'Le numéro d\'exercice doit être un nombre',
            'numero_exercice.min' => 'Le numéro d\'exercice doit être supérieur à 2000',
            'numero_exercice.max' => 'Le numéro d\'exercice doit être inférieur à 2100',
            'code_exercice.required' => 'Le code exercice est obligatoire',
            'code_exercice.unique' => 'Ce code exercice existe déjà',
            'libelle.required' => 'Le libellé est obligatoire',
            'date_debut.required' => 'La date de début est obligatoire',
            'date_debut.date' => 'La date de début doit être une date valide',
            'date_fin.required' => 'La date de fin est obligatoire',
            'date_fin.date' => 'La date de fin doit être une date valide',
            'date_fin.after' => 'La date de fin doit être postérieure à la date de début',
            'duree_mois.required' => 'La durée est obligatoire',
            'duree_mois.in' => 'La durée doit être de 12 ou 18 mois',
            'devise_id.required' => 'La devise est obligatoire',
            'devise_id.exists' => 'La devise sélectionnée n\'existe pas',
        ];
    }
}

