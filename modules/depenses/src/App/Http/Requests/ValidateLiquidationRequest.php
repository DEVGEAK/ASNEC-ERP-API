<?php

namespace Asnec\Depenses\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ValidateLiquidationRequest extends FormRequest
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
            'date_validation' => 'required|date',
            'montant_valide' => 'required|numeric|min:0',
            'pieces_justificatives' => 'required|array',
            'pieces_justificatives.*' => 'required|string|exists:pieces_justificatives,id',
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
            'motif.required' => 'Le motif de validation est requis',
            'motif.max' => 'Le motif ne doit pas dépasser 255 caractères',
            'commentaire.max' => 'Le commentaire ne doit pas dépasser 1000 caractères',
            'date_validation.required' => 'La date de validation est requise',
            'date_validation.date' => 'La date de validation doit être une date valide',
            'montant_valide.required' => 'Le montant validé est requis',
            'montant_valide.numeric' => 'Le montant validé doit être un nombre',
            'montant_valide.min' => 'Le montant validé doit être supérieur à 0',
            'pieces_justificatives.required' => 'Les pièces justificatives sont requises',
            'pieces_justificatives.array' => 'Les pièces justificatives doivent être un tableau',
            'pieces_justificatives.*.required' => 'Chaque pièce justificative est requise',
            'pieces_justificatives.*.exists' => 'Une ou plusieurs pièces justificatives n\'existent pas',
        ];
    }
} 