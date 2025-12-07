<?php

namespace Asnec\Comptabilite\App\Http\Requests\Facture;

use Illuminate\Foundation\Http\FormRequest;

class FacturePrestationRequest extends FormRequest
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
        $action = $this->route()->getActionMethod();

        // Règles pour l'ajout d'une prestation
        if ($action === 'store') {
            return [
                'prestation_id' => 'required|exists:prestations,id',
                'quantity' => 'required|integer|min:1',
                'montant_prestation' => 'required|numeric|min:0',
                'taux_applicable' => 'nullable|numeric',
                'contenu' => 'nullable|string',
                
                // Taxes
                'taxes' => 'nullable|array',
                'taxes.*.id' => 'required_with:taxes|exists:taxes,id',
                'taxes.*.montant_taxe' => 'required_with:taxes|numeric|min:0',
                'taxes.*.taux' => 'required_with:taxes|numeric|min:0|max:100',
                'taxes.*.enfants' => 'nullable|array',
                'taxes.*.enfants.*.id' => 'required_with:taxes.*.enfants|exists:taxes,id',
                'taxes.*.enfants.*.montant_taxe' => 'required_with:taxes.*.enfants|numeric|min:0',
                'taxes.*.enfants.*.taux' => 'required_with:taxes.*.enfants|numeric|min:0|max:100',
            ];
        }

        // Règles pour la modification d'une prestation
        if ($action === 'update') {
            return [
                'quantity' => 'sometimes|integer|min:1',
                'montant_prestation' => 'sometimes|numeric|min:0',
                'taux_applicable' => 'nullable|numeric',
                'contenu' => 'nullable|string',
                
                // Taxes
                'taxes' => 'nullable|array',
                'taxes.*.id' => 'required_with:taxes|exists:taxes,id',
                'taxes.*.montant_taxe' => 'required_with:taxes|numeric|min:0',
                'taxes.*.taux' => 'required_with:taxes|numeric|min:0|max:100',
                'taxes.*.enfants' => 'nullable|array',
                'taxes.*.enfants.*.id' => 'required_with:taxes.*.enfants|exists:taxes,id',
                'taxes.*.enfants.*.montant_taxe' => 'required_with:taxes.*.enfants|numeric|min:0',
                'taxes.*.enfants.*.taux' => 'required_with:taxes.*.enfants|numeric|min:0|max:100',
            ];
        }

        return [];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'prestation_id.required' => 'L\'ID de la prestation est obligatoire',
            'prestation_id.exists' => 'La prestation sélectionnée n\'existe pas',
            'quantity.required' => 'La quantité est obligatoire',
            'quantity.integer' => 'La quantité doit être un nombre entier',
            'quantity.min' => 'La quantité doit être au moins de 1',
            'montant_prestation.required' => 'Le montant de la prestation est obligatoire',
            'montant_prestation.numeric' => 'Le montant de la prestation doit être un nombre',
            'montant_prestation.min' => 'Le montant de la prestation ne peut pas être négatif',
        ];
    }
}

