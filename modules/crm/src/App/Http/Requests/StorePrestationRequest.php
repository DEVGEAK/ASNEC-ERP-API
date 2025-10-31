<?php

namespace Asnec\Crm\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePrestationRequest extends FormRequest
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
            'prestation_id' => ['required', 'integer', 'exists:prestations,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'montant_prestation' => ['required', 'numeric', 'min:0'],
            'taux_applicable' => ['nullable', 'numeric', 'min:0']
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'prestation_id.required' => 'La prestation est obligatoire',
            'prestation_id.exists' => 'La prestation sélectionnée n\'existe pas',
            'quantity.required' => 'La quantité est obligatoire',
            'quantity.min' => 'La quantité doit être au moins 1',
            'montant_prestation.required' => 'Le montant de la prestation est obligatoire',
            'montant_prestation.min' => 'Le montant doit être positif'
        ];
    }
}

