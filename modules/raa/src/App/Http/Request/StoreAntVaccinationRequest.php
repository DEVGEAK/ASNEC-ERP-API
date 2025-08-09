<?php

namespace Asnec\Raa\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StoreAntVaccinationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'informations_sanitaire_id' => ['nullable', 'integer', 'exists:informations_sanitaires,id'],
            'prestation_id' => ['nullable', 'integer', 'exists:prestations,id'],
            'nom_vaccin' => ['required', 'string', 'max:100'],
            'date_vaccination' => ['required', 'date'],
            'dose' => ['required', 'string', 'max:50'],
            'lot_vaccin' => ['nullable', 'string', 'max:50'],
            'medecin_vaccinateur' => ['nullable', 'string', 'max:100'],
            'lieu_vaccination' => ['nullable', 'string', 'max:100'],
            'reaction_vaccinale' => ['nullable', 'string'],
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'informations_sanitaire_id.integer' => 'L\'ID des informations sanitaires doit être un entier.',
            'informations_sanitaire_id.exists' => 'L\'ID des informations sanitaires spécifié n\'existe pas.',
            'prestation_id.integer' => 'L\'ID de la prestation doit être un entier.',
            'prestation_id.exists' => 'L\'ID de la prestation spécifié n\'existe pas.',
            'created_by.integer' => 'L\'ID de l\'utilisateur qui a créé l\'enregistrement doit être un entier.',
            'created_by.exists' => 'L\'ID de l\'utilisateur qui a créé l\'enregistrement n\'existe pas.',
            'updated_by.integer' => 'L\'ID de l\'utilisateur qui a mis à jour l\'enregistrement doit être un entier.',
            'updated_by.exists' => 'L\'ID de l\'utilisateur qui a mis à jour l\'enregistrement n\'existe pas.',
            'nom_vaccin.required' => 'Le nom du vaccin est obligatoire.',
            'nom_vaccin.string' => 'Le nom du vaccin doit être une chaîne de caractères.',
            'nom_vaccin.max' => 'Le nom du vaccin ne doit pas dépasser :max caractères.',
            'date_vaccination.required' => 'La date de vaccination est obligatoire.',
            'date_vaccination.date' => 'La date de vaccination doit être une date valide.',
            'dose.required' => 'La dose est obligatoire.',
            'dose.string' => 'La dose doit être une chaîne de caractères.',
            'dose.max' => 'La dose ne doit pas dépasser :max caractères.',
            'lot_vaccin.string' => 'Le numéro de lot du vaccin doit être une chaîne de caractères.',
            'lot_vaccin.max' => 'Le numéro de lot du vaccin ne doit pas dépasser :max caractères.',
            'medecin_vaccinateur.string' => 'Le nom du médecin vaccinateur doit être une chaîne de caractères.',
            'medecin_vaccinateur.max' => 'Le nom du médecin vaccinateur ne doit pas dépasser :max caractères.',
            'lieu_vaccination.string' => 'Le lieu de vaccination doit être une chaîne de caractères.',
            'lieu_vaccination.max' => 'Le lieu de vaccination ne doit pas dépasser :max caractères.',
            'reaction_vaccinale.string' => 'La réaction vaccinale doit être une chaîne de caractères.',
        ];
    }
}
