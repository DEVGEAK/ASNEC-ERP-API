<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StoreTypeEquipementRequest extends FormRequest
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
     */
    public function rules(): array
    {
        return [
            'code_type_equipement' => 'required|string|max:50|unique:type_equipements,code_type_equipement',
            'libelle' => 'required|string|max:255',
            'actif' => 'boolean',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'code_type_equipement.required' => 'Le code type équipement est obligatoire.',
            'code_type_equipement.unique' => 'Ce code type équipement existe déjà.',
            'code_type_equipement.max' => 'Le code type équipement ne doit pas dépasser 50 caractères.',
            'libelle.required' => 'Le libellé est obligatoire.',
            'libelle.max' => 'Le libellé ne doit pas dépasser 255 caractères.',
            'actif.boolean' => 'Le statut actif doit être vrai ou faux.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'actif' => $this->boolean('actif', true),
        ]);
    }
}
