<?php

namespace Asnec\Comptabilite\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateConditionsReglementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'sometimes|required|string|max:255',
            'nombre_jours' => 'nullable|integer|min:0',
            'fin_mois' => 'nullable|boolean',
            'status' => 'sometimes|required|in:actif,inactif',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Le nom de la condition de règlement est requis.',
            'name.string' => 'Le nom de la condition de règlement doit être une chaîne de caractères.',
            'name.max' => 'Le nom de la condition de règlement ne peut pas dépasser 255 caractères.',
            'nombre_jours.integer' => 'Le nombre de jours doit être un nombre entier.',
            'nombre_jours.min' => 'Le nombre de jours ne peut pas être négatif.',
            'fin_mois.boolean' => 'Le champ fin de mois doit être vrai ou faux.',
            'status.required' => 'Le statut est requis.',
            'status.in' => 'Le statut doit être soit actif soit inactif.',
        ];
    }
}

