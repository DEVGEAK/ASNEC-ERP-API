<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEquipementRequest extends FormRequest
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
     */
    public function rules(): array
    {
        $equipementId = $this->route('equipement') ?? $this->route('id');

        return [
            'code_equipement' => [
                'required',
                'string',
                'max:50',
                Rule::unique('equipements', 'code_equipement')->ignore($equipementId, 'id_equipement')
            ],
            'libelle' => 'required|string|max:255',
            'marque' => 'nullable|string|max:100',
            'modele' => 'nullable|string|max:100',
            'numero_serie' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('equipements', 'numero_serie')->ignore($equipementId, 'id_equipement')
            ],
            'type_equipement_id' => 'required|integer|exists:type_equipements,id_type_equipement',
            'statut' => ['required', Rule::in(['fonctionnel', 'maintenance', 'hors_service', 'en_panne', 'en_test'])],
            'date_installation' => 'nullable|date',
            'date_derniere_maintenance' => 'nullable|date',
            'date_prochaine_maintenance' => 'nullable|date',
            'localisation' => 'nullable|string|max:255',
            'actif' => 'boolean',
            'methodes' => 'nullable|array',
            'methodes.*' => 'integer|exists:methode_analyses,id_methode'
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'code_equipement.required' => 'Le code équipement est obligatoire.',
            'code_equipement.unique' => 'Ce code équipement existe déjà.',
            'code_equipement.max' => 'Le code équipement ne doit pas dépasser 50 caractères.',
            'libelle.required' => 'Le libellé est obligatoire.',
            'libelle.max' => 'Le libellé ne doit pas dépasser 255 caractères.',
            'marque.max' => 'La marque ne doit pas dépasser 100 caractères.',
            'modele.max' => 'Le modèle ne doit pas dépasser 100 caractères.',
            'numero_serie.unique' => 'Ce numéro de série existe déjà.',
            'numero_serie.max' => 'Le numéro de série ne doit pas dépasser 100 caractères.',
            'type_equipement_id.required' => 'Le type d\'équipement est obligatoire.',
            'type_equipement_id.exists' => 'Le type d\'équipement sélectionné n\'existe pas.',
            'statut.required' => 'Le statut est obligatoire.',
            'statut.in' => 'Le statut doit être fonctionnel, maintenance, hors_service, en_panne ou en_test.',
            'date_installation.date' => 'La date d\'installation doit être une date valide.',
            'date_derniere_maintenance.date' => 'La date de dernière maintenance doit être une date valide.',
            'date_prochaine_maintenance.date' => 'La date de prochaine maintenance doit être une date valide.',
            'localisation.max' => 'La localisation ne doit pas dépasser 255 caractères.',
            'actif.boolean' => 'Le statut actif doit être vrai ou faux.',
            'methodes.array' => 'Les méthodes d\'analyse doivent être un tableau.',
            'methodes.*.integer' => 'Chaque méthode d\'analyse doit être un nombre.',
            'methodes.*.exists' => 'Une ou plusieurs méthodes d\'analyse sélectionnées n\'existent pas.'
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'actif' => $this->boolean('actif', true),
            'statut' => $this->input('statut', 'fonctionnel'),
        ]);
    }
}
