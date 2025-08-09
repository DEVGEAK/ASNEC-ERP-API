<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StorePathologieRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|unique:pathologies,name',
            'description' => 'nullable|string',
            'status' => 'nullable|boolean',
            'departments' => 'nullable|array',
            'departments.*' => 'exists:departments,id'
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Le nom de la pathologie est obligatoire',
            'name.string' => 'Le nom doit être une chaîne de caractères',
            'name.unique' => 'Une pathologie avec ce nom existe déjà',
            'description.string' => 'La description doit être une chaîne de caractères',
            'status.boolean' => 'Le statut doit être vrai ou faux',
            'departments.array' => 'Les départements doivent être fournis sous forme de tableau',
            'departments.*.exists' => 'Un ou plusieurs départements sélectionnés n\'existent pas'
        ];
    }

    protected function prepareForValidation()
    {
        // Nettoyer les données si nécessaire
        if ($this->has('name')) {
            $this->merge([
                'name' => trim($this->name)
            ]);
        }
    }
} 