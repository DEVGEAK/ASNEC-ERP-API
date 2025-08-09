<?php

namespace Asnec\Depenses\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RecordAccountingEntryRequest extends FormRequest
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
            'date_ecriture' => 'required|date',
            'numero_piece' => 'required|string|max:50',
            'journal' => 'required|string|max:10',
            'lignes' => 'required|array|min:2',
            'lignes.*.compte' => 'required|string|max:20',
            'lignes.*.libelle' => 'required|string|max:255',
            'lignes.*.montant' => 'required|numeric|min:0',
            'lignes.*.sens' => 'required|string|in:debit,credit',
            'exercice_comptable' => 'required|string|max:4',
            'reference_document' => 'required|string|max:50',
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
            'motif.required' => 'Le motif de l\'écriture est requis',
            'motif.max' => 'Le motif ne doit pas dépasser 255 caractères',
            'commentaire.max' => 'Le commentaire ne doit pas dépasser 1000 caractères',
            'date_ecriture.required' => 'La date de l\'écriture est requise',
            'date_ecriture.date' => 'La date de l\'écriture doit être une date valide',
            'numero_piece.required' => 'Le numéro de pièce est requis',
            'numero_piece.max' => 'Le numéro de pièce ne doit pas dépasser 50 caractères',
            'journal.required' => 'Le journal est requis',
            'journal.max' => 'Le journal ne doit pas dépasser 10 caractères',
            'lignes.required' => 'Les lignes d\'écriture sont requises',
            'lignes.array' => 'Les lignes d\'écriture doivent être un tableau',
            'lignes.min' => 'Il doit y avoir au moins 2 lignes d\'écriture',
            'lignes.*.compte.required' => 'Le compte est requis pour chaque ligne',
            'lignes.*.compte.max' => 'Le compte ne doit pas dépasser 20 caractères',
            'lignes.*.libelle.required' => 'Le libellé est requis pour chaque ligne',
            'lignes.*.libelle.max' => 'Le libellé ne doit pas dépasser 255 caractères',
            'lignes.*.montant.required' => 'Le montant est requis pour chaque ligne',
            'lignes.*.montant.numeric' => 'Le montant doit être un nombre',
            'lignes.*.montant.min' => 'Le montant doit être supérieur à 0',
            'lignes.*.sens.required' => 'Le sens est requis pour chaque ligne',
            'lignes.*.sens.in' => 'Le sens doit être débit ou crédit',
            'exercice_comptable.required' => 'L\'exercice comptable est requis',
            'exercice_comptable.max' => 'L\'exercice comptable ne doit pas dépasser 4 caractères',
            'reference_document.required' => 'La référence du document est requise',
            'reference_document.max' => 'La référence du document ne doit pas dépasser 50 caractères',
        ];
    }
} 