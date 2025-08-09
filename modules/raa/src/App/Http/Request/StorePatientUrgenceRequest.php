<?php

namespace Asnec\Raa\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StorePatientUrgenceRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'urgence' => ['required', 'boolean', 'in:1,true'],
            'urgence_date_arrivee' => ['required'],
            'urgence_circonstance' => ['required', 'string', 'max:255'],
            'sexe' => ['required', 'string', 'max:15'],
            // Les autres champs sont optionnels ou factices
            'telephone' => ['nullable', 'string', 'max:20'],
            'date_naissance' => ['nullable', 'date'],
        ];
    }

    public function messages()
    {
        return [
            'urgence.required' => 'Le champ urgence est obligatoire.',
            'urgence.in' => 'Le champ urgence doit être à true.',
            'urgence_date_arrivee.required' => 'La date d\'arrivée en urgence est obligatoire.',
            'urgence_circonstance.required' => 'La circonstance de l\'urgence est obligatoire.',
            'sexe.required' => 'Le sexe est obligatoire.',
        ];
    }
} 