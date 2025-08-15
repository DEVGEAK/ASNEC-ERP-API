<?php

namespace Asnec\Stocks\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class UpdateExpressionBesoinRequest extends FormRequest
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
            "expression_besoin" => "required|array",
            "expression_besoin.objet" => "sometimes|required|string|max:255",
            "expression_besoin.description" => "nullable|string",
            "expression_besoin.demandeur_id" => "sometimes|required|exists:users,id",
            "expression_besoin.departement_id" => "sometimes|required|exists:departments,id",
            "expression_besoin.date_emission" => "sometimes|required|date",
            "expression_besoin.date_besoin" => "sometimes|required|date|after_or_equal:expression_besoin.date_emission",
            "expression_besoin.priorite" => "nullable|in:URGENT,HAUTE,NORMALE,BASSE",
            "expression_besoin.statut" => "nullable|in:BROUILLON,VALIDEE,APPROUVEE,REJETEE",
            "expression_besoin.motif_rejet" => "nullable|string|max:1000",

            // Articles (optionnel pour la mise à jour)
            "articles" => "nullable|array",
            "articles.*.article_id" => "required_with:articles|exists:articles,id",
            "articles.*.quantite_demandee" => "required_with:articles|numeric|min:0.01",
            "articles.*.quantite_approuvee" => "nullable|numeric|min:0",
            "articles.*.unite_mesure" => "nullable",
            "articles.*.justification" => "nullable",
            "articles.*.statut" => "nullable|in:EN_ATTENTE,APPROUVEE,REJETEE,SATISFAITE,PARTIELLEMENT_SATISFAITE",
            "articles.*.commentaire_approbation" => "nullable|string|max:1000",
        ];
    }

    public function messages(): array
    {
        return [
            // Messages pour l'expression de besoin
            "expression_besoin.required" => "Les informations de l'expression de besoin sont obligatoires",
            "expression_besoin.array" => "Les informations de l'expression de besoin doivent être un objet",
            "expression_besoin.objet.required" => "L'objet de l'expression de besoin est obligatoire",
            "expression_besoin.objet.max" => "L'objet ne doit pas dépasser 255 caractères",
            "expression_besoin.demandeur_id.required" => "Le demandeur est obligatoire",
            "expression_besoin.demandeur_id.exists" => "Le demandeur sélectionné n'existe pas",
            "expression_besoin.departement_id.required" => "Le département est obligatoire",
            "expression_besoin.departement_id.exists" => "Le département sélectionné n'existe pas",
            "expression_besoin.date_emission.required" => "La date d'émission est obligatoire",
            "expression_besoin.date_emission.date" => "La date d'émission doit être une date valide",
            "expression_besoin.date_besoin.required" => "La date de besoin est obligatoire",
            "expression_besoin.date_besoin.date" => "La date de besoin doit être une date valide",
            "expression_besoin.date_besoin.after_or_equal" => "La date de besoin doit être postérieure ou égale à la date d'émission",
            "expression_besoin.priorite.in" => "La priorité doit être URGENT, HAUTE, NORMALE ou BASSE",
            "expression_besoin.statut.in" => "Le statut doit être BROUILLON, VALIDEE, APPROUVEE ou REJETEE",
            "expression_besoin.motif_rejet.max" => "Le motif de rejet ne doit pas dépasser 1000 caractères",

            // Messages pour les articles
            "articles.array" => "Les articles doivent être un tableau",
            "articles.*.article_id.required_with" => "L'article est obligatoire",
            "articles.*.article_id.exists" => "L'article sélectionné n'existe pas",
            "articles.*.quantite_demandee.required_with" => "La quantité demandée est obligatoire",
            "articles.*.quantite_demandee.numeric" => "La quantité demandée doit être numérique",
            "articles.*.quantite_demandee.min" => "La quantité demandée doit être supérieure à 0",
            "articles.*.quantite_approuvee.numeric" => "La quantité approuvée doit être numérique",
            "articles.*.quantite_approuvee.min" => "La quantité approuvée doit être positive",
            "articles.*.unite_mesure.required_with" => "L'unité de mesure est obligatoire",
            "articles.*.unite_mesure.max" => "L'unité de mesure ne doit pas dépasser 20 caractères",
            "articles.*.justification.required_with" => "La justification est obligatoire",
            "articles.*.justification.max" => "La justification ne doit pas dépasser 1000 caractères",
            "articles.*.statut.in" => "Le statut de l'article doit être EN_ATTENTE, APPROUVEE, REJETEE, SATISFAITE ou PARTIELLEMENT_SATISFAITE",
            "articles.*.commentaire_approbation.max" => "Le commentaire d'approbation ne doit pas dépasser 1000 caractères",
        ];
    }

    /**
     * Préparer les données pour la validation et le traitement
     */
    public function validated($key = null, $default = null)
    {
        $validated = parent::validated($key, $default);

        // Fusionner expression_besoin et articles au même niveau pour compatibilité avec le service
        $data = $validated['expression_besoin'];
        if (isset($validated['articles'])) {
            $data['articles'] = $validated['articles'];
        }

        return $data;
    }
}
