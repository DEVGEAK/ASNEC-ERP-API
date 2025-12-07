<?php

namespace Asnec\Comptabilite\App\Http\Requests\Facture;

use Illuminate\Foundation\Http\FormRequest;

class FactureConversionRequest extends FormRequest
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
            'date_facture' => 'nullable|date',
            'date_echeance' => 'nullable|date|after_or_equal:date_facture',
            'numero_facture' => 'nullable|string|max:255|unique:factures,numero_facture',
            'mode_reglement_id' => 'nullable|exists:modes_reglement,id',
            'copier_prestations' => 'nullable|boolean',
            'copier_notes' => 'nullable|boolean',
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
            'date_echeance.after_or_equal' => 'La date d\'échéance doit être supérieure ou égale à la date de facture',
            'numero_facture.unique' => 'Ce numéro de facture est déjà utilisé',
            'mode_reglement_id.exists' => 'Le mode de règlement sélectionné n\'existe pas',
        ];
    }
}

