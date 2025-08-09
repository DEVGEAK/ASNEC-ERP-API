<?php

namespace Asnec\Depenses\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BonCaisseRequest extends FormRequest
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
            'mandat_id' => 'required|exists:mandats,id',
            'date_emission' => 'required|date',
            'montant' => 'nullable|numeric|min:0',
            'ref' => 'sometimes|string|unique:bon_caisses,ref,' . ($this->bon_caisse ?? ''),
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'mandat_id.required' => 'Le mandat est requis',
            'mandat_id.exists' => 'Le mandat sélectionné n\'existe pas',
            'date_emission.required' => 'La date d\'émission est requise',
            'date_emission.date' => 'La date d\'émission doit être une date valide',
            'montant.numeric' => 'Le montant doit être un nombre',
            'montant.min' => 'Le montant doit être supérieur à 0',
            'ref.unique' => 'Cette référence est déjà utilisée',
        ];
    }
} 