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
            "description" => "required",
            "category_department_id" => "nullable|exists:category_departments,id",
            "type_department_id" => "required|exists:type_departments,id",
            "adresse" => "nullable|string",
            "telephone" => "nullable|numeric",
            "visible_acceuil" => "nullable|numeric",
            "email" => "nullable|email",
            "status" => "boolean",
            "service_urgence" => "boolean",
            "parent_id" => "nullable|exists:departments,id",
        ];
    }

    public function messages(): array
    {
        return [
            "name.required" => "Le nom du département est obligatoire",
            "name.unique" => "Le nom du département est déjà utilisé",
            "description.required" => "La description du département est obligatoire",
            "category_department_id.required" => "La catégorie du département est obligatoire",
            "category_department_id.exists" => "La catégorie sélectionnée n'existe pas",
            "type_department_id.required" => "Le type de département est obligatoire",
            "type_department_id.exists" => "Le type sélectionné n'existe pas",
            "telephone.regex" => "Le numéro de téléphone doit être valide",
            "email.email" => "L'adresse email doit être valide",
            "status.boolean" => "Le statut doit être un booléen"
        ];
    }
}
