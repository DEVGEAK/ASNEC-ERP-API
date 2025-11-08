<?php

namespace Asnec\Crm\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRaisonGagneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $raisonGagneId = $this->route('id');

        return [
            'name' => 'required|string|max:255|unique:raison_gagne,name,' . $raisonGagneId,
            'description' => 'nullable|string',
            'actif' => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Le nom est obligatoire.',
            'name.unique' => 'Ce nom existe déjà.',
            'name.max' => 'Le nom ne doit pas dépasser 255 caractères.',
        ];
    }
}

