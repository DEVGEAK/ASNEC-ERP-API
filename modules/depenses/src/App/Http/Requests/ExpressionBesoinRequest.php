<?php

namespace Asnec\Depenses\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ExpressionBesoinRequest extends FormRequest {
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id'); // Récupère l'ID de l'URL
        return [
            'objet' => 'nullable|string',
            'justification' => 'nullable|string',
            'type_besoin_id' => 'nullable|exists:type_besoins,id',
            'parent_id' => 'nullable|exists:document_engagements,id|unique:document_engagements,parent_id,' . ($id ? $this->getDocumentEngagementId($id) : ''),
            'status' => 'sometimes|in:brouillon,validé',
            'type_procedure' => 'sometimes|in:normale,simplifiée,avant_emission_titre',
            'element_document_id' => 'sometimes|nullable|exists:element_documents,id',
            'ligne_budgetaire_id' => 'sometimes|nullable|exists:ligne_budgetaires,id',
            'fournisseur_id' => 'nullable|exists:departments,id',
            'lignes' => 'required',
            'lignes.*.designation' => 'sometimes|required|string',
            'lignes.*.quantite' => 'sometimes|required|numeric',
            'lignes.*.prix_unitaire' => 'sometimes|nullable|numeric',
            'files' => 'nullable|array',
            'files.*' => 'file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240', // max 10MB
        ];
    }

    public function messages(): array
    {
        return [
            'type_procedure.in' => 'Le type de procédure doit être soit normale, simplifiée ou avant_emission_titre',
            'objet.required' => 'L\'objet est obligatoire',
            'justification.required' => 'La justification est obligatoire',
            'department_demandeur_id.required' => 'Le département demandeur est obligatoire',
            'department_demandeur_id.exists' => 'Le département demandeur n\'existe pas',
            'type_besoin_id.required' => 'Le type de besoin est obligatoire',
            'type_besoin_id.exists' => 'Le type de besoin n\'existe pas',
            'status.in' => 'Le statut doit être soit brouillon soit validé',
            'lignes.required' => 'Les lignes de besoin sont obligatoires',
            'lignes.*.designation.required' => 'La désignation est obligatoire',
            'lignes.*.quantite.required' => 'La quantité est obligatoire',
            'lignes.*.quantite.numeric' => 'La quantité doit être un nombre',
            'lignes.*.prix_unitaire.required' => 'Le prix unitaire est obligatoire',
            'lignes.*.prix_unitaire.numeric' => 'Le prix unitaire doit être un nombre',
            'files.*.file' => 'Le fichier doit être un fichier valide',
            'files.*.mimes' => 'Le fichier doit être de type : pdf, doc, docx, jpg, jpeg, png',
            'files.*.max' => 'Le fichier ne doit pas dépasser 10MB',
            'lignes.*.element_document_id.exists' => 'L\'élément document n\'existe pas',
            'lignes.*.ligne_budgetaire_d.exists' => 'La ligne budgetaire n\'existe pas',
            'parent_id.unique' => 'Le document parent existe déjà',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation()
    {
        // Cette méthode permet de préparer les données avant la validation
        // Si les lignes sont envoyées comme une chaîne JSON, on les convertit en tableau
        if ($this->has('lignes') && is_string($this->input('lignes'))) {
            $this->merge([
                'lignes' => json_decode($this->input('lignes'), true)
            ]);
        }
    }

    /**
     * Récupère l'ID du document d'engagement associé à l'expression de besoin
     */
    private function getDocumentEngagementId($expressionId)
    {
        $expression = \Asnec\Depenses\App\Models\ExpressionBesoin::find($expressionId);
        return $expression ? $expression->document_engagement_id : '';
    }
}
