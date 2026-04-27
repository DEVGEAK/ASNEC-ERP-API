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
     * Prepare the data for validation.
     */
    protected function prepareForValidation()
    {
        // Normaliser la valeur "taille" : convertir les chaînes vides en null et gérer l'espace dans "101 +"
        if ($this->has('taille')) {
            $taille = trim($this->input('taille'));
            
            // Si vide ou null, convertir en null
            if (empty($taille) || $taille === '' || $taille === 'null' || $taille === null) {
                $this->merge(['taille' => null]);
            } 
            // Normaliser "101+" ou "101 +" (avec ou sans espace, avec ou sans trim)
            elseif (in_array($taille, ['101+', '101 +', '101+ ']) || preg_match('/^101\s*\+?\s*$/', $taille)) {
                $this->merge(['taille' => '101 +']);
            }
            // Vérifier que la valeur est valide, sinon mettre null
            elseif (!in_array($taille, ['1-5', '6-10', '11-20', '20-50', '51-100', '101 +'])) {
                // Si c'est une ancienne valeur (TPE, PME, etc.), mettre null
                if (in_array($taille, ['TPE', 'PME', 'ETI', 'GE'])) {
                    $this->merge(['taille' => null]);
                }
            }
        }
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $leadId = $this->route('id');
        
        // Permettre une mise à jour partielle : l'email est requis seulement si présent dans la requête
        // Si seulement equipe_id est fourni, l'email n'est pas requis
        $emailRule = $this->has('email') 
            ? 'required|email|unique:leads,email,' . $leadId
            : 'nullable|email|unique:leads,email,' . $leadId;
        
        return [
            'nom_complet' => 'nullable|string|max:255',
            'entreprise' => 'nullable|string|max:255',
            'email' => $emailRule,
            'telephone' => 'nullable|string|max:20',
            'fonction' => 'nullable|string|max:255',
            'source_leads_id' => 'nullable|exists:source_leads,id',
            'secteur_activite_id' => 'nullable|exists:secteur_activites_tiers,id',
            'type' => ['nullable', Rule::in(['Particulier', 'Entreprise', 'Organisation'])],
            'taille' => ['nullable', Rule::in(['1-5', '6-10', '11-20', '20-50', '51-100', '101 +'])],
            'interet' => ['nullable', Rule::in(['FAIBLE', 'MOYEN', 'ELEVE'])],
            'etat_lead' => ['nullable', Rule::in(['NOUVEAU', 'QUALIFIE', 'PROPOSITION', 'GAGNE', 'PERDU', 'STANDBY'])],
            'raison_perte_id' => 'nullable|exists:raison_perte,id',
            'score' => 'nullable|integer|min:0',
            'budget_estimatif' => 'nullable|numeric|min:0',
            'note_interne' => 'nullable|string',
            'date_derniere_interaction' => 'nullable|date',
            'agent_ids' => 'nullable|array',
            'agent_ids.*' => 'exists:agents,id',
            'equipe_id' => 'nullable|exists:crm_equipes,id',
            'ville_id' => 'nullable|exists:villes,id',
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
            'taille.in' => 'La taille doit être 1-5, 6-10, 11-20, 20-50, 51-100 ou 101 +.',
            'score.integer' => 'Le score doit être un nombre entier.',
            'score.min' => 'Le score doit être au minimum 0.',
            'agent_ids.array' => 'Les agents doivent être un tableau.',
            'agent_ids.*.exists' => 'Un ou plusieurs agents n\'existent pas.',
        ];
    }
}

