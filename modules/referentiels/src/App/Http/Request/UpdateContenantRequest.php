<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateContenantRequest extends FormRequest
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
        $contenantId = $this->route('contenant') ?? $this->route('id');

        return [
            'code_contenant' => [
                'required',
                'string',
                'max:50',
                Rule::unique('contenants', 'code_contenant')->ignore($contenantId, 'id_contenant')
            ],
            'libelle' => 'required|string|max:255',
            'type_contenant' => ['required', Rule::in(['tube', 'pot', 'flacon'])],
            'volume_ml' => 'nullable|numeric|min:0.01|max:99999.99',
            'couleur_bouchon' => 'nullable|string|max:100',
            'additif' => ['nullable', Rule::in(['EDTA', 'citrate', 'héparine', 'aucun'])],
            'materiau' => ['required', Rule::in(['plastique', 'verre'])],
            'sterilise' => 'boolean',
            'actif' => 'boolean',
            'types' => 'nullable|array',
            'types.*' => 'integer|exists:type_prelevements,id'
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'code_contenant.required' => 'Le code contenant est obligatoire.',
            'code_contenant.unique' => 'Ce code contenant existe déjà.',
            'code_contenant.max' => 'Le code contenant ne doit pas dépasser 50 caractères.',
            'libelle.required' => 'Le libellé est obligatoire.',
            'libelle.max' => 'Le libellé ne doit pas dépasser 255 caractères.',
            'type_contenant.required' => 'Le type de contenant est obligatoire.',
            'type_contenant.in' => 'Le type de contenant doit être tube, pot ou flacon.',
            'volume_ml.numeric' => 'Le volume doit être un nombre.',
            'volume_ml.min' => 'Le volume doit être supérieur à 0.',
            'volume_ml.max' => 'Le volume ne doit pas dépasser 99999.99 ml.',
            'couleur_bouchon.max' => 'La couleur du bouchon ne doit pas dépasser 100 caractères.',
            'additif.in' => 'L\'additif doit être EDTA, citrate, héparine ou aucun.',
            'materiau.required' => 'Le matériau est obligatoire.',
            'materiau.in' => 'Le matériau doit être plastique ou verre.',
            'sterilise.boolean' => 'Le statut stérilisé doit être vrai ou faux.',
            'actif.boolean' => 'Le statut actif doit être vrai ou faux.',
            'types.array' => 'Les types de prélèvement doivent être un tableau.',
            'types.*.integer' => 'Chaque type de prélèvement doit être un nombre.',
            'types.*.exists' => 'Un ou plusieurs types de prélèvement sélectionnés n\'existent pas.'
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'sterilise' => $this->boolean('sterilise', false),
            'actif' => $this->boolean('actif', true),
        ]);
    }
}