<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSourceProtocoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'nom' => 'required|string|max:100',
            'code' => 'required|string|max:50|unique:sources_protocole,code,' . $id,
            'description' => 'nullable|string',
            'actif' => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required' => 'Le nom est requis',
            'nom.max' => 'Le nom ne doit pas dépasser 100 caractères',
            'code.required' => 'Le code est requis',
            'code.max' => 'Le code ne doit pas dépasser 50 caractères',
            'code.unique' => 'Ce code existe déjà',
        ];
    }
}
