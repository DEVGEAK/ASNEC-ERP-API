<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StorePlainteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|unique:plaintes,name',
            'description' => 'nullable|string',
            'status' => 'nullable|boolean',
            'categorie_plainte_id' => 'nullable|exists:categorie_plaintes,id',
            'departments' => 'nullable|array',
            'departments.*' => 'exists:departments,id'
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Le nom de la plainte est obligatoire',
            'name.string' => 'Le nom doit être une chaîne de caractères',
            'name.unique' => 'Une plainte avec ce nom existe déjà',
            'description.string' => 'La description doit être une chaîne de caractères',
            'status.boolean' => 'Le statut doit être vrai ou faux',
            'categorie_plainte_id.exists' => 'La catégorie de plainte sélectionnée n\'existe pas',
            'departments.array' => 'Les départements doivent être fournis sous forme de tableau',
            'departments.*.exists' => 'Un ou plusieurs départements sélectionnés n\'existent pas'
        ];
    }
} 