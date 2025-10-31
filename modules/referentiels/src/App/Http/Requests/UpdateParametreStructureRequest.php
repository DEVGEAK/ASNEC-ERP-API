<?php

namespace Asnec\Referentiels\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateParametreStructureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id');

        return [
            // INFORMATIONS GÉNÉRALES (obligatoires)
            'nom_structure' => 'sometimes|required|string|max:255',
            'ville' => 'sometimes|required|string|max:255',
            'type_structure' => 'sometimes|required|in:entreprise,hopital,laboratoire,clinique,pharmacie,autre',

            // INFORMATIONS GÉNÉRALES (optionnelles)
            'sigle' => 'nullable|string|max:255',
            'statut_juridique' => 'nullable|in:SARL,SA,ETS,SARLU,autre',
            'description' => 'nullable|string',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'slogan' => 'nullable|string|max:255',

            // IDENTIFIANTS OFFICIELS
            'rccm' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('parametre_structure', 'rccm')->ignore($id)
            ],
            'scient' => 'nullable|string|max:255',
            'siet' => 'nullable|string|max:255',
            'niu' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('parametre_structure', 'niu')->ignore($id)
            ],
            'numero_contribuable' => 'nullable|string|max:255',
            'numero_autorisation' => 'nullable|string|max:255',
            'date_creation' => 'nullable|date',
            'date_autorisation' => 'nullable|date',

            // ADRESSE ET LOCALISATION
            'adresse_complete' => 'nullable|string',
            'region' => 'nullable|string|max:255',
            'pays' => 'nullable|string|max:255',
            'code_postal' => 'nullable|string|max:20',
            'boite_postale' => 'nullable|string|max:50',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',

            // CONTACTS
            'telephone_principal' => 'nullable|string|max:50',
            'telephone_secondaire' => 'nullable|string|max:50',
            'whatsapp' => 'nullable|string|max:50',
            'fax' => 'nullable|string|max:50',
            'email_principal' => 'nullable|email|max:255',
            'email_secondaire' => 'nullable|email|max:255',
            'site_web' => 'nullable|url|max:255',
            'facebook' => 'nullable|url|max:255',
            'linkedin' => 'nullable|url|max:255',
            'twitter' => 'nullable|url|max:255',

            // INFORMATIONS BANCAIRES
            'nom_banque_principale' => 'nullable|string|max:255',
            'rib_principal' => 'nullable|string|max:255',
            'iban_principal' => 'nullable|string|max:255',
            'swift_principal' => 'nullable|string|max:255',
            'nom_banque_secondaire' => 'nullable|string|max:255',
            'rib_secondaire' => 'nullable|string|max:255',
            'iban_secondaire' => 'nullable|string|max:255',
            'swift_secondaire' => 'nullable|string|max:255',
            'mobile_money' => 'nullable|string|max:255',
            'mobile_money2' => 'nullable|string|max:255',

            // RESPONSABLES
            'nom_responsable' => 'nullable|string|max:255',
            'fonction_responsable' => 'nullable|string|max:255',

            // PARAMÈTRES SYSTÈME
            'devise_principale' => 'nullable|string|max:10',
            'langue_principale' => 'nullable|string|max:10',
            'fuseau_horaire' => 'nullable|string|max:255',
            'format_date' => 'nullable|string|max:50',
            'format_heure' => 'nullable|string|max:50',

            // PARAMÈTRES MÉTIER
            'heure_ouverture' => 'nullable|date_format:H:i',
            'heure_fermeture' => 'nullable|date_format:H:i',

            // MÉTA-DONNÉES
            'is_active' => 'nullable|boolean',
            'is_principale' => 'nullable|boolean',
            'configuration_modules' => 'nullable|json',
        ];
    }

    public function messages(): array
    {
        return [
            'nom_structure.required' => 'Le nom de la structure est obligatoire',
            'ville.required' => 'La ville est obligatoire',
            'type_structure.required' => 'Le type de structure est obligatoire',
            'type_structure.in' => 'Le type de structure doit être valide',
            'rccm.unique' => 'Ce numéro RCCM est déjà utilisé',
            'niu.unique' => 'Ce NIU est déjà utilisé',
            'logo.image' => 'Le logo doit être une image',
            'logo.max' => 'Le logo ne doit pas dépasser 2 Mo',
            'email_principal.email' => 'L\'email principal doit être valide',
            'email_secondaire.email' => 'L\'email secondaire doit être valide',
        ];
    }
}

