<?php

namespace Asnec\Raa\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StoreAssuranceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Modifiez selon votre logique d'autorisation
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'name' => 'nullable|string|max:255',
            'numero_assurance' => 'nullable|string|max:255|unique:assurances,numero_assurance',
            'assureur_id' => 'nullable|exists:departments,id',
            'taux' => 'nullable|regex:/^\d+(\.\d{1,2})?$/|min:0|max:100',
            'is_active' => 'nullable',
            'taux_globale' => 'nullable|boolean',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'name' => 'Nom de l\'assurance',
            'numero_assurance' => 'Numéro d\'assurance',
            'assureur_id' => 'Assureur',
            'taux' => 'Taux de couverture',
            'is_active' => 'Statut actif',
            'taux_globale' => 'Taux global',
        ];
    }
}
