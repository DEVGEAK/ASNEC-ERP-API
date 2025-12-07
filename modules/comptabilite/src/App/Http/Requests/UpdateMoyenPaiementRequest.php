<?php

namespace Asnec\Comptabilite\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMoyenPaiementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'sometimes|required|in:actif,inactif',
            'journal_id' => 'nullable|integer|exists:journaux_comptables,id',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Le nom du moyen de paiement est requis.',
            'name.string' => 'Le nom du moyen de paiement doit être une chaîne de caractères.',
            'name.max' => 'Le nom du moyen de paiement ne peut pas dépasser 255 caractères.',
            'description.string' => 'La description doit être une chaîne de caractères.',
            'status.required' => 'Le statut est requis.',
            'status.in' => 'Le statut doit être soit actif soit inactif.',
            'journal_id.integer' => 'L\'identifiant du journal doit être un nombre entier.',
            'journal_id.exists' => 'Le journal sélectionné n\'existe pas.',
        ];
    }
}

