<?php

namespace Asnec\Raa\App\Http\Request;

use Asnec\Raa\App\Models\Facture;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePaiementRequest extends FormRequest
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
            'paiement.facture_id' => 'required|exists:factures,id',
            'paiement.mode' => 'required|in:espece,cheque,virement,mobile money',
            'paiement.date_paiement' => 'nullable|date',
            'prestations' => 'required|array|min:1',
            'prestations.*.id' => 'required|exists:prestations,id',
            'prestations.*.quantity' => 'required|integer|min:1',
            'prestations.*.montant' => 'required|numeric|min:0',
        ];
    }

    /**
     * Ajoute des validations supplémentaires après les règles de base.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $prestations = $this->input('prestations', []);
            $factureId = $this->input('paiement.facture_id');
            $prestationIds = collect($prestations)->pluck('id');

            // Vérifier l'unicité des prestations
            if ($prestationIds->duplicates()->isNotEmpty()) {
                $validator->errors()->add('prestations', 'Une prestation ne peut pas être sélectionnée plusieurs fois.');
            }

            // Calculer le montant total des prestations payées
            $montantPaye = collect($prestations)->sum(function ($prestation) {
                return $prestation['montant'];
            });

            // Récupérer le montant restant à payer pour la facture
            $facture = Facture::find($factureId);
            if ($facture) {
                $montantRestant = $facture->montant_total - $facture->montant_paye;

                // Vérifier que le montant payé ne dépasse pas le montant restant
                if ($montantPaye > $montantRestant) {
                    $validator->errors()->add(
                        'paiement.montant_paye',
                        'Le montant payé ne peut pas être supérieur au montant restant à payer pour cette facture.'
                    );
                }
            }
        });
    }

    /**
     * Messages personnalisés pour les erreurs de validation.
     */
    public function messages(): array
    {
        return [
            'paiement.facture_id.required' => 'La facture est obligatoire.',
            'paiement.facture_id.exists' => 'La facture spécifiée est introuvable.',
            'paiement.mode.required' => 'Le mode de paiement est obligatoire.',
            'paiement.mode.in' => 'Le mode de paiement doit être "espece", "cheque" ou "virement".',
            'paiement.created_by.required' => 'L’utilisateur ayant créé le paiement est obligatoire.',
            'paiement.created_by.exists' => 'L’utilisateur spécifié est introuvable.',
            'prestations.required' => 'Au moins une prestation doit être spécifiée.',
            'prestations.*.id.required' => 'L’ID de la prestation est obligatoire.',
            'prestations.*.id.exists' => 'La prestation spécifiée est introuvable.',
            'prestations.*.quantity.required' => 'La quantité est obligatoire.',
            'prestations.*.quantity.integer' => 'La quantité doit être un nombre entier.',
            'prestations.*.quantity.min' => 'La quantité doit être au moins 1.',
            'prestations.*.montant.required' => 'Le montant est obligatoire.',
            'prestations.*.montant.numeric' => 'Le montant doit être un nombre.',
            'prestations.*.montant.min' => 'Le montant doit être au moins 0.',
        ];
    }
}
