<?php

namespace Asnec\Comptabilite\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTaxeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'entreprise_id' => 'required|exists:entreprises,id',
            'code_taxe' => 'required|string|max:50',
            'nom_taxe' => 'required|string|max:255',
            'type_taxe_id' => 'nullable|exists:type_taxes,id',
            'parent_id' => 'nullable|exists:taxes,id',
            'taux' => 'required|numeric|min:0|max:100',
            'taux_applicable_parent' => 'nullable|numeric|min:0|max:100',
            'compte_collecte_id' => 'nullable|integer|exists:plan_comptable,id',
            'compte_deduction_id' => 'nullable|integer|exists:plan_comptable,id',
            'compte_refund_collecte_id' => 'nullable|integer|exists:plan_comptable,id',
            'periodicite' => 'required|in:MENSUELLE,TRIMESTRIELLE,ANNUELLE',
            'description' => 'nullable|string',
            'statut' => 'nullable|in:ACTIF,INACTIF',
            'date_debut_validite' => 'nullable|date',
            'date_fin_validite' => 'nullable|date|after_or_equal:date_debut_validite',
        ];
    }

    public function messages(): array
    {
        return [
            'entreprise_id.required' => 'L\'entreprise est obligatoire.',
            'entreprise_id.exists' => 'L\'entreprise sélectionnée n\'existe pas.',
            'code_taxe.required' => 'Le code de la taxe est obligatoire.',
            'code_taxe.max' => 'Le code ne doit pas dépasser 50 caractères.',
            'nom_taxe.required' => 'Le nom de la taxe est obligatoire.',
            'nom_taxe.max' => 'Le nom ne doit pas dépasser 255 caractères.',
            'type_taxe_id.exists' => 'Le type de taxe sélectionné n\'existe pas.',
            'parent_id.exists' => 'La taxe parente sélectionnée n\'existe pas.',
            'taux.required' => 'Le taux est obligatoire.',
            'taux_applicable_parent.numeric' => 'Le taux applicable sur la taxe parente doit être un nombre.',
            'taux_applicable_parent.min' => 'Le taux applicable sur la taxe parente doit être supérieur ou égal à 0.',
            'taux_applicable_parent.max' => 'Le taux applicable sur la taxe parente doit être inférieur ou égal à 100.',
            'taux.numeric' => 'Le taux doit être un nombre.',
            'taux.min' => 'Le taux doit être supérieur ou égal à 0.',
            'taux.max' => 'Le taux doit être inférieur ou égal à 100.',
            'periodicite.required' => 'La périodicité est obligatoire.',
            'periodicite.in' => 'La périodicité doit être MENSUELLE, TRIMESTRIELLE ou ANNUELLE.',
            'statut.in' => 'Le statut doit être ACTIF ou INACTIF.',
            'date_fin_validite.after_or_equal' => 'La date de fin doit être supérieure ou égale à la date de début.',
        ];
    }
}

