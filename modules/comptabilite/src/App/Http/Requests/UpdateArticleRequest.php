<?php

namespace Asnec\Comptabilite\App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateArticleRequest extends FormRequest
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
        $articleId = $this->route('id');
        
        return [
            "designation" => [
                "required",
                "string", 
                "max:200",
                Rule::unique('articles')->ignore($articleId)
            ],
            "code_article" => [
                "nullable",
                "string", 
                "max:50",
                Rule::unique('articles')->ignore($articleId)
            ],
            "designation_commerciale" => "nullable|string|max:255",
            "modele" => "nullable|string|max:200",
            "marque" => "nullable|string|max:200",
            "conditionnement" => "nullable|integer|min:1",
            "description" => "nullable|string",
            "categorie_prestation_id" => "required|integer|exists:categorie_prestations,id",
            "destine_vente" => "boolean",
            "perissable" => "boolean",
            "acompte_autorise" => "boolean",
            "stock_minimum" => "integer|min:0",
            "unite_mesure" => "string|max:10",
            "is_active" => "boolean",
        ];
    }

    public function messages(): array
    {
        return [
            "designation.required" => "La désignation de l'article est obligatoire",
            "designation.max" => "La désignation ne doit pas dépasser 200 caractères",
            "designation.unique" => "Cette désignation est déjà utilisée",
            
            "code_article.unique" => "Ce code article est déjà utilisé",
            "code_article.max" => "Le code ne doit pas dépasser 50 caractères",
            
            "designation_commerciale.max" => "La désignation commerciale ne doit pas dépasser 255 caractères",
            "modele.max" => "Le modèle ne doit pas dépasser 200 caractères",
            "marque.max" => "La marque ne doit pas dépasser 200 caractères",
            
            "conditionnement.integer" => "Le conditionnement doit être un nombre entier",
            "conditionnement.min" => "Le conditionnement doit être supérieur à 0",
            
            "categorie_prestation_id.required" => "La catégorie de prestation est obligatoire",
            "categorie_prestation_id.exists" => "La catégorie de prestation sélectionnée n'existe pas",
            
            "stock_minimum.integer" => "Le stock minimum doit être un nombre entier",
            "stock_minimum.min" => "Le stock minimum ne peut pas être négatif",
            
            "unite_mesure.max" => "L'unité de mesure ne doit pas dépasser 10 caractères",
        ];
    }
}

