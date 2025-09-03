<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StoreArticleRequest extends FormRequest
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
            "designation" => "required|string|max:255|unique:articles",
            "description" => "nullable|string",
            "conditionnement" => "nullable|integer",
            "destine_vente" => "nullable|boolean",
            "perissable" => "nullable|boolean",
            "code_article" => "nullable|string|max:50|unique:articles",
            "categorie_id" => "required|exists:categories_articles,id",
            "unite_mesure" => "required|string|max:10",
            "prix_achat" => "nullable|numeric|min:0",
            "prix_vente_ht" => "nullable|numeric|min:0",
            "prix_vente_ttc" => "nullable|numeric|min:0",
            "stock_minimum" => "nullable|integer|min:0",
            "marque" => "nullable|string|max:100",
            "modele" => "nullable|string|max:100",
            "fournisseur_principal" => "nullable|string|max:255",
            "actif" => "boolean",
        ];
    }

    public function messages(): array
    {
        return [
            "designation.required" => "La désignation de l'article est obligatoire.",
            "designation.string" => "La désignation doit être une chaîne de caractères.",
            "designation.max" => "La désignation ne peut pas dépasser 255 caractères.",
            "designation.unique" => "La désignation de l'article existe déjà.",

            "description.string" => "La description doit être une chaîne de caractères.",

            "conditionnement.integer" => "Le conditionnement doit être un nombre entier.",

            "destine_vente.boolean" => "Le champ 'destiné à la vente' doit être vrai ou faux.",
            "perissable.boolean" => "Le champ 'périssable' doit être vrai ou faux.",

            "code_article.string" => "Le code article doit être une chaîne de caractères.",
            "code_article.max" => "Le code article ne peut pas dépasser 50 caractères.",
            "code_article.unique" => "Ce code article existe déjà.",

            "categorie_id.required" => "La catégorie est obligatoire.",
            "categorie_id.exists" => "La catégorie sélectionnée n'existe pas.",

            "type_usage.required" => "Le type d'usage est obligatoire.",
            "type_usage.in" => "Le type d'usage doit être CHANTIER ou VENTE.",

            "unite_mesure.required" => "L'unité de mesure est obligatoire.",
            "unite_mesure.string" => "L'unité de mesure doit être une chaîne de caractères.",
            "unite_mesure.max" => "L'unité de mesure ne peut pas dépasser 10 caractères.",

            "prix_achat.numeric" => "Le prix d'achat doit être un nombre.",
            "prix_achat.min" => "Le prix d'achat ne peut pas être négatif.",

            "prix_vente_ht.numeric" => "Le prix de vente HT doit être un nombre.",
            "prix_vente_ht.min" => "Le prix de vente HT ne peut pas être négatif.",

            "prix_vente_ttc.numeric" => "Le prix de vente TTC doit être un nombre.",
            "prix_vente_ttc.min" => "Le prix de vente TTC ne peut pas être négatif.",

            "stock_minimum.integer" => "Le stock minimum doit être un nombre entier.",
            "stock_minimum.min" => "Le stock minimum ne peut pas être négatif.",

            "stock_actuel.integer" => "Le stock actuel doit être un nombre entier.",
            "stock_actuel.min" => "Le stock actuel ne peut pas être négatif.",

            "marque.string" => "La marque doit être une chaîne de caractères.",
            "marque.max" => "La marque ne peut pas dépasser 100 caractères.",

            "modele.string" => "Le modèle doit être une chaîne de caractères.",
            "modele.max" => "Le modèle ne peut pas dépasser 100 caractères.",

            "fournisseur_principal.string" => "Le fournisseur principal doit être une chaîne de caractères.",
            "fournisseur_principal.max" => "Le fournisseur principal ne peut pas dépasser 255 caractères.",

            "actif.boolean" => "Le statut actif doit être vrai ou faux.",
        ];
    }
}
