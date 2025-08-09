<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StoreAnTypeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules()
    {
        return [
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:ant_types,slug',
            'description' => 'nullable|string',
            'posted' => 'boolean',
            'categorie' => 'required|in:type_allergie,type_antecedent,categorie_antecedent',
            'parent_id' => 'nullable|exists:ant_types,id',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages()
    {
        return [
            'name.required' => 'Le champ nom est obligatoire.',
            'slug.unique' => 'Ce slug est déjà utilisé.',
            'categorie.required' => 'Le champ catégorie est obligatoire.',
            'categorie.in' => 'La catégorie sélectionnée est invalide.',
            'parent_id.exists' => 'La catégorie parente sélectionnée n\'existe pas.',
        ];
    }
}
