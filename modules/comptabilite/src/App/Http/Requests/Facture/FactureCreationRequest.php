<?php

namespace Asnec\Comptabilite\App\Http\Requests\Facture;

use Illuminate\Foundation\Http\FormRequest;

class FactureCreationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Si le type n'est pas fourni, définir 'proforma' par défaut
        if (!$this->has('type')) {
            $this->merge(['type' => 'proforma']);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => 'nullable|in:proforma,facture',
            'tag' => 'nullable|in:client,fournisseur',
            'tiers_id' => 'nullable|exists:tiers,id',
            'lead_id' => 'nullable|exists:leads,id',
            'opportunite_id' => 'nullable|exists:opportunites,id',
            'patient_id' => 'nullable|exists:patients,id',
            'reception_id' => 'nullable|exists:receptions,id',
            'date_proposition' => 'nullable|date',
            'date_facture' => 'nullable|date',
            'date_echeance' => [
                'nullable',
                'date',
                function ($attribute, $value, $fail) {
                    if ($value && $this->date_facture && $value < $this->date_facture) {
                        $fail('La date d\'échéance doit être supérieure ou égale à la date de facture.');
                    }
                },
            ],
            'duree_validite' => 'nullable|integer|min:1',
            'mode_reglement_id' => 'nullable|exists:modes_reglement,id',
            'condition_reglement_id' => 'nullable|exists:conditions_reglement,id',
            'moyen_paiement_id' => 'nullable|exists:moyen_paiement,id',
            'date_expedition' => 'nullable|date',
            'date_livraison' => 'nullable|date',
            'taux_assurance' => 'nullable|numeric|min:0|max:100',
            'montant_reduction' => 'nullable|numeric|min:0',
            'note_public' => 'nullable|string',
            'note_privee' => 'nullable|string',
            'titre' => 'nullable|string|max:255',
            'code' => 'nullable|string|max:255|unique:factures,code',
            'numero_facture' => 'nullable|string|max:255|unique:factures,numero_facture',
            'taux_applicable' => 'nullable|in:taux global,taux partiel,standard',
            
            // Statuts (optionnels, le service les initialise par défaut)
            'etat_validation_interne' => 'nullable|in:brouillon,valide_par_hierarchie,annule,archive',
            'statut_envoie_devis' => 'nullable|in:en_attente,envoye',
            'etat_validation_externe' => 'nullable|in:en_attente,valide_par_client,refuse',
            'statut_envoie_facture' => 'nullable|in:en_attente,envoye',
            'etat_paiement' => 'nullable|in:non_paye,partiel,paye,rembourse',
            
            // Prestations
            'prestations' => 'nullable|array',
            'prestations.*.prestation_id' => 'required_with:prestations|exists:prestations,id',
            'prestations.*.quantity' => 'required_with:prestations|integer|min:1',
            'prestations.*.montant_prestation' => 'required_with:prestations|numeric|min:0',
            'prestations.*.taux_applicable' => 'nullable|numeric',
            'prestations.*.contenu' => 'nullable|string',
            'prestations.*.compte_comptable_id' => 'nullable|exists:plan_comptable,id',
            
            // Taxes des prestations
            'prestations.*.taxes' => 'nullable|array',
            'prestations.*.taxes.*.id' => 'required_with:prestations.*.taxes|exists:taxes,id',
            'prestations.*.taxes.*.montant_taxe' => 'required_with:prestations.*.taxes|numeric|min:0',
            'prestations.*.taxes.*.taux' => 'required_with:prestations.*.taxes|numeric|min:0|max:100',
            'prestations.*.taxes.*.enfants' => 'nullable|array',
            'prestations.*.taxes.*.enfants.*.id' => 'required_with:prestations.*.taxes.*.enfants|exists:taxes,id',
            'prestations.*.taxes.*.enfants.*.montant_taxe' => 'required_with:prestations.*.taxes.*.enfants|numeric|min:0',
            'prestations.*.taxes.*.enfants.*.taux' => 'required_with:prestations.*.taxes.*.enfants|numeric|min:0|max:100',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Le type de document est obligatoire',
            'type.in' => 'Le type doit être "proforma" ou "facture"',
            'tiers_id.exists' => 'Le tiers sélectionné n\'existe pas',
            'lead_id.exists' => 'Le lead sélectionné n\'existe pas',
            'opportunite_id.exists' => 'L\'opportunité sélectionnée n\'existe pas',
            'patient_id.exists' => 'Le patient sélectionné n\'existe pas',
            'reception_id.exists' => 'La réception sélectionnée n\'existe pas',
            'date_echeance.after_or_equal' => 'La date d\'échéance doit être supérieure ou égale à la date de facture',
            'duree_validite.min' => 'La durée de validité doit être au moins de 1 jour',
            'mode_reglement_id.exists' => 'Le mode de règlement sélectionné n\'existe pas',
            'taux_assurance.min' => 'Le taux d\'assurance ne peut pas être négatif',
            'taux_assurance.max' => 'Le taux d\'assurance ne peut pas dépasser 100%',
            'montant_reduction.min' => 'Le montant de réduction ne peut pas être négatif',
            'code.unique' => 'Ce code est déjà utilisé',
            'prestations.*.prestation_id.required_with' => 'L\'ID de la prestation est obligatoire',
            'prestations.*.prestation_id.exists' => 'La prestation sélectionnée n\'existe pas',
            'prestations.*.quantity.required_with' => 'La quantité est obligatoire',
            'prestations.*.quantity.min' => 'La quantité doit être au moins de 1',
            'prestations.*.montant_prestation.required_with' => 'Le montant de la prestation est obligatoire',
            'prestations.*.montant_prestation.min' => 'Le montant de la prestation ne peut pas être négatif',
        ];
    }
}

