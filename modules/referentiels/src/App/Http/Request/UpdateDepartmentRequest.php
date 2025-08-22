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
            "category_department_id" => "nullable|exists:category_departments,id",
            "type_department_id" => "required|exists:type_departments,id",
            "type" => "required|in:ENTREPOT_CENTRAL,ENTREPOT_RELAIS,ENTREPOT_CHANTIER,DEPARTMENT",
            "adresse" => "nullable|string",
            "telephone" => "nullable|string|max:20",
            "email" => "nullable|email",
            "latitude" => "nullable|numeric",
            "longitude" => "nullable|numeric",
            "responsable_nom" => "nullable|string|max:100",
            "responsable_telephone" => "nullable|string|max:20",
            "visible_acceuil" => "nullable|boolean",
            "status" => "boolean",
            "service_urgence" => "boolean",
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
            "type.in" => "Le type de département doit être ENTREPOT_CENTRAL, ENTREPOT_RELAIS, ENTREPOT_CHANTIER ou DEPARTMENT",
            "telephone.max" => "Le numéro de téléphone ne doit pas dépasser 20 caractères",
            "email.email" => "L'adresse email doit être valide",
            "latitude.numeric" => "La latitude doit être numérique",
            "longitude.numeric" => "La longitude doit être numérique",
            "responsable_nom.max" => "Le nom du responsable ne doit pas dépasser 100 caractères",
            "responsable_telephone.max" => "Le téléphone du responsable ne doit pas dépasser 20 caractères",
            "status.boolean" => "Le statut doit être un booléen",
            "service_urgence.boolean" => "Service urgence doit être un booléen",
            "visible_acceuil.boolean" => "Visible accueil doit être un booléen",
            "parent_id.exists" => "Le département parent sélectionné n'existe pas",
            "tiers_id.exists" => "Le tiers sélectionné n'existe pas",
        ];
    }
}
