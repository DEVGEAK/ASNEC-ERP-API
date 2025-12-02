<?php

namespace Asnec\Comptabilite\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePlanComptableInstanceRequest extends FormRequest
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
            "code_plan_comptable" => "nullable|string|max:50|unique:plan_comptable,code_plan_comptable," . $this->route("id"),
            "libelle" => "required|string|max:255",
            "code" => "required|string|max:50",
            "niveau" => "required|integer|min:0",
            "type" => "nullable|string|max:100",
            "nature" => "nullable|string|max:100",
            "modele_plan_comptable_id" => "nullable|integer|exists:modele_plan_comptable,id",
            "parent_id" => "nullable|integer|exists:plan_comptable,id",
            "categorie_plan_comptable_id" => "nullable|integer|exists:categorie_plan_comptable,id",
            "version_plan_comptable_id" => "nullable|integer|exists:version_plan_comptable,id",
        ];
    }

    public function messages(): array
    {
        return [
            "code_plan_comptable.max" => "Le code plan comptable ne doit pas dépasser 50 caractères",
            "code_plan_comptable.unique" => "Ce code plan comptable est déjà utilisé",
            "libelle.required" => "Le libellé est obligatoire",
            "libelle.max" => "Le libellé ne doit pas dépasser 255 caractères",
            "code.required" => "Le code est obligatoire",
            "code.max" => "Le code ne doit pas dépasser 50 caractères",
            "niveau.required" => "Le niveau est obligatoire",
            "niveau.integer" => "Le niveau doit être un entier",
            "niveau.min" => "Le niveau doit être supérieur ou égal à 0",
            "type.max" => "Le type ne doit pas dépasser 100 caractères",
            "nature.max" => "La nature ne doit pas dépasser 100 caractères",
            "modele_plan_comptable_id.exists" => "Le modèle plan comptable sélectionné n'existe pas",
            "parent_id.integer" => "L'ID du parent doit être un entier",
            "parent_id.exists" => "Le parent sélectionné n'existe pas",
            "categorie_plan_comptable_id.integer" => "L'ID de la catégorie plan comptable doit être un entier",
            "categorie_plan_comptable_id.exists" => "La catégorie plan comptable sélectionnée n'existe pas",
            "version_plan_comptable_id.integer" => "L'ID de la version plan comptable doit être un entier",
            "version_plan_comptable_id.exists" => "La version plan comptable sélectionnée n'existe pas",
        ];
    }
}

