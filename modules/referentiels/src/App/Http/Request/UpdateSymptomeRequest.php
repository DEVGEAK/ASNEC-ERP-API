<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSymptomeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|unique:symptomes,name,' . $this->route('id'),
            'description' => 'nullable|string',
            'status' => 'nullable|boolean',
            'departments' => 'nullable|array',
            'categorie_symptome_id' => 'nullable|exists:categorie_symptomes,id',
            'departments.*' => 'exists:departments,id'
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Le nom du symptôme est obligatoire',
            'name.string' => 'Le nom doit être une chaîne de caractères',
            'name.unique' => 'Un symptôme avec ce nom existe déjà',
            'description.string' => 'La description doit être une chaîne de caractères',
            'status.boolean' => 'Le statut doit être vrai ou faux',
            'departments.array' => 'Les départements doivent être fournis sous forme de tableau',
            'categorie_symptome_id.exists' => 'La catégorie de symptôme sélectionnée n\'existe pas',
            'departments.*.exists' => 'Un ou plusieurs départements sélectionnés n\'existent pas'
        ];
    }
} 