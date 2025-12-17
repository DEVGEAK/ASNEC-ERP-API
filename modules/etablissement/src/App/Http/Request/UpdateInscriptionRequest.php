<?php

namespace Asnec\Etablissement\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInscriptionRequest extends FormRequest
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
            'nom' => 'sometimes|required|string|max:255',
            'prenom' => 'sometimes|required|string|max:255',
            'sexe' => 'sometimes|required|in:M,F',
            'lieu_naissance' => 'nullable|string|max:255',
            'date_naissance' => 'nullable|date',
            'nom_responsable' => 'nullable|string|max:255',
            'telephone_responsable' => 'nullable|string|max:50',
            'classe_id' => 'sometimes|required|exists:classes,id',
            'date_inscription' => 'sometimes|required|date',
            'date_sortie' => 'nullable|date',
            'statut_inscription' => 'nullable|in:inscription,reinscription,transferé,abandon,radie',
            'montant_verse' => 'nullable|integer|min:0',
            'prestations' => 'nullable|array',
            'prestations.*.prestation_id' => 'required_with:prestations|exists:prestations,id',
            'prestations.*.qte' => 'required_with:prestations|integer|min:1',
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required' => 'Le nom est obligatoire',
            'nom.string' => 'Le nom doit être une chaîne de caractères',
            'nom.max' => 'Le nom ne doit pas dépasser 255 caractères',
            'prenom.required' => 'Le prénom est obligatoire',
            'prenom.string' => 'Le prénom doit être une chaîne de caractères',
            'prenom.max' => 'Le prénom ne doit pas dépasser 255 caractères',
            'sexe.required' => 'Le sexe est obligatoire',
            'sexe.in' => 'Le sexe doit être M ou F',
            'lieu_naissance.string' => 'Le lieu de naissance doit être une chaîne de caractères',
            'lieu_naissance.max' => 'Le lieu de naissance ne doit pas dépasser 255 caractères',
            'date_naissance.date' => 'La date de naissance doit être une date valide',
            'nom_responsable.string' => 'Le nom du responsable doit être une chaîne de caractères',
            'nom_responsable.max' => 'Le nom du responsable ne doit pas dépasser 255 caractères',
            'telephone_responsable.string' => 'Le téléphone du responsable doit être une chaîne de caractères',
            'telephone_responsable.max' => 'Le téléphone du responsable ne doit pas dépasser 50 caractères',
            'classe_id.required' => 'La classe est obligatoire',
            'classe_id.exists' => 'La classe sélectionnée n\'existe pas',
            'date_inscription.required' => 'La date d\'inscription est obligatoire',
            'date_inscription.date' => 'La date d\'inscription doit être une date valide',
            'date_sortie.date' => 'La date de sortie doit être une date valide',
            'statut_inscription.in' => 'Le statut d\'inscription doit être inscription, reinscription, transferé, abandon ou radie',
        ];
    }
}

