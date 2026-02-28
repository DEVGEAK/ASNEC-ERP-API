<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAgentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $agentId = $this->route('id');

        return [
            'nom' => ['required', 'string', 'max:255'],
            'prenom' => ['required', 'string', 'max:255'],
            'sexe' => ['required', 'in:M,F'],
            'date_naissance' => ['required', 'date'],
            'lieu_naissance' => ['nullable', 'string', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'type_piece_identite' => ['nullable', 'string', 'max:50'],
            'numero_piece_identite' => ['nullable', 'string', 'max:50'],
            'groupe_sanguin' => ['nullable', 'string', 'max:10'],
            'matricule' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('agents', 'matricule')->ignore($agentId),
            ],
            'fonction' => ['nullable', 'string', 'max:255'],
            'date_embauche' => ['nullable', 'date'],
            'date_fin_embauche' => ['nullable', 'date', 'after:date_embauche'],
            'email_professionnel' => ['nullable', 'email'],
            'agents_status' => ['nullable', 'in:Actif,En congÃ©,RetraitÃ©'],
            'type_contrat' => ['nullable', 'in:CDI,CDD,Stage,Apprentissage,Interim'],
            'horaire_travail' => ['nullable', 'in:Temps plein,Temps partiel'],
        ];
    }
}
