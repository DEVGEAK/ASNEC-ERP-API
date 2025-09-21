<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTypePrelevementRequest extends FormRequest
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
        $typePrelevementId = $this->route('type_prelevement') ?? $this->route('id');

        return [
            'code_type' => [
                'required',
                'string',
                'max:50',
                Rule::unique('type_prelevements', 'code_type')->ignore($typePrelevementId)
            ],
            'libelle' => 'required|string|max:255',
            'description' => 'nullable|string',
            'duree_conservation' => 'nullable|integer|min:1',
            'instructions_prelevement' => 'nullable|string',
            'actif' => 'boolean'
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'code_type.required' => 'Le code type est obligatoire.',
            'code_type.unique' => 'Ce code type existe déjà.',
            'code_type.max' => 'Le code type ne doit pas dépasser 50 caractères.',
            'libelle.required' => 'Le libellé est obligatoire.',
            'libelle.max' => 'Le libellé ne doit pas dépasser 255 caractères.',
            'duree_conservation.integer' => 'La durée de conservation doit être un nombre entier.',
            'duree_conservation.min' => 'La durée de conservation doit être d\'au moins 1 jour.',
            'actif.boolean' => 'Le statut doit être vrai ou faux.'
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