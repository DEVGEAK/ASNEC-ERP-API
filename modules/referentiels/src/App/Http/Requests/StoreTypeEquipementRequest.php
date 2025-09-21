<?php

namespace Asnec\Referentiels\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTypeEquipementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code_type_equipement' => ['required', 'string', 'max:50', 'unique:type_equipements,code_type_equipement'],
            'libelle' => ['required', 'string', 'max:255'],
            'actif' => ['boolean']
        ];
    }

    public function messages(): array
    {
        return [
            'code_type_equipement.required' => 'Le code type équipement est obligatoire.',
            'code_type_equipement.unique' => 'Ce code type équipement existe déjà.',
            'code_type_equipement.max' => 'Le code type équipement ne doit pas dépasser 50 caractères.',
            'libelle.required' => 'Le libellé est obligatoire.',
            'libelle.max' => 'Le libellé ne doit pas dépasser 255 caractères.'
        ];
    }

    protected function prepareForValidation()
    {
        $this->merge([
            'actif' => $this->boolean('actif', true),
        ]);
    }
}