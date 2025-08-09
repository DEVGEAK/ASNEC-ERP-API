<?php

namespace Asnec\Depenses\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProcessPaymentRequest extends FormRequest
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
            'date_paiement' => 'required|date',
            'montant_paye' => 'required|numeric|min:0',
            'mode_paiement' => 'required|string|in:virement,cheque,espece',
            'numero_cheque' => 'required_if:mode_paiement,cheque|string|max:50',
            'banque' => 'required_if:mode_paiement,cheque,virement|string|max:100',
            'numero_compte' => 'required_if:mode_paiement,virement|string|max:50',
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
            'motif.required' => 'Le motif du paiement est requis',
            'motif.max' => 'Le motif ne doit pas dépasser 255 caractères',
            'commentaire.max' => 'Le commentaire ne doit pas dépasser 1000 caractères',
            'date_paiement.required' => 'La date de paiement est requise',
            'date_paiement.date' => 'La date de paiement doit être une date valide',
            'montant_paye.required' => 'Le montant payé est requis',
            'montant_paye.numeric' => 'Le montant payé doit être un nombre',
            'montant_paye.min' => 'Le montant payé doit être supérieur à 0',
            'mode_paiement.required' => 'Le mode de paiement est requis',
            'mode_paiement.in' => 'Le mode de paiement doit être virement, chèque ou espèce',
            'numero_cheque.required_if' => 'Le numéro de chèque est requis pour un paiement par chèque',
            'numero_cheque.max' => 'Le numéro de chèque ne doit pas dépasser 50 caractères',
            'banque.required_if' => 'La banque est requise pour un paiement par chèque ou virement',
            'banque.max' => 'Le nom de la banque ne doit pas dépasser 100 caractères',
            'numero_compte.required_if' => 'Le numéro de compte est requis pour un paiement par virement',
            'numero_compte.max' => 'Le numéro de compte ne doit pas dépasser 50 caractères',
        ];
    }
} 