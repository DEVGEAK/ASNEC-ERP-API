<?php

namespace Asnec\Comptabilite\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateModesReglementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'sometimes|required|string|max:255',
            'type' => 'sometimes|required|string|max:255',
            'delai_encaissement' => 'nullable|integer|min:0',
            'frais_fixe' => 'nullable|numeric|min:0',
            'frais_commission' => 'nullable|numeric|min:0|max:1',
            'status' => 'sometimes|required|in:actif,inactif',
            'journal_id' => 'nullable|integer|exists:journaux_comptables,id',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Le nom du mode de règlement est requis.',
            'name.string' => 'Le nom du mode de règlement doit être une chaîne de caractères.',
            'name.max' => 'Le nom du mode de règlement ne peut pas dépasser 255 caractères.',
            'type.required' => 'Le type est requis.',
            'type.string' => 'Le type doit être une chaîne de caractères.',
            'type.max' => 'Le type ne peut pas dépasser 255 caractères.',
            'delai_encaissement.integer' => 'Le délai d\'encaissement doit être un nombre entier.',
            'delai_encaissement.min' => 'Le délai d\'encaissement ne peut pas être négatif.',
            'frais_fixe.numeric' => 'Les frais fixes doivent être un nombre.',
            'frais_fixe.min' => 'Les frais fixes ne peuvent pas être négatifs.',
            'frais_commission.numeric' => 'La commission doit être un nombre.',
            'frais_commission.min' => 'La commission ne peut pas être négative.',
            'frais_commission.max' => 'La commission ne peut pas dépasser 100%.',
            'status.required' => 'Le statut est requis.',
            'status.in' => 'Le statut doit être soit actif soit inactif.',
            'journal_id.integer' => 'L\'ID du journal doit être un nombre entier.',
            'journal_id.exists' => 'Le journal sélectionné n\'existe pas.',
        ];
    }
}

