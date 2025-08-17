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
        // Debug: Log des données reçues
        \Log::info('UpdateEntreeRequest - Données reçues:', [
            'all' => $this->all(),
            'input' => $this->input(),
            'method' => $this->method(),
            'content_type' => $this->header('Content-Type'),
        ]);
        // Accepter les deux structures: plate et avec wrapper "entree"
        if ($this->has('entree')) {
            // Structure avec wrapper comme StoreEntreeRequest
            return [
                "entree" => "required|array",
                "entree.code_entree" => "nullable|string|max:50|unique:entrees,code_entree," . $this->route("id"),
                "entree.date_entree" => "required|date",
                "entree.entrepot_id" => "required|exists:departments,id",
                "entree.fournisseur_id" => "nullable|exists:tiers,id",
                "entree.type_entree" => "required|in:ACHAT,RETOUR_CHANTIER,TRANSFERT,AJUSTEMENT,AUTRE",
                "entree.bon_livraison" => "nullable|string|max:100",
                "entree.statut" => "in:BROUILLON,VALIDEE,ANNULEE",
                "entree.observations" => "nullable|string",
                "entree.montant_total_ht" => "nullable|numeric|min:0",
                "entree.montant_total_ttc" => "nullable|numeric|min:0",
                "articles" => "nullable|array",
                "articles.*.article_id" => "required|exists:articles,id",
                "articles.*.quantite_recu" => "required|numeric|min:0.01",
                "articles.*.prix_achat" => "nullable|numeric|min:0",
                "articles.*.prix_vente" => "nullable|numeric|min:0",
                "articles.*.date_peremption" => "nullable|date|after:today",
                "articles.*.date_fabrication" => "nullable|date|before_or_equal:today",
            ];
        } else {
            // Structure plate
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
                "articles.*.quantite_recu" => "required|numeric|min:0.01",
                "articles.*.prix_achat" => "nullable|numeric|min:0",
                "articles.*.prix_vente" => "nullable|numeric|min:0",
                "articles.*.date_peremption" => "nullable|date|after:today",
                "articles.*.date_fabrication" => "nullable|date|before_or_equal:today",
            ];
        }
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
            "articles.*.quantite_recu.required" => "La quantité est obligatoire",
            "articles.*.quantite_recu.numeric" => "La quantité doit être numérique",
            "articles.*.quantite_recu.min" => "La quantité doit être supérieure à 0",
            "articles.*.prix_achat.numeric" => "Le prix d'achat doit être numérique",
            "articles.*.prix_achat.min" => "Le prix d'achat doit être positif",
            "articles.*.prix_vente.numeric" => "Le prix de vente doit être numérique",
            "articles.*.prix_vente.min" => "Le prix de vente doit être positif",
            "articles.*.date_peremption.date" => "La date de péremption doit être une date valide",
            "articles.*.date_peremption.after" => "La date de péremption doit être future",
            "articles.*.date_fabrication.date" => "La date de fabrication doit être une date valide",
            "articles.*.date_fabrication.before_or_equal" => "La date de fabrication ne peut pas être dans le futur",
        ];
    }

    /**
     * Préparer les données pour la validation et le traitement
     */
    public function validated($key = null, $default = null)
    {
        $validated = parent::validated($key, $default);

        // Si structure avec wrapper "entree", normaliser comme StoreEntreeRequest
        if (isset($validated['entree'])) {
            $data = $validated['entree'];
            $data['articles'] = $validated['articles'] ?? [];
            
            // Ajouter le code_entree si fourni
            if (isset($data['numero'])) {
                $data['code_entree'] = $data['numero'];
                unset($data['numero']);
            }
            
            return $data;
        }

        // Sinon retourner tel quel (structure plate)
        return $validated;
    }
}