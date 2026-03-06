<?php

namespace Asnec\Crm\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePropositionCommercialeRequest extends FormRequest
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
            // Au moins l'un des deux doit être fourni : opportunite_id OU tiers_id
            'opportunite_id' => ['nullable', 'integer', 'exists:opportunites,id', 'required_without:tiers_id'],
            'lead_id' => ['nullable', 'integer', 'exists:leads,id'],
            'tiers_id' => ['nullable', 'integer', 'exists:tiers,id', 'required_without:opportunite_id'],
            'tag' => ['nullable', 'string', 'in:client,fournisseur'],
            'date_proposition' => ['nullable', 'date'],
            'duree_validite' => ['nullable', 'integer', 'min:1'],
            'mode_reglement_id' => ['nullable', 'integer', 'exists:modes_reglement,id'],
            'condition_reglement_id' => ['nullable', 'integer', 'exists:conditions_reglement,id'],
            'moyen_paiement_id' => ['nullable', 'integer', 'exists:moyen_paiement,id'],
            'date_expedition' => ['nullable', 'date'],
            'date_livraison' => ['nullable', 'date'],
            'taux_assurance' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'montant_reduction' => ['nullable', 'numeric', 'min:0'],
            'note_public' => ['nullable', 'string'],
            'note_privee' => ['nullable', 'string'],
            'titre' => ['nullable', 'string', 'max:255'],
            'prestations' => ['nullable', 'array'],
            'prestations.*.prestation_id' => ['required', 'integer', 'exists:prestations,id'],
            'prestations.*.quantity' => ['required', 'integer', 'min:1'],
            'prestations.*.montant_prestation' => ['required', 'numeric', 'min:0'],
            'prestations.*.taux_applicable' => ['nullable', 'numeric', 'min:0'],
            'prestations.*.contenu' => ['nullable', 'string'],
            'prestations.*.compte_comptable_id' => ['nullable', 'integer', 'exists:plan_comptable,id']
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'opportunite_id.required_without' => 'L\'opportunité ou le tiers est obligatoire',
            'opportunite_id.exists' => 'L\'opportunité sélectionnée n\'existe pas',
            'tiers_id.required_without' => 'Le tiers ou l\'opportunité est obligatoire',
            'tiers_id.exists' => 'Le tiers sélectionné n\'existe pas',
            'lead_id.exists' => 'Le lead sélectionné n\'existe pas',
            'prestations.*.prestation_id.required' => 'La prestation est obligatoire',
            'prestations.*.prestation_id.exists' => 'La prestation sélectionnée n\'existe pas',
            'prestations.*.quantity.required' => 'La quantité est obligatoire',
            'prestations.*.quantity.min' => 'La quantité doit être au moins 1',
            'prestations.*.montant_prestation.required' => 'Le montant de la prestation est obligatoire',
            'prestations.*.montant_prestation.min' => 'Le montant doit être positif'
        ];
    }
}

