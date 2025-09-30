<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StoreCategorieExamenRequest extends FormRequest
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
            'code' => 'required|string|max:20|unique:categorie_examens,code',
            'libelle' => 'required|string|max:255',
            'department_id' => 'required|integer|exists:departments,id',
            'status' => 'nullable|boolean',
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

            'department_id.required' => 'Le département est obligatoire',
            'department_id.integer' => 'L\'ID du département doit être un nombre entier',
            'department_id.exists' => 'Le département sélectionné n\'existe pas',

            'status.boolean' => 'Le statut doit être vrai ou faux',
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
            'department_id' => 'département',
            'status' => 'statut',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Définir des valeurs par défaut
        $defaults = [];

        if (!$this->has('status')) {
            $defaults['status'] = true;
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
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            // Vérification supplémentaire de l'unicité du code avec le département
            if ($this->has('code') && $this->has('department_id')) {
                $exists = \Asnec\Referentiels\App\Models\CategorieExamen::where([
                    'code' => $this->code,
                    'department_id' => $this->department_id
                ])->exists();

                if ($exists) {
                    $validator->errors()->add(
                        'code',
                        'Ce code existe déjà pour ce département.'
                    );
                }
            }
        });
    }
}