<?php

namespace Asnec\Depenses\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProgrammationMandatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'mandat_id' => 'required|exists:mandats,id',
            'date_programmation' => 'required|date|after_or_equal:today',
            'montant' => 'nullable|numeric|min:0',
            'commentaire' => 'nullable|string|max:1000'
        ];

        // Pour la mise à jour, le mandat_id n'est pas requis
        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            unset($rules['mandat_id']);
            $rules['date_programmation'] = 'sometimes|required|date|after_or_equal:today';
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'mandat_id.required' => 'Le mandat est requis',
            'mandat_id.exists' => 'Le mandat sélectionné n\'existe pas',
            'date_programmation.required' => 'La date de programmation est requise',
            'date_programmation.date' => 'La date de programmation doit être une date valide',
            'date_programmation.after_or_equal' => 'La date de programmation doit être égale ou postérieure à aujourd\'hui',
            'montant.numeric' => 'Le montant doit être un nombre',
            'montant.min' => 'Le montant doit être supérieur à 0',
            'commentaire.max' => 'Le commentaire ne doit pas dépasser 1000 caractères'
        ];
    }
} 