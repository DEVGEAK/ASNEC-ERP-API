<?php

namespace Asnec\Crm\App\Http\Request;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTiersRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            // Pour les fournisseurs et clients, raison_sociale est toujours requise
            // Pour les autres types, raison_sociale est requise si type_personne = Entreprise ou Organisation
            "raison_sociale" => [
                function ($attribute, $value, $fail) {
                    $type = request()->input('type');
                    $typePersonne = request()->input('type_personne');
                    
                    // Pour FOURNISSEUR et CLIENT, raison_sociale est toujours obligatoire
                    if (in_array($type, ['FOURNISSEUR', 'CLIENT']) && empty($value)) {
                        $fail('La raison sociale est obligatoire.');
                    }
                    // Pour les autres types, raison_sociale est requise si type_personne = Entreprise ou Organisation
                    elseif (in_array($typePersonne, ['Entreprise', 'Organisation']) && empty($value)) {
                        $fail('La raison sociale est obligatoire pour une entreprise ou organisation.');
                    }
                },
                "nullable",
                "string",
                "max:255"
            ],
            // Le nom n'est requis que pour les particuliers qui ne sont pas FOURNISSEUR ou CLIENT
            "nom" => [
                function ($attribute, $value, $fail) {
                    $type = request()->input('type');
                    $typePersonne = request()->input('type_personne');
                    
                    // Pour FOURNISSEUR et CLIENT, le nom n'est jamais requis (on utilise raison_sociale)
                    if (in_array($type, ['FOURNISSEUR', 'CLIENT'])) {
                        return; // Pas de validation pour le nom
                    }
                    // Pour les autres types, nom est requis si type_personne = Particulier
                    if ($typePersonne === 'Particulier' && empty($value)) {
                        $fail('Le nom est obligatoire pour un particulier.');
                    }
                },
                "nullable",
                "string",
                "max:100"
            ],
            "prenom" => "nullable|string|max:100",
            "code_tiers" => "nullable|string|max:50|unique:tiers,code_tiers," . $this->route("id"),
            "type" => "required|in:CLIENT,FOURNISSEUR",
            "type_personne" => "required|in:Entreprise,Organisation,Particulier",
            "email" => "nullable|email|max:255",
            "email_secondaire" => "nullable|email|max:255",
            "telephone" => "nullable|string|max:20",
            "telephone_secondaire" => "nullable|string|max:20",
            "fax" => "nullable|string|max:20",
            "whatsapp" => "nullable|string|max:20",
            "site_web" => "nullable|url|max:255",
            "adresse" => "nullable|string|max:500",
            "ville" => "nullable|string|max:100",
            "ville_id" => "nullable|exists:villes,id",
            "code_postal" => "nullable|string|max:10",
            "boite_postale" => "nullable|string|max:50",
            "pays" => "nullable|string|max:100",
            "source_leads_id" => "nullable|exists:source_leads,id",
            "secteur_activite_id" => "nullable|exists:secteur_activites_tiers,id",
            "siret" => "nullable|string|max:20",
            "numero_contribuable" => "nullable|string|max:50",
            "rccm" => "nullable|string|max:50",
            "contact_principal" => "nullable|string|max:255",
            "telephone_contact" => "nullable|string|max:20",
            "email_contact" => "nullable|email|max:255",
            "numero_siret" => "nullable|string|max:20",
            "numero_tva" => "nullable|string|max:20",
            "date_premier_contact" => "nullable|date",
            "date_derniere_action" => "nullable|date",
            "date_derniere_commande" => "nullable|date",
            "date_derniere_facture" => "nullable|date",
            "taille" => "nullable|string|in:1-5,6-10,11-20,20-50,51-100,101 +",
            "ca_total" => "nullable|numeric|min:0",
            "source" => "nullable|string|max:100",
            "notes" => "nullable|string",
            "actif" => "boolean",
            "compte_client_id" => "nullable|exists:plan_comptable,id",
            "compte_fournisseur_id" => "nullable|exists:plan_comptable,id",
        ];
    }

    public function messages(): array
    {
        return [
            "raison_sociale.required_if" => "La raison sociale est obligatoire pour une personne morale",
            "raison_sociale.max" => "La raison sociale ne doit pas dépasser 255 caractères",
            "nom.required_if" => "Le nom est obligatoire pour une personne physique",
            "nom.max" => "Le nom ne doit pas dépasser 100 caractères",
            "prenom.max" => "Le prénom ne doit pas dépasser 100 caractères",
            "code_tiers.unique" => "Ce code tiers est déjà utilisé",
            "code_tiers.max" => "Le code tiers ne doit pas dépasser 50 caractères",
            "type.required" => "Le type de tiers est obligatoire",
            "type.in" => "Le type doit être CLIENT ou FOURNISSEUR",
            "type_personne.required" => "Le type de personne est obligatoire",
            "type_personne.in" => "Le type de personne doit être Entreprise, Organisation ou Particulier",
            "email.email" => "L'adresse email doit être valide",
            "email.max" => "L'email ne doit pas dépasser 255 caractères",
            "telephone.max" => "Le téléphone ne doit pas dépasser 20 caractères",
            "adresse.max" => "L'adresse ne doit pas dépasser 500 caractères",
            "ville.max" => "La ville ne doit pas dépasser 100 caractères",
            "code_postal.max" => "Le code postal ne doit pas dépasser 10 caractères",
            "pays.max" => "Le pays ne doit pas dépasser 100 caractères",
            "contact_principal.max" => "Le contact principal ne doit pas dépasser 255 caractères",
            "telephone_contact.max" => "Le téléphone du contact ne doit pas dépasser 20 caractères",
            "email_contact.email" => "L'email du contact doit être valide",
            "email_contact.max" => "L'email du contact ne doit pas dépasser 255 caractères",
            "numero_siret.max" => "Le numéro SIRET ne doit pas dépasser 20 caractères",
            "numero_tva.max" => "Le numéro TVA ne doit pas dépasser 20 caractères",
            "date_premier_contact.date" => "La date de premier contact doit être une date valide",
            "date_derniere_action.date" => "La date de dernière action doit être une date valide",
            "actif.boolean" => "Le statut actif doit être un booléen",
        ];
    }
}

