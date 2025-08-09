<?php

namespace Asnec\Depenses\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ApproveEngagementRequest extends FormRequest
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
            'date_approbation' => 'required|date',
            'montant_approve' => 'required|numeric|min:0',
            'numero_approbation' => 'required|string|max:50',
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
            'motif.required' => 'Le motif d\'approbation est requis',
            'motif.max' => 'Le motif ne doit pas dépasser 255 caractères',
            'commentaire.max' => 'Le commentaire ne doit pas dépasser 1000 caractères',
            'date_approbation.required' => 'La date d\'approbation est requise',
            'date_approbation.date' => 'La date d\'approbation doit être une date valide',
            'montant_approve.required' => 'Le montant approuvé est requis',
            'montant_approve.numeric' => 'Le montant approuvé doit être un nombre',
            'montant_approve.min' => 'Le montant approuvé doit être supérieur à 0',
            'numero_approbation.required' => 'Le numéro d\'approbation est requis',
            'numero_approbation.max' => 'Le numéro d\'approbation ne doit pas dépasser 50 caractères',
        ];
    }
} 