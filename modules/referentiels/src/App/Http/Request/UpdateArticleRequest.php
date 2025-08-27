<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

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
        return [
            "designation" => "required|string|max:255",
            "description" => "nullable|string",
            "code_article" => "nullable|string|max:50|unique:articles,code_article," . $this->route("id"),
            "categorie_id" => "required|exists:categories_articles,id",
            "destine_vente" => "nullable|boolean",
            "perissable" => "nullable|boolean",
            "unite_mesure" => "required|string|max:10",
            "prix_vente_ht" => "nullable|numeric|min:0",
            "prix_vente_ttc" => "nullable|numeric|min:0",
            "stock_minimum" => "nullable|integer|min:0",
            "stock_actuel" => "nullable|integer|min:0",
            "marque" => "nullable|string|max:100",
            "modele" => "nullable|string|max:100",
            "fournisseur_principal" => "nullable|string|max:255",
            "actif" => "boolean",
        ];
    }

    public function messages(): array
    {
        return [
            "nom.required" => "Le nom de l'article est obligatoire",
            "nom.max" => "Le nom de l'article ne doit pas dépasser 255 caractères",
            "code_article.unique" => "Ce code article est déjà utilisé",
            "code_article.max" => "Le code article ne doit pas dépasser 50 caractères",
            "categorie_id.required" => "La catégorie est obligatoire",
            "categorie_id.exists" => "La catégorie sélectionnée n'existe pas",
            "type_usage.required" => "Le type d'usage est obligatoire",
            "type_usage.in" => "Le type d'usage doit être CONSOMMABLE, IMMOBILISATION ou SERVICE",
            "perissable.boolean" => "Le champ 'périssable' doit être vrai ou faux",
            "unite_mesure.required" => "L'unité de mesure est obligatoire",
            "unite_mesure.max" => "L'unité de mesure ne doit pas dépasser 10 caractères",
            "prix_vente_ht.numeric" => "Le prix de vente HT doit être numérique",
            "prix_vente_ht.min" => "Le prix de vente HT doit être positif",
            "prix_vente_ttc.numeric" => "Le prix de vente TTC doit être numérique",
            "prix_vente_ttc.min" => "Le prix de vente TTC doit être positif",
            "stock_minimum.integer" => "Le stock minimum doit être un entier",
            "stock_minimum.min" => "Le stock minimum doit être positif",
            "stock_actuel.integer" => "Le stock actuel doit être un entier",
            "stock_actuel.min" => "Le stock actuel doit être positif",
            "marque.max" => "La marque ne doit pas dépasser 100 caractères",
            "modele.max" => "Le modèle ne doit pas dépasser 100 caractères",
            "fournisseur_principal.max" => "Le fournisseur principal ne doit pas dépasser 255 caractères",
            "actif.boolean" => "Le statut actif doit être un booléen",
        ];
    }
}