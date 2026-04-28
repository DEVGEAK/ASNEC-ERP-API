<?php

namespace Asnec\Settings\App\Http\Requests;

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
            // Identification
            'nom_commercial'                => 'required|string|max:100',
            'raison_sociale'                => 'required|string|max:150',

            // Coordonnées
            'adresse'                       => 'nullable|string',
            'telephone1'                    => 'nullable|string|max:30',
            'telephone2'                    => 'nullable|string|max:30',
            'email'                         => 'nullable|email|max:150',
            'site_web'                      => 'nullable|string|max:255',

            // Identifiants juridiques & fiscaux
            'numero_registre_commerce'      => 'nullable|string|max:50',
            'numero_identification_fiscale' => 'nullable|string|max:50',
            'numero_tva'                    => 'nullable|string|max:50',
            'scien'                         => 'nullable|string|max:50',
            'sciet'                         => 'nullable|string|max:50',
            'statut_juridique_id'           => 'nullable|exists:statuts_juridiques,id',
            'regime_fiscal'                 => 'nullable|string|max:50',
            'assujetti_tva'                 => 'boolean',
            'assujetti_taxe_ca'             => 'boolean',
            'ca'                            => 'nullable|numeric|min:0',

            // Informations financières
            'capital_social'                => 'nullable|numeric|min:0',
            'devise'                        => 'required|string|in:XAF,USD,EUR,GBP,CHF,CAD',
            'rib'                           => 'nullable|string|max:50',
            'nom_banque'                    => 'nullable|string|max:150',
            'iban'                          => 'nullable|string|max:50',
            'swift'                         => 'nullable|string|max:20',

            // Exercice fiscal
            'debut_exercice_fiscal'         => 'required|string|regex:/^\d{2}-\d{2}$/',
            'fin_exercice_fiscal'           => 'required|string|regex:/^\d{2}-\d{2}$/',
            'duree_exercice_mois'           => 'required|integer|in:12,18',

            // Secteur d'activité
            'secteur_activite_id'           => 'nullable|integer',

            'actif'                         => 'boolean',

            // Identifiants fiscaux
            'identifiants_fiscaux'                             => 'nullable|array',
            'identifiants_fiscaux.*.type_identifiant'          => 'required|string|max:50',
            'identifiants_fiscaux.*.numero'                    => 'required|string|max:100',
            'identifiants_fiscaux.*.organisme_emetteur'        => 'nullable|string|max:150',
            'identifiants_fiscaux.*.date_delivrance'           => 'nullable|date',
            'identifiants_fiscaux.*.date_expiration'           => 'nullable|date|after:identifiants_fiscaux.*.date_delivrance',
        ];
    }

    public function messages(): array
    {
        return [
            'nom_commercial.required'           => 'Le nom commercial est obligatoire.',
            'raison_sociale.required'           => 'La raison sociale est obligatoire.',
            'email.email'                       => 'L\'adresse email n\'est pas valide.',
            'debut_exercice_fiscal.required'    => 'La date de début d\'exercice fiscal est obligatoire.',
            'debut_exercice_fiscal.regex'       => 'Le format doit être MM-JJ (ex: 01-01).',
            'fin_exercice_fiscal.required'      => 'La date de fin d\'exercice fiscal est obligatoire.',
            'fin_exercice_fiscal.regex'         => 'Le format doit être MM-JJ (ex: 12-31).',
            'duree_exercice_mois.required'      => 'La durée de l\'exercice est obligatoire.',
            'duree_exercice_mois.in'            => 'La durée de l\'exercice doit être de 12 ou 18 mois.',
        ];
    }
}
