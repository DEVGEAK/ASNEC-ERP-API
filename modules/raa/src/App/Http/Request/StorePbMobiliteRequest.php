<?php

namespace Asnec\Raa\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StorePbMobiliteRequest extends FormRequest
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
            'type_mobilite' => ['required', 'in:marche,équilibre,transfert'],
            'severite' => ['required', 'in:léger,modéré,sévère'],
            'aide_technique' => ['nullable', 'in:canne,fauteuil roulant'],
            'date_diagnostic' => ['nullable', 'date'],
            'impact_quotidien' => ['nullable', 'string'],
            'commentaire' => ['nullable', 'string'],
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

            'type_mobilite.required' => 'Le type de mobilité est obligatoire.',
            'type_mobilite.in' => 'Le type de mobilité doit être "marche", "équilibre" ou "transfert".',

            'severite.required' => 'Le niveau de sévérité est obligatoire.',
            'severite.in' => 'Le niveau de sévérité doit être "léger", "modéré" ou "sévère".',

            'aide_technique.in' => 'L\'aide technique doit être "canne" ou "fauteuil roulant".',

            'date_diagnostic.date' => 'La date du diagnostic doit être une date valide.',

            'impact_quotidien.string' => 'L\'impact quotidien doit être une chaîne de caractères.',

            'commentaire.string' => 'Le commentaire doit être une chaîne de caractères.',
        ];
    }
}
