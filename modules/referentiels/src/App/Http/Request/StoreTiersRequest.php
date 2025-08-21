<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StoreTiersRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            "raison_sociale" => "required|string|max:255",
            "code_tiers" => "nullable|string|max:50|unique:tiers",
            "type" => "required|in:CLIENT,PROSPECT,FOURNISSEUR",
            "type_personne" => "required|in:PHYSIQUE,MORALE",
            "email" => "nullable|email|max:255",
            "telephone" => "nullable|string|max:20",
            "adresse" => "nullable|string|max:500",
            "ville" => "nullable|string|max:100",
            "code_postal" => "nullable|string|max:10",
            "pays" => "nullable|string|max:100",
            "contact_principal" => "nullable|string|max:255",
            "telephone_contact" => "nullable|string|max:20",
            "email_contact" => "nullable|email|max:255",
            "numero_siret" => "nullable|string|max:20",
            "numero_tva" => "nullable|string|max:20",
            "statut" => "required|in:NOUVEAU,CONTACTE,INTERESSE,NEGOCIE,PERDU,CONVERTI",// 'NOUVEAU','CONTACTE','INTERESSE','NEGOCIE','PERDU','CONVERTI'
            "date_premier_contact" => "nullable|date",
            "date_derniere_action" => "nullable|date",
            "notes" => "nullable|string",
            "actif" => "boolean", //
        ];
    }

    public function messages(): array
    {
        return [
            "raison_sociale.required" => "La raison sociale est obligatoire",
            "raison_sociale.max" => "La raison sociale ne doit pas dépasser 255 caractères",
            "code_tiers.unique" => "Ce code tiers est déjà utilisé",
            "code_tiers.max" => "Le code tiers ne doit pas dépasser 50 caractères",
            "type.required" => "Le type de tiers est obligatoire",
            "type.in" => "Le type doit être CLIENT, PROSPECT ou FOURNISSEUR",
            "type_personne.required" => "Le type de personne est obligatoire",
            "type_personne.in" => "Le type de personne doit être PHYSIQUE ou MORALE",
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
            "statut.required" => "Le statut est obligatoire",
            "statut.in" => "Le statut doit être ACTIF, INACTIF ou SUSPENDU",
            "date_premier_contact.date" => "La date de premier contact doit être une date valide",
            "date_derniere_action.date" => "La date de dernière action doit être une date valide",
            "actif.boolean" => "Le statut actif doit être un booléen",
        ];
    }
}
