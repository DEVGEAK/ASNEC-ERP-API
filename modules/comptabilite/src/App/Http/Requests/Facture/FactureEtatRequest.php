<?php

namespace Asnec\Comptabilite\App\Http\Requests\Facture;

use Illuminate\Foundation\Http\FormRequest;

class FactureEtatRequest extends FormRequest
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
        $action = $this->route()->getActionMethod();

        // Règles spécifiques selon l'action
        if ($action === 'validateExterne') {
            return [
                'etat' => 'required|in:valide_par_client,refuse',
            ];
        }

        if ($action === 'annuler') {
            return [
                'raison' => 'nullable|string|max:500',
            ];
        }

        // Pour validateInterne et archiver, pas de règles spécifiques
        return [];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'etat.required' => 'L\'état de validation externe est obligatoire',
            'etat.in' => 'L\'état doit être "valide_par_client" ou "refuse"',
            'raison.max' => 'La raison ne doit pas dépasser 500 caractères',
        ];
    }
}

