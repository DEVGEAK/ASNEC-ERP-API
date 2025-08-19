<?php

namespace Asnec\Stocks\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StoreSortieRequest extends FormRequest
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
            "sortie" => "required|array",
            "sortie.type_sortie" => "required|in:PERTE,TRANSFERT_DEPOT,VENTE,LIVRAISON_CHANTIER,RETOUR_FOURNISSEUR,CONSOMMATION,AJUSTEMENT_INVENTAIRE,TRANSFERT_SORTANT",
            "sortie.id_entrepot_origine" => "required|exists:departments,id",
            "sortie.id_tiers_destination" => "nullable|exists:tiers,id",
            "sortie.id_chantier_destination" => "nullable|exists:departments,id",
            "sortie.id_entrepot_destination" => "nullable|exists:departments,id",
            "sortie.id_expression_besoin" => "nullable|exists:expression_besoins,id",
            "sortie.commande_id" => "nullable|exists:commandes,id",
            "sortie.statut" => "nullable|in:IMMEDIAT,PROGRAMME",
            "sortie.date_sortie" => "required|date",
            "sortie.heure_sortie" => "nullable|date_format:H:i:s",
            "sortie.date_livraison_prevue" => "nullable|date|after_or_equal:sortie.date_sortie",
            "sortie.date_programme" => "nullable|date|after_or_equal:today",
            "sortie.etat" => "nullable|in:BROUILLON,VALIDEE",
            "sortie.observations" => "nullable|string",
            "sortie.mode_vente" => "nullable|string|max:100",

            // Articles
            "articles" => "required|array|min:1",
            "articles.*.article_id" => "required|exists:articles,id",
            "articles.*.quantite_sortie" => "required|numeric|min:0.01",
            "articles.*.prix_unitaire" => "nullable|numeric|min:0",
            "articles.*.observations" => "nullable|string",
        ];
    }

    public function messages(): array
    {
        return [
            // Messages pour la sortie
            "sortie.required" => "Les informations de la sortie sont obligatoires",
            "sortie.array" => "Les informations de la sortie doivent être un objet",
            "sortie.type_sortie.required" => "Le type de sortie est obligatoire",
            "sortie.type_sortie.in" => "Le type de sortie doit être PERTE, TRANSFERT_DEPOT, VENTE, LIVRAISON_CHANTIER, RETOUR_FOURNISSEUR, CONSOMMATION, AJUSTEMENT_INVENTAIRE ou TRANSFERT_SORTANT",
            "sortie.id_entrepot_origine.required" => "L'entrepôt d'origine est obligatoire",
            "sortie.id_entrepot_origine.exists" => "L'entrepôt d'origine sélectionné n'existe pas",
            "sortie.id_tiers_destination.exists" => "Le tiers de destination sélectionné n'existe pas",
            "sortie.id_chantier_destination.exists" => "Le chantier de destination sélectionné n'existe pas",
            "sortie.id_entrepot_destination.exists" => "L'entrepôt de destination sélectionné n'existe pas",
            "sortie.id_expression_besoin.exists" => "L'expression de besoin sélectionnée n'existe pas",
            "sortie.commande_id.exists" => "La commande sélectionnée n'existe pas",
            "sortie.statut.in" => "Le statut doit être IMMEDIAT ou PROGRAMME",
            "sortie.date_sortie.required" => "La date de sortie est obligatoire",
            "sortie.date_sortie.date" => "La date de sortie doit être une date valide",
            "sortie.heure_sortie.date_format" => "L'heure de sortie doit être au format HH:MM:SS",
            "sortie.date_livraison_prevue.date" => "La date de livraison prévue doit être une date valide",
            "sortie.date_livraison_prevue.after_or_equal" => "La date de livraison prévue doit être postérieure ou égale à la date de sortie",
            "sortie.date_programme.date" => "La date programmée doit être une date valide",
            "sortie.date_programme.after_or_equal" => "La date programmée doit être postérieure ou égale à aujourd'hui",
            "sortie.etat.in" => "L'état doit être BROUILLON ou VALIDEE",
            "sortie.mode_vente.max" => "Le mode de vente ne doit pas dépasser 100 caractères",

            // Messages pour les articles
            "articles.required" => "Au moins un article est obligatoire",
            "articles.array" => "Les articles doivent être un tableau",
            "articles.min" => "Au moins un article est requis",
            "articles.*.article_id.required" => "L'article est obligatoire",
            "articles.*.article_id.exists" => "L'article sélectionné n'existe pas",
            "articles.*.quantite_sortie.required" => "La quantité de sortie est obligatoire",
            "articles.*.quantite_sortie.numeric" => "La quantité de sortie doit être numérique",
            "articles.*.quantite_sortie.min" => "La quantité de sortie doit être supérieure à 0",
            "articles.*.prix_unitaire.numeric" => "Le prix unitaire doit être numérique",
            "articles.*.prix_unitaire.min" => "Le prix unitaire doit être positif",
        ];
    }

    /**
     * Préparer les données pour la validation et le traitement
     */
    public function validated($key = null, $default = null)
    {
        $validated = parent::validated($key, $default);

        // Fusionner sortie et articles au même niveau pour compatibilité avec le service
        $data = $validated['sortie'];
        $data['articles'] = $validated['articles'];

        return $data;
    }

    /**
     * Validation conditionnelle personnalisée
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $data = $this->all();
            
            // Vérifier la cohérence selon le type de sortie
            if (isset($data['sortie']['type_sortie'])) {
                $typeSortie = $data['sortie']['type_sortie'];
                
                // Pour les transferts, l'entrepôt de destination est obligatoire
                if (in_array($typeSortie, ['TRANSFERT_DEPOT', 'TRANSFERT_SORTANT'])) {
                    if (empty($data['sortie']['id_entrepot_destination'])) {
                        $validator->errors()->add('sortie.id_entrepot_destination', 'L\'entrepôt de destination est obligatoire pour les transferts');
                    }
                }
                
                // Pour les ventes, le tiers de destination est obligatoire
                if ($typeSortie === 'VENTE') {
                    if (empty($data['sortie']['id_tiers_destination'])) {
                        $validator->errors()->add('sortie.id_tiers_destination', 'Le client est obligatoire pour les ventes');
                    }
                }
                
                // Pour les livraisons chantier, le chantier de destination est obligatoire
                if ($typeSortie === 'LIVRAISON_CHANTIER') {
                    if (empty($data['sortie']['id_chantier_destination'])) {
                        $validator->errors()->add('sortie.id_chantier_destination', 'Le chantier de destination est obligatoire pour les livraisons chantier');
                    }
                }
                
                // Pour les retours fournisseur, le tiers de destination est obligatoire
                if ($typeSortie === 'RETOUR_FOURNISSEUR') {
                    if (empty($data['sortie']['id_tiers_destination'])) {
                        $validator->errors()->add('sortie.id_tiers_destination', 'Le fournisseur est obligatoire pour les retours fournisseur');
                    }
                }
            }
            
            // Vérifier que l'entrepôt d'origine et de destination sont différents pour les transferts
            if (isset($data['sortie']['id_entrepot_origine']) && isset($data['sortie']['id_entrepot_destination'])) {
                if ($data['sortie']['id_entrepot_origine'] == $data['sortie']['id_entrepot_destination']) {
                    $validator->errors()->add('sortie.id_entrepot_destination', 'L\'entrepôt de destination doit être différent de l\'entrepôt d\'origine');
                }
            }
            
            // Vérifier que commande_id et id_expression_besoin ne sont pas tous les deux renseignés
            if (isset($data['sortie']['commande_id']) && isset($data['sortie']['id_expression_besoin'])) {
                if (!empty($data['sortie']['commande_id']) && !empty($data['sortie']['id_expression_besoin'])) {
                    $validator->errors()->add('sortie.commande_id', 'Une sortie ne peut être liée qu\'à une commande OU une expression de besoin, pas les deux');
                    $validator->errors()->add('sortie.id_expression_besoin', 'Une sortie ne peut être liée qu\'à une commande OU une expression de besoin, pas les deux');
                }
            }
        });
    }
}