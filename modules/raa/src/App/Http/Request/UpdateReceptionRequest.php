<?php

namespace Asnec\Raa\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class UpdateReceptionRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $baseRules = [
            'reception.date_reception' => 'sometimes|date',
            'reception.parent_id' => 'nullable|exists:receptions,id',
            'reception.status' => 'nullable|string|in:AC,NC',
            'admission.department_id' => 'nullable|exists:departments,id',
            'reception.patient_id' => 'nullable|exists:patients,id',
            'reception.structure_id_reference' => 'nullable',
            'reception.motif_reference' => 'nullable',
            'reception.motif_reference_id' => 'nullable|exists:motif_references,id',
            'reception.motif_urgence_id' => 'nullable|exists:motif_urgences,id',
        ];

        // Si parent_id est présent, certains champs deviennent optionnels
        if (request()->input('reception.parent_id')) {
            return array_merge($baseRules, [
                'reception.numero_personne_contact' => 'nullable|string|max:20',
                'reception.nom_personne_contact' => 'nullable|string|max:150',
                'reception.patient_id' => 'nullable|exists:patients,id',
                'reception.type_arrive' => 'nullable|string|in:Référence,Auto-référe,null,Contre référés',
                'reception.relation' => 'nullable|string|in:Conjoint(e),Ami(e),Frère,Soeur,Enfant,Autre parent',
                'prestations' => 'nullable|array',
                'prestations.*.id' => 'required_with:prestations|exists:prestations,id',
                'prestations.*.quantity' => 'required_with:prestations|integer|min:1',
            ]);
        }

        // Si parent_id n'est pas présent, ces champs sont optionnels
        return array_merge($baseRules, [
            'reception.numero_personne_contact' => 'nullable|string|max:20',
            'reception.nom_personne_contact' => 'nullable|string|max:150',
            'reception.type_arrive' => 'nullable|string|in:Référence,Auto-référe',
            'reception.relation' => 'nullable|string|in:Conjoint(e),Ami(e),Frère,Soeur,Enfant,Autre parent',
            'prestations' => 'nullable|array',
            'prestations.*.id' => 'required_with:prestations|exists:prestations,id',
            'prestations.*.quantity' => 'required_with:prestations|integer|min:1',
        ]);
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reception.date_reception.date' => 'La date de réception doit être une date',
            'reception.patient_id.exists' => 'Le patient n\'existe pas',
            'reception.numero_personne_contact.string' => 'Le numéro de la personne de contact doit être une chaine de caractères',
            'reception.numero_personne_contact.max' => 'Le numéro de la personne de contact ne doit pas dépasser 20 caractères',
            'reception.nom_personne_contact.string' => 'Le nom de la personne de contact doit être une chaine de caractères',
            'reception.nom_personne_contact.max' => 'Le nom de la personne de contact ne doit pas dépasser 150 caractères',
            'reception.status.string' => 'Le statut doit être une chaine de caractères',
            'reception.status.in' => 'Le statut doit être AC ou NC',
            'reception.type_arrive.string' => 'Le type d\'arrivée doit être une chaine de caractères',
            'reception.type_arrive.in' => 'Le type d\'arrivée doit être Référence ou Auto-référe',
            'reception.relation.string' => 'La relation doit être une chaine de caractères',
            'reception.relation.in' => 'La relation doit être Conjoint(e), Ami(e), Frère, Soeur, Enfant ou Autre parent',
            'prestations.array' => 'Les prestations doivent être un tableau',
            'prestations.*.id.required' => 'L\'identifiant de la prestation est obligatoire',
            'prestations.*.id.exists' => 'La prestation n\'existe pas',
            'prestations.*.quantity.required' => 'La quantité de la prestation est obligatoire',
            'prestations.*.quantity.integer' => 'La quantité de la prestation doit être un entier',
            'prestations.*.quantity.min' => 'La quantité de la prestation doit être supérieure à 0',
            'admission.department_id.exists' => 'Le service n\'existe pas',
            'reception.motif_reference_id.exists' => 'Le motif de référence n\'existe pas',
            'reception.motif_urgence_id.exists' => 'Le motif d\'urgence n\'existe pas',
        ];
    }
} 