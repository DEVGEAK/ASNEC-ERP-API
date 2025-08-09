<?php

namespace Asnec\Raa\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StoreTypePatientRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Modifiez selon votre logique d'autorisation
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'type_patient.type' => 'nullable|in:standard,abonné,assuré',
            'type_patient.date_debut' => 'nullable|date',
            'type_patient.date_fin' => 'nullable|date|after_or_equal:date_debut',
            'type_patient.patient_id' => 'nullable|exists:patients,id',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'type' => 'Type de patient',
            'date_debut' => 'Date de début',
            'date_fin' => 'Date de fin',
            'patient_id' => 'Patient',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation()
    {
        // Si les données sont soumises avec le préfixe 'type_patient'
        if ($this->has('type_patient')) {
            $typePatient = $this->input('type_patient');
            $this->merge($typePatient);
        }
    }

    /**
     * Get validated data in the format expected by the service.
     */
    public function validated($key = null, $default = null)
    {
        $validated = parent::validated($key, $default);

        // Si les données ont été soumises avec le préfixe 'type_patient'
        if ($this->has('type_patient') && $key === null) {
            return ['type_patient' => $validated];
        }

        return $validated;
    }
}
