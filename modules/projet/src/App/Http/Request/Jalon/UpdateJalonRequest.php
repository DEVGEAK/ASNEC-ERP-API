<?php

namespace Asnec\Projet\App\Http\Request\Jalon;

use Illuminate\Foundation\Http\FormRequest;

class UpdateJalonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phase_id'      => 'nullable|integer|exists:phases,id',
            'nom'           => 'sometimes|required|string|max:255',
            'description'   => 'nullable|string',
            'date_cible'    => 'sometimes|required|date',
            'date_atteinte' => 'nullable|date',
            'statut'        => 'nullable|string|in:en_attente,atteint,manque',
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required'        => 'Le nom du jalon est obligatoire.',
            'date_cible.required' => 'La date cible est obligatoire.',
            'statut.in'           => 'Le statut doit être : en_attente, atteint ou manque.',
        ];
    }
}
