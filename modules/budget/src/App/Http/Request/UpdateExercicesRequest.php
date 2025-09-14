<?php

namespace Asnec\Budget\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class UpdateExercicesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'sometimes|required|string|max:255',
            'date_debut' => 'sometimes|required|date',
            'date_fin' => 'sometimes|required|date|after:date_debut',
            'statut' => 'sometimes|required|in:OUVERT,CLOTURE',
            'solde_ouverture' => 'nullable|numeric|min:0',
            'devise' => 'sometimes|required|string|size:3',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Le nom de l\'exercice est requis.',
            'name.string' => 'Le nom de l\'exercice doit être une chaîne de caractères.',
            'name.max' => 'Le nom de l\'exercice ne peut pas dépasser 255 caractères.',
            'date_debut.required' => 'La date de début est requise.',
            'date_debut.date' => 'La date de début doit être une date valide.',
            'date_fin.required' => 'La date de fin est requise.',
            'date_fin.date' => 'La date de fin doit être une date valide.',
            'date_fin.after' => 'La date de fin doit être postérieure à la date de début.',
            'statut.required' => 'Le statut est requis.',
            'statut.in' => 'Le statut doit être soit OUVERT soit CLOTURE.',
            'solde_ouverture.numeric' => 'Le solde d\'ouverture doit être un nombre.',
            'solde_ouverture.min' => 'Le solde d\'ouverture ne peut pas être négatif.',
            'devise.required' => 'La devise est requise.',
            'devise.string' => 'La devise doit être une chaîne de caractères.',
            'devise.size' => 'La devise doit contenir exactement 3 caractères.',
        ];
    }
}