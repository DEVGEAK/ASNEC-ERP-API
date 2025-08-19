<?php

namespace Asnec\Stocks\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StoreCommandeRequest extends FormRequest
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
            // Structure principale
            "commande" => "required|array",
            "commande.expression_besoin_id" => "nullable|exists:expression_besoins,id",
            "commande.fournisseur_id" => "nullable|exists:tiers,id",
            "commande.date_commande" => "required|date",
            "commande.statut" => "nullable|in:EN_ATTENTE,CONFIRMEE",
            "commande.description" => "nullable|string",

            // Articles
            "articles" => "required|array|min:1",
            "articles.*.article_id" => "required|exists:articles,id",
            "articles.*.quantite_commandee" => "required|numeric|min:0.01",
            "articles.*.prix_unitaire" => "nullable|numeric|min:0",
            "articles.*.unite_mesure" => "nullable|string|max:20",
        ];
    }

    public function messages(): array
    {
        return [
            // Messages pour la commande
            "commande.required" => "Les informations de la commande sont obligatoires",
            "commande.array" => "Les informations de la commande doivent être un objet",
            "commande.expression_besoin_id.required" => "L'expression de besoin est obligatoire",
            "commande.expression_besoin_id.exists" => "L'expression de besoin sélectionnée n'existe pas",
            "commande.fournisseur_id.exists" => "Le fournisseur sélectionné n'existe pas",
            "commande.date_commande.required" => "La date de commande est obligatoire",
            "commande.date_commande.date" => "La date de commande doit être une date valide",
            "commande.statut.in" => "Le statut doit être EN_ATTENTE ou CONFIRMEE",

            // Messages pour les articles
            "articles.required" => "Au moins un article est obligatoire",
            "articles.array" => "Les articles doivent être un tableau",
            "articles.min" => "Au moins un article est requis",
            "articles.*.article_id.required" => "L'article est obligatoire",
            "articles.*.article_id.exists" => "L'article sélectionné n'existe pas",
            "articles.*.quantite_commandee.required" => "La quantité commandée est obligatoire",
            "articles.*.quantite_commandee.numeric" => "La quantité commandée doit être numérique",
            "articles.*.quantite_commandee.min" => "La quantité commandée doit être supérieure à 0",
            "articles.*.prix_unitaire.numeric" => "Le prix unitaire doit être numérique",
            "articles.*.prix_unitaire.min" => "Le prix unitaire doit être positif",
            "articles.*.unite_mesure.required" => "L'unité de mesure est obligatoire",
            "articles.*.unite_mesure.max" => "L'unité de mesure ne doit pas dépasser 20 caractères",
        ];
    }

    /**
     * Préparer les données pour la validation et le traitement
     */
    public function validated($key = null, $default = null)
    {
        $validated = parent::validated($key, $default);

        // Fusionner commande et articles au même niveau pour compatibilité avec le service
        $data = $validated['commande'];
        $data['articles'] = $validated['articles'];

        return $data;
    }
}
