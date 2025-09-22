<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateDepartmentRequest extends FormRequest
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
            "name" => "required|unique:departments,name," . $this->route("id"),
            "description" => "nullable|string",
            "type" => "required|in:DIRECTION,SERVICE,UNITE,ASSUREUR,BANQUE,ENTREPOT,PARTENAIRE_PRESCRIPTEUR,CHANTIER",
            "adresse" => "nullable|string",
            "telephone" => "nullable|string|max:20",
            "email" => "nullable|email",
            "latitude" => "nullable|numeric",
            "longitude" => "nullable|numeric",
            "responsable_nom" => "nullable|string|max:100",
            "responsable_telephone" => "nullable|string|max:20",
            "pourcentage_partenaire_pres" => "nullable|integer|min:0|max:100",
            // Champs entrepôt
            "type_entrepot" => "nullable|required_if:type,ENTREPOT|in:CENTRALE,RELAIS",
            "ville_entrepot" => "nullable|string|max:100",
            // Champs chantier
            "date_debut_travaux" => "nullable|date",
            "date_fin_travaux" => "nullable|date|after_or_equal:date_debut_travaux",
            "visible_acceuil" => "boolean",
            "status" => "boolean",
            "status_system" => "integer|in:0,1",
            "parent_id" => "nullable|exists:departments,id",
            "tiers_id" => "nullable|exists:tiers,id",
        ];
    }

    public function messages(): array
    {
        return [
            "name.required" => "Le nom du département est obligatoire",
            "name.unique" => "Le nom du département est déjà utilisé",
            "category_department_id.exists" => "La catégorie sélectionnée n'existe pas",
            "type_department_id.required" => "Le type de département est obligatoire",
            "type_department_id.exists" => "Le type sélectionné n'existe pas",
            "type.required" => "Le type de département est obligatoire",
            "type.in" => "Le type de département doit être DIRECTION, SERVICE, UNITE, ASSUREUR, BANQUE, ENTREPOT, PARTENAIRE_PRESCRIPTEUR ou CHANTIER",
            "telephone.max" => "Le numéro de téléphone ne doit pas dépasser 20 caractères",
            "email.email" => "L'adresse email doit être valide",
            "latitude.numeric" => "La latitude doit être numérique",
            "longitude.numeric" => "La longitude doit être numérique",
            "responsable_nom.max" => "Le nom du responsable ne doit pas dépasser 100 caractères",
            "responsable_telephone.max" => "Le téléphone du responsable ne doit pas dépasser 20 caractères",
            "pourcentage_partenaire_pres.integer" => "Le pourcentage partenaire prescripteur doit être un entier",
            "pourcentage_partenaire_pres.min" => "Le pourcentage partenaire prescripteur doit être au minimum 0",
            "pourcentage_partenaire_pres.max" => "Le pourcentage partenaire prescripteur doit être au maximum 100",
            "type_entrepot.required_if" => "Le type d'entrepôt est requis lorsque le type est ENTREPOT",
            "type_entrepot.in" => "Le type d'entrepôt doit être CENTRALE ou RELAIS",
            "ville_entrepot.max" => "La ville d'entrepôt ne doit pas dépasser 100 caractères",
            "date_debut_travaux.date" => "La date de début des travaux doit être une date valide",
            "date_fin_travaux.date" => "La date de fin des travaux doit être une date valide",
            "date_fin_travaux.after_or_equal" => "La date de fin des travaux doit être postérieure ou égale à la date de début",
            "status.boolean" => "Le statut doit être un booléen",
            "visible_acceuil.boolean" => "Visible accueil doit être un booléen",
            "status_system.integer" => "Le statut système doit être un entier",
            "status_system.in" => "Le statut système doit être 0 ou 1",
            "parent_id.exists" => "Le département parent sélectionné n'existe pas",
            "tiers_id.exists" => "Le tiers sélectionné n'existe pas",
        ];
    }
}
