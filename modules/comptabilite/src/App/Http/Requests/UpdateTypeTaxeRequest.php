<?php

namespace Asnec\Comptabilite\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTypeTaxeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $typeTaxeId = $this->route('id');

        return [
            'code' => 'required|string|max:50|unique:type_taxes,code,' . $typeTaxeId,
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'actif' => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Le code est obligatoire.',
            'code.unique' => 'Ce code existe déjà.',
            'code.max' => 'Le code ne doit pas dépasser 50 caractères.',
            'name.required' => 'Le nom est obligatoire.',
            'name.max' => 'Le nom ne doit pas dépasser 255 caractères.',
        ];
    }
}

