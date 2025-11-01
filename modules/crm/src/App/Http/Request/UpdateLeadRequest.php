<?php

namespace Asnec\Crm\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLeadRequest extends FormRequest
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
        $leadId = $this->route('id');
        
        return [
            'nom_complet' => 'nullable|string|max:255',
            'entreprise' => 'nullable|string|max:255',
            'email' => 'required|email|unique:leads,email,' . $leadId,
            'telephone' => 'nullable|string|max:20',
            'fonction' => 'nullable|string|max:255',
            'source_leads_id' => 'nullable|exists:source_leads,id',
            'secteur_activite_id' => 'nullable|exists:secteur_activites_tiers,id',
            'type' => ['nullable', Rule::in(['Particulier', 'Entreprise', 'Organisation'])],
            'taille' => 'nullable|in:TPE,PME,ETI,GE',
            'interet' => ['nullable', Rule::in(['FAIBLE', 'MOYEN', 'ELEVE'])],
            'etat_lead' => ['nullable', Rule::in(['NOUVEAU', 'QUALIFIE', 'PROPOSITION', 'GAGNE', 'PERDU', 'STANDBY'])],
            'score' => 'nullable|integer|min:0',
            'budget_estimatif' => 'nullable|numeric|min:0',
            'note_interne' => 'nullable|string',
            'date_derniere_interaction' => 'nullable|date',
            'agent_ids' => 'nullable|array',
            'agent_ids.*' => 'exists:agents,id',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'nom_complet.string' => 'Le nom complet doit être une chaîne de caractères.',
            'email.required' => 'L\'email est obligatoire.',
            'email.email' => 'L\'email doit être une adresse email valide.',
            'email.unique' => 'Cet email est déjà utilisé.',
            'type.in' => 'Le type doit être Particulier, Entreprise ou Organisation.',
            'interet.in' => 'L\'intérêt doit être FAIBLE, MOYEN ou ELEVE.',
            'etat_lead.in' => 'L\'état doit être NOUVEAU, QUALIFIE, PROPOSITION, GAGNE, PERDU ou STANDBY.',
            'taille.in' => 'La taille doit être TPE, PME, ETI ou GE.',
            'score.integer' => 'Le score doit être un nombre entier.',
            'score.min' => 'Le score doit être au minimum 0.',
            'agent_ids.array' => 'Les agents doivent être un tableau.',
            'agent_ids.*.exists' => 'Un ou plusieurs agents n\'existent pas.',
        ];
    }
}

