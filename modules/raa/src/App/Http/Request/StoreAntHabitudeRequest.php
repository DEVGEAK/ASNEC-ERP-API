<?php

namespace Asnec\Raa\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StoreAntHabitudeRequest extends FormRequest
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
            'informations_sanitaire_id' => 'nullable|exists:informations_sanitaires,id',
            'prestation_id' => 'nullable|exists:prestations,id',
            'date_debut' => 'nullable|date',
            'date_fin' => 'nullable|date|after_or_equal:date_debut',
            'type_habitude' => 'nullable|in:tabagisme,activité physique,alimentation',
            'description' => 'required|string',
            'frequence' => 'nullable|in:quotidien,occasionnel',
            'date_evaluation' => 'nullable|date',
            'impact_sante' => 'nullable|in:postitif,négatif,neutre',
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
            'informations_sanitaire_id.exists' => 'L\'ID des informations sanitaires spécifié est invalide.',
            'prestation_id.exists' => 'L\'ID de la prestation spécifié est invalide.',
            'date_debut.date' => 'La date de début doit être une date valide.',
            'date_fin.date' => 'La date de fin doit être une date valide.',
            'date_fin.after_or_equal' => 'La date de fin doit être postérieure ou égale à la date de début.',
            'type_habitude.in' => 'Le type d\'habitude doit être l\'un des suivants : tabagisme, activité physique, alimentation.',
            'description.required' => 'La description est obligatoire.',
            'description.string' => 'La description doit être une chaîne de caractères.',
            'frequence.in' => 'La fréquence doit être l\'une des suivantes : quotidien, occasionnel.',
            'date_evaluation.date' => 'La date d\'évaluation doit être une date valide.',
            'impact_sante.in' => 'L\'impact sur la santé doit être l\'un des suivants : postitif, négatif, neutre.',
        ];
    }
}
