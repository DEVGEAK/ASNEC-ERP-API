<?php

namespace Asnec\Etablissement\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePeriodeRequest extends FormRequest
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
        return [
            'annee_scolaire_id' => ['sometimes', 'required', 'integer', 'exists:annees_scolaires,id'],
            'libelle' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'annee_scolaire_id.required' => 'L\'année scolaire est obligatoire.',
            'annee_scolaire_id.integer' => 'L\'année scolaire doit être un entier.',
            'annee_scolaire_id.exists' => 'L\'année scolaire sélectionnée n\'existe pas.',
            'libelle.required' => 'Le libellé de la période est obligatoire.',
            'libelle.string' => 'Le libellé doit être une chaîne de caractères.',
            'libelle.max' => 'Le libellé ne doit pas dépasser 255 caractères.',
            'description.string' => 'La description doit être une chaîne de caractères.',
            'status.boolean' => 'Le statut doit être un booléen.',
        ];
    }
}

