<?php

namespace Asnec\Stocks\App\Http\Request;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEntreeRequest extends FormRequest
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
            "code_entree" => "nullable|string|max:50|unique:entrees,code_entree," . $this->route("id"),
            "date_entree" => "required|date",
            "entrepot_id" => "required|exists:departments,id",
            "fournisseur_id" => "nullable|exists:tiers,id",
            "type_entree" => "required|in:ACHAT,RETOUR_CHANTIER,TRANSFERT,AJUSTEMENT,AUTRE",
            "bon_livraison" => "nullable|string|max:100",
            "statut" => "in:BROUILLON,VALIDEE,ANNULEE",
            "observations" => "nullable|string",
            "montant_total_ht" => "nullable|numeric|min:0",
            "montant_total_ttc" => "nullable|numeric|min:0",
            "articles" => "nullable|array",
            "articles.*.article_id" => "required|exists:articles,id",
            "articles.*.quantite" => "required|numeric|min:0.01",
            "articles.*.date_peremption" => "nullable|date|after:today",
        ];
    }

    public function messages(): array
    {
        return [
            "code_entree.unique" => "Ce code d'entrée est déjà utilisé",
            "code_entree.max" => "Le code d'entrée ne doit pas dépasser 50 caractères",
            "date_entree.required" => "La date d'entrée est obligatoire",
            "date_entree.date" => "La date d'entrée doit être une date valide",
            "entrepot_id.required" => "L'entrepôt est obligatoire",
            "entrepot_id.exists" => "L'entrepôt sélectionné n'existe pas",
            "fournisseur_id.exists" => "Le fournisseur sélectionné n'existe pas",
            "type_entree.required" => "Le type d'entrée est obligatoire",
            "type_entree.in" => "Le type d'entrée doit être ACHAT, RETOUR_CHANTIER, TRANSFERT, AJUSTEMENT ou AUTRE",
            "bon_livraison.max" => "Le bon de livraison ne doit pas dépasser 100 caractères",
            "statut.in" => "Le statut doit être BROUILLON, VALIDEE ou ANNULEE",
            "montant_total_ht.numeric" => "Le montant total HT doit être numérique",
            "montant_total_ht.min" => "Le montant total HT doit être positif",
            "montant_total_ttc.numeric" => "Le montant total TTC doit être numérique",
            "montant_total_ttc.min" => "Le montant total TTC doit être positif",
            "articles.array" => "Les articles doivent être un tableau",
            "articles.*.article_id.required" => "L'article est obligatoire",
            "articles.*.article_id.exists" => "L'article sélectionné n'existe pas",
            "articles.*.quantite.required" => "La quantité est obligatoire",
            "articles.*.quantite.numeric" => "La quantité doit être numérique",
            "articles.*.quantite.min" => "La quantité doit être supérieure à 0",
            "articles.*.date_peremption.date" => "La date de péremption doit être une date valide",
            "articles.*.date_peremption.after" => "La date de péremption doit être future",
        ];
    }
}