<?php

namespace Asnec\Raa\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssurancePatientRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $assuranceId = $this->route('id');

        return [
            'type_patient.type' => 'required|in:standard,abonné,assuré',
            'type_patient.date_debut' => 'required|date',
            'type_patient.date_fin' => 'nullable|date|after_or_equal:type_patient.date_debut',
            'type_patient.patient_id' => 'nullable|exists:patients,id',

            'patient_assurance.patient_id' => 'nullable|exists:patients,id',

            'assurance.name' => 'required|string|max:255',
            'assurance.numero_assurance' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('assurances', 'numero_assurance')->ignore($assuranceId)->whereNull('deleted_at'),
            ],
            'assurance.assureur_id' => 'required|exists:departments,id',
            'assurance.taux' => 'nullable|regex:/^\d+(\.\d{1,2})?$/|min:0|max:100',
            'assurance.is_active' => 'required|boolean',
            'assurance.taux_globale' => 'required|boolean',

            'assurance_prestation.*.prestation_id' => 'nullable|exists:prestations,id',
            'assurance_prestation.*.taux' => 'nullable|regex:/^\d+(\.\d{1,2})?$/|min:0|max:100',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'type_patient.type.required' => 'Le champ "type" est obligatoire.',
            'type_patient.type.in' => 'Le type doit être "standard", "abonné" ou "assuré".',
            'type_patient.date_debut.required' => 'La date de début est obligatoire.',
            'type_patient.date_debut.date' => 'La date de début doit être une date valide.',
            'type_patient.date_fin.after_or_equal' => 'La date de fin doit être après ou égale à la date de début.',
            'type_patient.patient_id.exists' => 'Le patient spécifié est invalide.',

            'assurance.name.required' => 'Le nom de l\'assurance est obligatoire.',
            'assurance.name.string' => 'Le nom de l\'assurance doit être une chaîne de caractères.',
            'assurance.name.max' => 'Le nom de l\'assurance ne doit pas dépasser 255 caractères.',
            'assurance.numero_assurance.string' => 'Le numéro d\'assurance doit être une chaîne de caractères.',
            'assurance.numero_assurance.max' => 'Le numéro d\'assurance ne doit pas dépasser 255 caractères.',
            'assurance.numero_assurance.unique' => 'Le numéro d\'assurance spécifié est déjà utilisé.',
            'assurance.assureur_id.required' => 'L\'assureur est obligatoire.',
            'assurance.assureur_id.exists' => 'L\'assureur spécifié est invalide.',
            'assurance.taux.regex' => 'Le taux doit être un nombre décimal avec au plus deux chiffres après la virgule.',
            'assurance.taux.min' => 'Le taux doit être au moins 0.',
            'assurance.taux.max' => 'Le taux ne peut pas dépasser 100.',
            'assurance.is_active.required' => 'Le statut actif de l\'assurance est obligatoire.',
            'assurance.is_active.boolean' => 'Le statut actif doit être vrai ou faux.',
            'assurance.taux_globale.required' => 'Le champ taux globale est obligatoire.',
            'assurance.taux_globale.boolean' => 'Le champ taux globale doit être vrai ou faux.',

            'assurance_prestation.*.prestation_id.exists' => 'La prestation spécifiée est invalide.',
            'assurance_prestation.*.taux.regex' => 'Le taux doit être un nombre décimal avec au plus deux chiffres après la virgule.',
            'assurance_prestation.*.taux.min' => 'Le taux doit être au moins 0.',
            'assurance_prestation.*.taux.max' => 'Le taux ne peut pas dépasser 100.',

            'patient_assurance.patient_id.exists' => 'Le patient spécifié est invalide.',
        ];
    }
}
