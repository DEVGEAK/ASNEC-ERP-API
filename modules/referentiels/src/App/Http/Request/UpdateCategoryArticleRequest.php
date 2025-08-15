<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCategoryArticleRequest extends FormRequest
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
            "libelle" => "required|string|max:100",
            "description" => "nullable|string",
            "code_categorie_article" => "nullable|string|max:20|unique:categories_articles,code_categorie_article," . $this->route("id"),
        ];
    }

    public function messages(): array
    {
        return [
            "libelle.required" => "Le libellé de la catégorie est obligatoire",
            "libelle.max" => "Le libellé ne doit pas dépasser 100 caractères",
            "code_categorie_article.unique" => "Ce code de catégorie est déjà utilisé",
            "code_categorie_article.max" => "Le code ne doit pas dépasser 20 caractères",
        ];
    }
}