<?php

namespace Asnec\Stocks\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCommandeRequest extends FormRequest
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
            "commande.expression_besoin_id" => "sometimes|required|exists:expression_besoins,id",
            "commande.fournisseur_id" => "nullable|exists:tiers,id",
            "commande.date_commande" => "sometimes|required|date",
            "commande.statut" => "nullable|in:EN_ATTENTE,CONFIRMEE,LIVREE_PARTIELLE,LIVREE,ANNULEE",
            "commande.description" => "nullable|string",
            
            // Articles (optionnel pour la mise à jour)
            "articles" => "nullable|array",
            "articles.*.article_id" => "required_with:articles|exists:articles,id",
            "articles.*.quantite_commandee" => "required_with:articles|numeric|min:0.01",
            "articles.*.quantite_recu" => "nullable|numeric|min:0",
            "articles.*.prix_unitaire" => "nullable|numeric|min:0",
            "articles.*.unite_mesure" => "required_with:articles|string|max:20",
            "articles.*.livraison_partielle" => "nullable|boolean",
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
            "commande.statut.in" => "Le statut doit être EN_ATTENTE, CONFIRMEE, LIVREE_PARTIELLE, LIVREE ou ANNULEE",
            
            // Messages pour les articles
            "articles.array" => "Les articles doivent être un tableau",
            "articles.*.article_id.required_with" => "L'article est obligatoire",
            "articles.*.article_id.exists" => "L'article sélectionné n'existe pas",
            "articles.*.quantite_commandee.required_with" => "La quantité commandée est obligatoire",
            "articles.*.quantite_commandee.numeric" => "La quantité commandée doit être numérique",
            "articles.*.quantite_commandee.min" => "La quantité commandée doit être supérieure à 0",
            "articles.*.quantite_recu.numeric" => "La quantité reçue doit être numérique",
            "articles.*.quantite_recu.min" => "La quantité reçue doit être positive",
            "articles.*.prix_unitaire.numeric" => "Le prix unitaire doit être numérique",
            "articles.*.prix_unitaire.min" => "Le prix unitaire doit être positif",
            "articles.*.unite_mesure.required_with" => "L'unité de mesure est obligatoire",
            "articles.*.unite_mesure.max" => "L'unité de mesure ne doit pas dépasser 20 caractères",
            "articles.*.livraison_partielle.boolean" => "La livraison partielle doit être vraie ou fausse",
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
        if (isset($validated['articles'])) {
            $data['articles'] = $validated['articles'];
        }
        
        return $data;
    }
}