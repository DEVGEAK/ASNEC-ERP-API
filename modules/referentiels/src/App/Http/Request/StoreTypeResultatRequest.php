<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StoreTypeResultatRequest extends FormRequest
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
            'code' => 'required|string|max:20|unique:types_resultats,code',
            'libelle' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'actif' => 'nullable|boolean',
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Le code est obligatoire',
            'code.string' => 'Le code doit être une chaîne de caractères',
            'code.max' => 'Le code ne doit pas dépasser :max caractères',
            'code.unique' => 'Ce code est déjà utilisé',

            'libelle.required' => 'Le libellé est obligatoire',
            'libelle.string' => 'Le libellé doit être une chaîne de caractères',
            'libelle.max' => 'Le libellé ne doit pas dépasser :max caractères',

            'description.string' => 'La description doit être une chaîne de caractères',
            'description.max' => 'La description ne doit pas dépasser :max caractères',

            'actif.boolean' => 'Le statut doit être vrai ou faux',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => 'code',
            'libelle' => 'libellé',
            'description' => 'description',
            'actif' => 'statut',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Définir des valeurs par défaut
        $defaults = [];

        if (!$this->has('actif')) {
            $defaults['actif'] = true;
        }

        if (!empty($defaults)) {
            $this->merge($defaults);
        }

        // Nettoyer le code (majuscules, espaces supprimés)
        if ($this->has('code')) {
            $this->merge([
                'code' => strtoupper(trim($this->code))
            ]);
        }

        // Nettoyer le libellé
        if ($this->has('libelle')) {
            $this->merge([
                'libelle' => trim($this->libelle)
            ]);
        }

        // Nettoyer la description
        if ($this->has('description')) {
            $this->merge([
                'description' => trim($this->description) ?: null
            ]);
        }
    }
}