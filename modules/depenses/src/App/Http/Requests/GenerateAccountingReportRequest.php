<?php

namespace Asnec\Depenses\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GenerateAccountingReportRequest extends FormRequest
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
            'date_rapport' => 'required|date',
            'type_rapport' => 'required|string|in:journal,balance,resultat,bilan',
            'periode_debut' => 'required|date',
            'periode_fin' => 'required|date|after_or_equal:periode_debut',
            'exercice_comptable' => 'required|string|max:4',
            'format_rapport' => 'required|string|in:pdf,excel',
            'comptes' => 'nullable|array',
            'comptes.*' => 'string|max:20',
            'inclure_mouvements' => 'boolean',
            'inclure_soldes' => 'boolean',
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
            'motif.required' => 'Le motif du rapport est requis',
            'motif.max' => 'Le motif ne doit pas dépasser 255 caractères',
            'commentaire.max' => 'Le commentaire ne doit pas dépasser 1000 caractères',
            'date_rapport.required' => 'La date du rapport est requise',
            'date_rapport.date' => 'La date du rapport doit être une date valide',
            'type_rapport.required' => 'Le type de rapport est requis',
            'type_rapport.in' => 'Le type de rapport doit être journal, balance, résultat ou bilan',
            'periode_debut.required' => 'La date de début de période est requise',
            'periode_debut.date' => 'La date de début de période doit être une date valide',
            'periode_fin.required' => 'La date de fin de période est requise',
            'periode_fin.date' => 'La date de fin de période doit être une date valide',
            'periode_fin.after_or_equal' => 'La date de fin de période doit être postérieure ou égale à la date de début',
            'exercice_comptable.required' => 'L\'exercice comptable est requis',
            'exercice_comptable.max' => 'L\'exercice comptable ne doit pas dépasser 4 caractères',
            'format_rapport.required' => 'Le format du rapport est requis',
            'format_rapport.in' => 'Le format du rapport doit être PDF ou Excel',
            'comptes.array' => 'Les comptes doivent être un tableau',
            'comptes.*.max' => 'Chaque compte ne doit pas dépasser 20 caractères',
            'inclure_mouvements.boolean' => 'L\'option d\'inclusion des mouvements doit être un booléen',
            'inclure_soldes.boolean' => 'L\'option d\'inclusion des soldes doit être un booléen',
        ];
    }
} 