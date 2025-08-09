<?php

namespace Asnec\Raa\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StorePbSensorielRequest extends FormRequest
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
            'informations_sanitaire_id' => ['nullable', 'exists:informations_sanitaires,id'],
            'type_sensoriel' => ['required', 'in:visuel,auditif,tactile'],
            'severite' => ['required', 'in:léger,modéré,sévère'],
            'appareillage' => ['nullable', 'in:lunettes,prothèse auditive'],
            'date_diagnostic' => ['nullable', 'date'],
            'impact_quotidien' => ['nullable', 'string'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'informations_sanitaire_id.exists' => 'L\'information sanitaire sélectionnée est invalide.',

            'type_sensoriel.required' => 'Le type sensoriel est obligatoire.',
            'type_sensoriel.in' => 'Le type sensoriel doit être "visuel", "auditif" ou "tactile".',

            'severite.required' => 'Le niveau de sévérité est obligatoire.',
            'severite.in' => 'Le niveau de sévérité doit être "léger", "modéré" ou "sévère".',

            'appareillage.in' => 'L\'appareillage doit être "lunettes" ou "prothèse auditive".',

            'date_diagnostic.date' => 'La date du diagnostic doit être une date valide.',

            'impact_quotidien.string' => 'L\'impact quotidien doit être une chaîne de caractères.',
        ];
    }
}
