<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCategoryBienServiceRequest extends FormRequest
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
        $categoryId = $this->route('id');
        
        return [
            "libelle" => [
                "required",
                "string", 
                "max:100",
                Rule::unique('categories_bien_services')->ignore($categoryId)
            ],
            "code_categories_bien_service" => [
                "nullable",
                "string", 
                "max:20",
                Rule::unique('categories_bien_services')->ignore($categoryId)
            ],
            "parent_id" => [
                "nullable",
                "integer",
                "exists:categories_bien_services,id",
                "not_in:" . $categoryId
            ],
            "categorie_prestation_id" => "nullable|integer|exists:categorie_prestations,id",
            "type" => ["required", Rule::in(['BIEN', 'SERVICE'])],
            "description" => "nullable|string",
            "actif" => "boolean",
            "tag" => "nullable|string",
        ];
    }

    public function messages(): array
    {
        return [
            "libelle.required" => "Le libellé de la catégorie est obligatoire",
            "libelle.max" => "Le libellé ne doit pas dépasser 100 caractères",
            "libelle.unique" => "Ce libellé est déjà utilisé",
            "code_categories_bien_service.unique" => "Ce code de catégorie est déjà utilisé",
            "code_categories_bien_service.max" => "Le code ne doit pas dépasser 20 caractères",
            "parent_id.exists" => "La catégorie parente sélectionnée n'existe pas",
            "parent_id.not_in" => "Une catégorie ne peut pas être son propre parent",
            "categorie_prestation_id.exists" => "La catégorie prestation sélectionnée n'existe pas",
            "type.required" => "Le type est obligatoire",
            "type.in" => "Le type doit être BIEN ou SERVICE",
            "tag.unique" => "Ce tag est déjà utilisé",
            "tag.max" => "Le tag ne doit pas dépasser 100 caractères",
        ];
    }
}