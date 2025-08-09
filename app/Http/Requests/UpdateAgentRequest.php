<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAgentRequest extends FormRequest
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
        $agentId = $this->route('id');

        return [
            'personne_id' => [
                'nullable',
                'exists:personnes,id',
                Rule::unique('agents', 'personne_id')->ignore($agentId),
            ],
            'matricule' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('agents', 'matricule')->ignore($agentId),
            ],
            'email' => [
                'nullable',
                'string',
                'email',
                'max:255',
                Rule::unique('agents', 'email')->ignore($agentId),
            ],
            'telephone' => [
                'required',
                'string',
                'max:20',
                Rule::unique('agents', 'telephone')->ignore($agentId),
            ],
            'adresse' => ['nullable', 'string', 'max:255'],
            'fonction' => ['nullable', 'string', 'max:255'],
            'date_embauche' => ['nullable', 'date'],
            'date_fin_embauche' => ['nullable', 'date'],
            'email_professionnel' => [
                'nullable',
                'string',
                'email',
                'max:255',
                Rule::unique('agents', 'email_professionnel')->ignore($agentId),
            ],
            'agents_status' => ['nullable', 'in:Actif,En congé,Retraité'],
            'type_contrat' => ['nullable', 'in:CDI,CDD,Stage,Apprentissage,Interim'],
            'horaire_travail' => ['nullable', 'in:Temps plein,Temps partiel'],
            'created_by' => ['nullable', 'exists:users,id'],
            'departments' => 'nullable|array',
            'departments.*.id' => 'nullable|exists:departments,id',
            'departments.*.start_date' => 'nullable|date',
            'departments.*.end_date' => 'nullable|date|after_or_equal:departments.*.start_date',
        ];
    }

    public function messages(): array
    {
        return [
            'personne_id.unique' => 'La personne est déjà associé à un autre agent',
            'personne_id.exists' => 'La personne n\'existe pas',
            'matricule.string' => 'Le matricule doit être une chaîne de caractères',
            'matricule.max' => 'Le matricule ne doit pas dépasser :max caractères',
            'matricule.unique' => 'Le matricule est déjà utilisé',
            'email.string' => 'L\'email doit être une chaîne de caractères',
            'email.email' => 'L\'email doit être une adresse email valide',
            'email.max' => 'L\'email ne doit pas dépasser :max caractères',
            'email.unique' => 'L\'email est déjà utilisé',
            'telephone.required' => 'Le téléphone est obligatoire',
            'telephone.string' => 'Le téléphone doit être une chaîne de caractères',
            'telephone.max' => 'Le téléphone ne doit pas dépasser :max caractères',
            'telephone.unique' => 'Le téléphone est déjà utilisé',
            'adresse.string' => 'L\'adresse doit être une chaîne de caractères',
            'adresse.max' => 'L\'adresse ne doit pas dépasser :max caractères',
            'fonction.string' => 'La fonction doit être une chaîne de caractères',
            'fonction.max' => 'La fonction ne doit pas dépasser :max caractères',
            'date_embauche.date' => 'La date d\'embauche doit être une date',
            'date_fin_embauche.date' => 'La date de fin d\'embauche doit être une date',
            'email_professionnel.string' => 'L\'email professionnel doit être une chaîne de caractères',
            'email_professionnel.email' => 'L\'email professionnel doit être une adresse email valide',
            'email_professionnel.max' => 'L\'email professionnel ne doit pas dépasser :max caractères',
            'statut.required' => 'Le statut est obligatoire',
            'statut.in' => 'Le statut est invalide',
            'type_contrat.in' => 'Le type de contrat est invalide',
            'departments.*.id.exists' => 'Le département sélectionné n\'existe pas.',
            'departments.*.start_date.date' => 'La date de début doit être une date valide.',
            'departments.*.end_date.date' => 'La date de fin doit être une date valide.',
            'departments.*.end_date.after_or_equal' => 'La date de fin doit être égale ou postérieure à la date de début.',
        ];
    }
}
