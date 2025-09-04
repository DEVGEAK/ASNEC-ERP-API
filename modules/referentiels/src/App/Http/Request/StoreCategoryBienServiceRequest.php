<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCategoryBienServiceRequest extends FormRequest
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
            "libelle" => "required|string|max:100|unique:categories_bien_services",
            "code_categories_bien_service" => "nullable|string|max:20|unique:categories_bien_services",
            "parent_id" => "nullable|integer|exists:categories_bien_services,id",
            "categorie_prestation_id" => "nullable|integer|exists:categorie_prestations,id",
            "type" => ["required", Rule::in(['BIEN', 'SERVICE'])],
            "description" => "nullable|string",
            "tag" => "nullable",
            "actif" => "boolean",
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
            "categorie_prestation_id.exists" => "La catégorie prestation sélectionnée n'existe pas",
            "type.required" => "Le type est obligatoire",
            "type.in" => "Le type doit être BIEN ou SERVICE",
            "tag.unique" => "Ce tag est déjà utilisé",
            "tag.max" => "Le tag ne doit pas dépasser 100 caractères",
        ];
    }
}