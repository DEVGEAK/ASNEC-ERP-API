<?php

namespace Asnec\Comptabilite\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStatutJuridiqueRequest extends FormRequest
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
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'code' => [
                'nullable',
                'string',
                'max:10',
                Rule::unique('statuts_juridiques', 'code')->ignore($id)
            ],
            'libelle' => 'required|string|max:255',
            'description' => 'nullable|string',
            'actif' => 'nullable|boolean',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.unique' => 'Ce code existe déjà',
            'code.max' => 'Le code ne doit pas dépasser 10 caractères',
            'libelle.required' => 'Le libellé est obligatoire',
            'libelle.max' => 'Le libellé ne doit pas dépasser 255 caractères',
        ];
    }
}

