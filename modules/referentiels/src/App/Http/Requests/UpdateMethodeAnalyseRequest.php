<?php

namespace Asnec\Referentiels\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMethodeAnalyseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $methodeId = $this->route('methode_analyse') ?? $this->route('id');

        return [
            'code_methode' => [
                'required',
                'string',
                'max:50',
                Rule::unique('methode_analyses', 'code_methode')->ignore($methodeId, 'id_methode')
            ],
            'libelle' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'type_analyse' => ['required', Rule::in(['hématologie', 'biochimie', 'microbiologie'])],
            'duree_analyse_minutes' => ['nullable', 'integer', 'min:1'],
            'actif' => ['boolean'],
            'types' => ['nullable', 'array'],
            'types.*' => ['integer', 'exists:type_prelevements,id']
        ];
    }

    public function messages(): array
    {
        return [
            'code_methode.required' => 'Le code méthode est obligatoire.',
            'code_methode.unique' => 'Ce code méthode existe déjà.',
            'code_methode.max' => 'Le code méthode ne doit pas dépasser 50 caractères.',
            'libelle.required' => 'Le libellé est obligatoire.',
            'libelle.max' => 'Le libellé ne doit pas dépasser 255 caractères.',
            'type_analyse.required' => 'Le type d\'analyse est obligatoire.',
            'type_analyse.in' => 'Le type d\'analyse doit être : hématologie, biochimie ou microbiologie.',
            'duree_analyse_minutes.integer' => 'La durée d\'analyse doit être un nombre entier.',
            'duree_analyse_minutes.min' => 'La durée d\'analyse doit être d\'au moins 1 minute.',
            'types.array' => 'Les types de prélèvement doivent être un tableau.',
            'types.*.integer' => 'Chaque type de prélèvement doit être un identifiant valide.',
            'types.*.exists' => 'Un ou plusieurs types de prélèvement sélectionnés n\'existent pas.'
        ];
    }

    protected function prepareForValidation()
    {
        $this->merge([
            'actif' => $this->boolean('actif', true),
        ]);
    }
}