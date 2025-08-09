<?php

namespace Asnec\Budgetaire\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InitialisationBudgetRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'titre' => 'required|string|max:255',
            'description' => 'nullable|string',
            'date_ouverture' => 'nullable|date',
            'date_cloture' => 'nullable|date|after_or_equal:date_ouverture',
            'montant_total_estime' => 'nullable|numeric|min:0',
            'documents_strategique_id' => 'required|exists:documents_strategiques,id',
            'ligne_element_documents' => 'nullable|array',
            'ligne_element_documents.*.bugdet_prevu' => 'required|numeric|min:0',
            'ligne_element_documents.*.fonds_annee_cours' => 'nullable|numeric|min:0',
            'ligne_element_documents.*.fonds_reste_couvrir' => 'nullable|numeric|min:0',
            'ligne_element_documents.*.element_document_id' => 'required|exists:element_documents,id',
            'ligne_element_documents.*.ligne_budgetaire_id' => 'required|exists:ligne_budgetaires,id',
        ];
    }

    public function messages()
    {
        return [
            'code.required' => 'Le code est obligatoire',
            'code.unique' => 'Ce code est déjà utilisé',
            'titre.required' => 'Le titre est obligatoire',
            'documents_strategique_id.required' => 'Le document stratégique est obligatoire',
            'documents_strategique_id.exists' => 'Le document stratégique sélectionné n\'existe pas',
            'ligne_element_documents.*.bugdet_prevu.required' => 'Le budget prévu est obligatoire',
            'ligne_element_documents.*.bugdet_prevu.numeric' => 'Le budget prévu doit être un nombre',
            'ligne_element_documents.*.element_document_id.required' => 'L\'élément de document est obligatoire',
            'ligne_element_documents.*.element_document_id.exists' => 'L\'élément de document sélectionné n\'existe pas',
            'ligne_element_documents.*.ligne_budgetaire_id.required' => 'La ligne budgétaire est obligatoire',
            'ligne_element_documents.*.ligne_budgetaire_id.exists' => 'La ligne budgétaire sélectionnée n\'existe pas',
        ];
    }
}
