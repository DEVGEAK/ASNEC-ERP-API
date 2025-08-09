<?php

namespace Asnec\Depenses\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GeneratePaymentOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Vous pouvez ajouter votre logique d'autorisation ici
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'motif' => 'required|string|max:255',
            'commentaire' => 'nullable|string|max:1000',
            'date_ordre' => 'required|date',
            'montant_ordre' => 'required|numeric|min:0',
            'beneficiaire' => 'required|string|max:255',
            'numero_ordre' => 'required|string|max:50',
            'type_ordre' => 'required|string|in:engagement,liquidation',
            'exercice_budgetaire' => 'required|string|max:4',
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
            'motif.required' => 'Le motif de l\'ordre de paiement est requis',
            'motif.max' => 'Le motif ne doit pas dépasser 255 caractères',
            'commentaire.max' => 'Le commentaire ne doit pas dépasser 1000 caractères',
            'date_ordre.required' => 'La date de l\'ordre est requise',
            'date_ordre.date' => 'La date de l\'ordre doit être une date valide',
            'montant_ordre.required' => 'Le montant de l\'ordre est requis',
            'montant_ordre.numeric' => 'Le montant de l\'ordre doit être un nombre',
            'montant_ordre.min' => 'Le montant de l\'ordre doit être supérieur à 0',
            'beneficiaire.required' => 'Le bénéficiaire est requis',
            'beneficiaire.max' => 'Le nom du bénéficiaire ne doit pas dépasser 255 caractères',
            'numero_ordre.required' => 'Le numéro de l\'ordre est requis',
            'numero_ordre.max' => 'Le numéro de l\'ordre ne doit pas dépasser 50 caractères',
            'type_ordre.required' => 'Le type d\'ordre est requis',
            'type_ordre.in' => 'Le type d\'ordre doit être engagement ou liquidation',
            'exercice_budgetaire.required' => 'L\'exercice budgétaire est requis',
            'exercice_budgetaire.max' => 'L\'exercice budgétaire ne doit pas dépasser 4 caractères',
        ];
    }
} 