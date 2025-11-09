<?php

namespace Asnec\Comptabilite\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEntrepriseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nom_commercial' => 'required|string|max:100',
            'raison_sociale' => 'required|string|max:150',
            'numero_registre_commerce' => 'nullable|string|max:50',
            'numero_identification_fiscale' => 'nullable|string|max:50',
            'numero_tva' => 'nullable|string|max:50',
            'capital_social' => 'nullable|numeric|min:0',
            'scien' => 'nullable|string|max:50',
            'sciet' => 'nullable|string|max:50',
            'rib' => 'nullable|string|max:50',
            'devise' => 'required|string|in:XAF,USD,EUR,GBP,CHF,CAD',
            'statut_juridique_id' => 'nullable|exists:statuts_juridiques,id',
            'debut_exercice_fiscal' => 'required|string|regex:/^\d{2}-\d{2}$/',
            'fin_exercice_fiscal' => 'required|string|regex:/^\d{2}-\d{2}$/',
            'duree_exercice_mois' => 'required|integer|in:12,18',
            'secteur_activite_id' => 'nullable|integer',
            'regime_fiscal' => 'nullable|string|max:50',
            'assujetti_tva' => 'boolean',
            'assujetti_taxe_ca' => 'boolean',
            'ca' => 'nullable|numeric|min:0',
            'actif' => 'boolean',

            // Identifiants fiscaux
            'identifiants_fiscaux' => 'nullable|array',
            'identifiants_fiscaux.*.type_identifiant' => 'required|string|max:50',
            'identifiants_fiscaux.*.numero' => 'required|string|max:100',
            'identifiants_fiscaux.*.organisme_emetteur' => 'nullable|string|max:150',
            'identifiants_fiscaux.*.date_delivrance' => 'nullable|date',
            'identifiants_fiscaux.*.date_expiration' => 'nullable|date|after:identifiants_fiscaux.*.date_delivrance',
        ];
    }

    public function messages(): array
    {
        return [
            'nom_commercial.required' => 'Le nom commercial est obligatoire.',
            'raison_sociale.required' => 'La raison sociale est obligatoire.',
            'debut_exercice_fiscal.required' => 'La date de début d\'exercice fiscal est obligatoire.',
            'debut_exercice_fiscal.regex' => 'Le format doit être MM-JJ (ex: 01-01).',
            'fin_exercice_fiscal.required' => 'La date de fin d\'exercice fiscal est obligatoire.',
            'fin_exercice_fiscal.regex' => 'Le format doit être MM-JJ (ex: 12-31).',
            'duree_exercice_mois.required' => 'La durée de l\'exercice est obligatoire.',
            'duree_exercice_mois.in' => 'La durée de l\'exercice doit être de 12 ou 18 mois.',
        ];
    }
}

