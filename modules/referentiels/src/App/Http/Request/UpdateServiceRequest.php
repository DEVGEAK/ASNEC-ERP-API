<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateServiceRequest extends FormRequest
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
        $serviceId = $this->route('id');
        
        return [
            "designation" => [
                "required",
                "string", 
                "max:200",
                Rule::unique('services')->ignore($serviceId)
            ],
            "code_service" => [
                "nullable",
                "string", 
                "max:50",
                Rule::unique('services')->ignore($serviceId)
            ],
            "description" => "nullable|string",
            "categorie_prestation_id" => "required|integer|exists:categorie_prestations,id",
            "destine_vente" => "boolean",
            "acompte_autorise" => "boolean",
            "is_active" => "boolean",
            "is_free" => "boolean",
            "prix" => "nullable|numeric|min:0",
        ];
    }

    public function messages(): array
    {
        return [
            "designation.required" => "La désignation du service est obligatoire",
            "designation.max" => "La désignation ne doit pas dépasser 200 caractères",
            "designation.unique" => "Cette désignation est déjà utilisée",
            "code_service.unique" => "Ce code de service est déjà utilisé",
            "code_service.max" => "Le code ne doit pas dépasser 50 caractères",
            "categorie_prestation_id.required" => "La catégorie de prestation est obligatoire",
            "categorie_prestation_id.exists" => "La catégorie de prestation sélectionnée n'existe pas",
            "prix.numeric" => "Le prix doit être un nombre",
            "prix.min" => "Le prix ne peut pas être négatif",
        ];
    }
}