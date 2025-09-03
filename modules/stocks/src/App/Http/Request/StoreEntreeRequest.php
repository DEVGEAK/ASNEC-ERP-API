<?php

namespace Asnec\Stocks\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\ValidationException;
use Asnec\Referentiels\App\Models\Article;

class StoreEntreeRequest extends FormRequest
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
            "entree" => "required|array",
            "entree.numero" => "nullable|string|max:50",
            "entree.date_entree" => "required|date",
            "entree.entrepot_id" => "required|exists:departments,id",
            "entree.fournisseur_id" => "nullable|exists:tiers,id",
            "entree.type_entree" => "required|in:ACHAT,RETOUR_CHANTIER,TRANSFERT,AJUSTEMENT,RECEPTION_COMMANDE,AUTRE",
            "entree.commande_id" => "nullable|exists:commandes,id",
            "entree.numero_bon_livraison" => "nullable|string|max:100",
            "entree.bon_livraison" => "nullable|string|max:100",
            "entree.statut" => "nullable|in:BROUILLON,VALIDEE,ANNULEE",
            "entree.observations" => "nullable|string",

            // Articles
            "articles" => "required|array|min:1",
            "articles.*.article_id" => "required|exists:articles,id",
            "articles.*.quantite_recu" => "required|numeric|min:0.01",
            "articles.*.prix_achat" => "nullable|numeric|min:0",
            "articles.*.prix_vente" => "nullable|numeric|min:0",
            "articles.*.date_peremption" => "nullable|date|after:today",
            "articles.*.date_fabrication" => "nullable|date|before_or_equal:today",
            
            // Lots pour articles périssables
            "articles.*.lots" => "nullable|array",
            "articles.*.lots.*.numero_lot" => "required_with:articles.*.lots|string|max:100",
            "articles.*.lots.*.quantite" => "required_with:articles.*.lots|numeric|min:0.01",
            "articles.*.lots.*.date_peremption" => "nullable|date|after:today",
            "articles.*.lots.*.date_fabrication" => "nullable|date|before_or_equal:today",
            "articles.*.lots.*.prix_achat" => "nullable|numeric|min:0",
            "articles.*.lots.*.prix_vente" => "nullable|numeric|min:0",
        ];
    }

    public function messages(): array
    {
        return [
            // Messages pour l'entrée
            "entree.required" => "Les informations de l'entrée sont obligatoires",
            "entree.array" => "Les informations de l'entrée doivent être un objet",
            "entree.numero.max" => "Le numéro d'entrée ne doit pas dépasser 50 caractères",
            "entree.date_entree.required" => "La date d'entrée est obligatoire",
            "entree.date_entree.date" => "La date d'entrée doit être une date valide",
            "entree.entrepot_id.required" => "L'entrepôt est obligatoire",
            "entree.entrepot_id.exists" => "L'entrepôt sélectionné n'existe pas",
            "entree.fournisseur_id.exists" => "Le fournisseur sélectionné n'existe pas",
            "entree.type_entree.required" => "Le type d'entrée est obligatoire",
            "entree.type_entree.in" => "Le type d'entrée doit être ACHAT, RETOUR_CHANTIER, TRANSFERT, AJUSTEMENT, RECEPTION_COMMANDE ou AUTRE",
            "entree.commande_id.exists" => "La commande sélectionnée n'existe pas",
            "entree.numero_bon_livraison.max" => "Le numéro de bon de livraison ne doit pas dépasser 100 caractères",
            "entree.bon_livraison.max" => "Le bon de livraison ne doit pas dépasser 100 caractères",
            "entree.statut.in" => "Le statut doit être BROUILLON, VALIDEE ou ANNULEE",

            // Messages pour les articles
            "articles.required" => "Au moins un article est obligatoire",
            "articles.array" => "Les articles doivent être un tableau",
            "articles.min" => "Au moins un article est requis",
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
     * Validation personnalisée après les règles de base
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if (!$validator->errors()->isEmpty()) {
                return;
            }

            $articles = $this->input('articles', []);
            
            foreach ($articles as $index => $articleData) {
                $articleId = $articleData['article_id'] ?? null;
                
                if (!$articleId) {
                    continue;
                }

                $article = Article::find($articleId);
                
                if (!$article) {
                    continue;
                }

                // Validation pour articles périssables
                if ($article->perissable) {
                    if (empty($articleData['lots'])) {
                        $validator->errors()->add(
                            "articles.{$index}.lots", 
                            "Les informations de lots sont obligatoires pour les articles périssables."
                        );
                    } else {
                        $this->validateLots($validator, $articleData['lots'], $index, $article);
                    }
                }

                // Validation : Prix d'achat TOUJOURS obligatoire
                if ($article->perissable) {
                    // Articles périssables : prix dans les lots
                    $hasPrixAchatInLots = false;
                    if (!empty($articleData['lots'])) {
                        foreach ($articleData['lots'] as $lot) {
                            if (!empty($lot['prix_achat']) && $lot['prix_achat'] > 0) {
                                $hasPrixAchatInLots = true;
                                break;
                            }
                        }
                    }
                    
                    if (!$hasPrixAchatInLots) {
                        $validator->errors()->add(
                            "articles.{$index}.lots", 
                            "Le prix d'achat est obligatoire dans au moins un lot pour les articles périssables."
                        );
                    }
                } else {
                    // Articles non périssables : prix au niveau article
                    if (empty($articleData['prix_achat']) || $articleData['prix_achat'] <= 0) {
                        $validator->errors()->add(
                            "articles.{$index}.prix_achat", 
                            "Le prix d'achat est obligatoire."
                        );
                    }
                }

                // Validation supplémentaire pour articles destinés à la vente : prix de vente obligatoire
                if ($article->destine_vente) {
                    if ($article->perissable) {
                        // Articles périssables destinés à la vente : prix de vente dans les lots
                        $hasPrixVenteInLots = false;
                        if (!empty($articleData['lots'])) {
                            foreach ($articleData['lots'] as $lot) {
                                if (!empty($lot['prix_vente']) && $lot['prix_vente'] > 0) {
                                    $hasPrixVenteInLots = true;
                                    break;
                                }
                            }
                        }
                        
                        if (!$hasPrixVenteInLots) {
                            $validator->errors()->add(
                                "articles.{$index}.lots", 
                                "Le prix de vente est obligatoire dans au moins un lot pour les articles périssables destinés à la vente."
                            );
                        }
                    } else {
                        // Articles non périssables destinés à la vente : prix de vente au niveau article
                        if (empty($articleData['prix_vente']) || $articleData['prix_vente'] <= 0) {
                            $validator->errors()->add(
                                "articles.{$index}.prix_vente", 
                                "Le prix de vente est obligatoire pour les articles destinés à la vente."
                            );
                        }
                    }
                }
            }
        });
    }

    /**
     * Valider les informations des lots
     */
    private function validateLots(Validator $validator, array $lots, int $articleIndex, Article $article): void
    {
        $totalQuantiteLots = 0;
        
        foreach ($lots as $lotIndex => $lot) {
            $totalQuantiteLots += $lot['quantite'] ?? 0;

            // Pour articles périssables, vérifier la date de péremption
            if ($article->perissable) {
                if (empty($lot['date_peremption'])) {
                    $validator->errors()->add(
                        "articles.{$articleIndex}.lots.{$lotIndex}.date_peremption",
                        "La date de péremption est obligatoire pour les articles périssables."
                    );
                }
            }

            // Pour articles périssables : prix d'achat TOUJOURS obligatoire dans les lots
            if ($article->perissable) {
                if (empty($lot['prix_achat']) || $lot['prix_achat'] <= 0) {
                    $validator->errors()->add(
                        "articles.{$articleIndex}.lots.{$lotIndex}.prix_achat",
                        "Le prix d'achat du lot est obligatoire pour les articles périssables."
                    );
                }

                // Prix de vente obligatoire seulement si destiné à la vente
                if ($article->destine_vente && (empty($lot['prix_vente']) || $lot['prix_vente'] <= 0)) {
                    $validator->errors()->add(
                        "articles.{$articleIndex}.lots.{$lotIndex}.prix_vente",
                        "Le prix de vente du lot est obligatoire pour les articles périssables destinés à la vente."
                    );
                }
            }
        }

        // Vérifier que la somme des quantités des lots correspond à la quantité totale de l'article
        $quantiteArticle = $this->input("articles.{$articleIndex}.quantite_recu", 0);
        if (abs($totalQuantiteLots - $quantiteArticle) > 0.001) {
            $validator->errors()->add(
                "articles.{$articleIndex}.lots",
                "La somme des quantités des lots ({$totalQuantiteLots}) doit être égale à la quantité de l'article ({$quantiteArticle})."
            );
        }
    }

    /**
     * Préparer les données pour la validation et le traitement
     */
    public function validated($key = null, $default = null)
    {
        $validated = parent::validated($key, $default);

        // Fusionner entree et articles au même niveau pour compatibilité avec le service
        $data = $validated['entree'];
        $data['articles'] = $validated['articles'];

        // Ajouter le code_entree si fourni dans numero
        if (isset($data['numero'])) {
            $data['code_entree'] = $data['numero'];
            unset($data['numero']);
        }

        return $data;
    }
}
