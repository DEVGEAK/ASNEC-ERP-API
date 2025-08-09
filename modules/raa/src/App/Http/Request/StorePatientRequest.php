<?php

namespace Asnec\Raa\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;

class StorePatientRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'personne_id' => ['nullable', 'exists:personnes,id', 'unique:patients,personne_id'],
            'profession_id' => ['nullable', 'exists:professions,id'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'telephone' => ['required', 'string', 'max:20'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'religion' => ['nullable', 'in:Autre,Athéisme,Judaïsme,Bouddhisme,Hindouisme,Religions traditionnelles africaines,Islam,Christianisme'],
            'niveau_etudes' => ['nullable', 'in:Primaire,Secondaire,Universitaire,Néant'],
            'telephone2' => ['nullable', 'string', 'max:20'],

            'assure' => ['nullable', 'boolean'],

            'type_patient.type' => ['required_if:assure,true', 'in:standard,abonné,assuré'],
            'type_patient.date_debut' => ['required_if:assure,true', 'date'],
            'type_patient.date_fin' => ['required_if:assure,true', 'date', 'after_or_equal:type_patient.date_debut'],
            'type_patient.patient_id' => ['nullable', 'exists:patients,id'],

            'assurance.name' => ['required_if:assure,true', 'string', 'max:255'],
            'assurance.numero_assurance' => ['required_if:assure,true', 'string', 'max:255', 'unique:assurances,numero_assurance'],
            'assurance.assureur_id' => ['required_if:assure,true', 'exists:departments,id'],
            'assurance.taux' => ['required_if:assure,true', 'regex:/^\\d+(\\.\\d{1,2})?$/', 'min:0', 'max:100'],
            'assurance.is_active' => ['nullable', 'boolean'],
            'assurance.taux_globale' => ['nullable', 'boolean'],

            'assurance_prestation.*.prestation_id' => 'nullable|exists:prestations,id',
            'assurance_prestation.*.taux' => 'nullable|regex:/^\d+(\.\d{1,2})?$/|min:0|max:100',
        ];
    }

    public function messages()
    {
        return [
            'personne_id.exists' => 'La personne sélectionnée n’existe pas.',
            'personne_id.unique' => 'Cette personne est déjà enregistrée comme patient.',
            'profession_id.exists' => 'La profession sélectionnée n’existe pas.',
            'email.email' => 'L’adresse e-mail doit être valide.',
            'email.max' => 'L’adresse e-mail ne doit pas dépasser 255 caractères.',
            'telephone.required' => 'Le numéro de téléphone est obligatoire.',
            'telephone.max' => 'Le numéro de téléphone ne doit pas dépasser 20 caractères.',
            'adresse.max' => 'L’adresse ne doit pas dépasser 255 caractères.',
            'religion.in' => 'La religion sélectionnée est invalide.',
            'niveau_etudes.in' => 'Le niveau d’études sélectionné est invalide.',
            'telephone2.max' => 'Le second numéro de téléphone ne doit pas dépasser 20 caractères.',

            'assure.required' => 'Le champ "assuré" est obligatoire.',
            'assure.boolean' => 'Le champ "assuré" doit être vrai ou faux.',

            'type_patient.type.required_if' => 'Le type de patient est obligatoire si le patient est assuré.',
            'type_patient.type.in' => 'Le type de patient doit être standard, abonné ou assuré.',
            'type_patient.date_debut.required_if' => 'La date de début est obligatoire si le patient est assuré.',
            'type_patient.date_debut.date' => 'La date de début doit être une date valide.',
            'type_patient.date_fin.required_if' => 'La date de fin est obligatoire si le patient est assuré.',
            'type_patient.date_fin.date' => 'La date de fin doit être une date valide.',
            'type_patient.date_fin.after_or_equal' => 'La date de fin doit être postérieure ou égale à la date de début.',
            'type_patient.patient_id.exists' => 'Le patient sélectionné n’existe pas.',

            'assurance.name.required_if' => 'Le nom de l’assurance est obligatoire si le patient est assuré.',
            'assurance.name.max' => 'Le nom de l’assurance ne doit pas dépasser 255 caractères.',
            'assurance.numero_assurance.required_if' => 'Le numéro d’assurance est obligatoire si le patient est assuré.',
            'assurance.numero_assurance.max' => 'Le numéro d’assurance ne doit pas dépasser 255 caractères.',
            'assurance.numero_assurance.unique' => 'Ce numéro d’assurance existe déjà.',
            'assurance.assureur_id.required_if' => 'L’assureur est obligatoire si le patient est assuré.',
            'assurance.assureur_id.exists' => 'L’assureur sélectionné n’existe pas.',
            'assurance.taux.required_if' => 'Le taux d’assurance est obligatoire si le patient est assuré.',
            'assurance.taux.regex' => 'Le taux d’assurance doit être un nombre valide (max 2 décimales).',
            'assurance.taux.min' => 'Le taux d’assurance doit être au moins 0.',
            'assurance.taux.max' => 'Le taux d’assurance ne doit pas dépasser 100.',
            'assurance.is_active.boolean' => 'Le statut actif de l’assurance doit être vrai ou faux.',
            'assurance.taux_globale.boolean' => 'Le taux global de l’assurance doit être vrai ou faux.',

            'assurance_prestation.*.prestation_id.exists' => 'La prestation sélectionnée n’existe pas.',
            'assurance_prestation.*.taux.regex' => 'Le taux de la prestation doit être un nombre valide (max 2 décimales).',
            'assurance_prestation.*.taux.min' => 'Le taux de la prestation doit être au moins 0.',
            'assurance_prestation.*.taux.max' => 'Le taux de la prestation ne doit pas dépasser 100.',
        ];
    }

    public function isAssure()
    {
        return (bool) $this->input('assure', false);
    }

    // In App\Http\Request\StorePatientRequest.php (or your correct namespace)

    public function validatedPatientData()
    {
        $validated = $this->validated();

        // Return only the fields that belong to the patient table
        return [
            'personne_id' => $validated['personne_id'] ?? null,
            'profession_id' => $validated['profession_id'] ?? null,
            'telephone' => $validated['telephone'],
            'email' => $validated['email'] ?? null,
            'adresse' => $validated['adresse'] ?? null,
            'religion' => $validated['religion'] ?? null,
            'niveau_etudes' => $validated['niveau_etudes'] ?? null,
            'telephone2' => $validated['telephone2'] ?? null,
        ];
    }

    public function validatedPatientDataForUpdate()
    {
        $validated = $this->validated();

        // Return only the fields that belong to the patient table, excluding personne_id for updates
        return [
            'profession_id' => $validated['profession_id'] ?? null,
            'telephone' => $validated['telephone'],
            'email' => $validated['email'] ?? null,
            'adresse' => $validated['adresse'] ?? null,
            'religion' => $validated['religion'] ?? null,
            'niveau_etudes' => $validated['niveau_etudes'] ?? null,
            'telephone2' => $validated['telephone2'] ?? null,
        ];
    }
}
