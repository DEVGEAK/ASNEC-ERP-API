<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StoreDepartmentRequest extends FormRequest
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
            "name" => "required|unique:departments",
            "description" => "required",
            "category_department_id" => "nullable|exists:category_departments,id",
            "type_department_id" => "required|exists:type_departments,id",
            "adresse" => "nullable|string",
            "parent_id" => "nullable|exists:departments,id",
            "telephone" => "nullable|numeric",
            "email" => "nullable|email",
            "visible_acceuil" => "nullable|numeric",
            "status" => "boolean",
            "service_urgence" => "boolean",
            "type" => "required|in:Accueil_Admission,Consultations_Externes,Urgences_Soins_Ambulatoires,Hospitalisation,Services_Chirurgicaux,Laboratoire_Analyses,Imagerie_Explorations,Pharmaceutique,Services_Specialises,Financier_Administratif,Logistique_Support,Information_Formation,Hebergement",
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
            "status.boolean" => "Le statut doit être un booléen",
            "type.required" => "Le type de département est obligatoire",
            "type.in" => "Le type de département est invalide",
            "type.required" => "Le type de département est obligatoire",
        ];
    }
}
