<?php

namespace Asnec\Budgetaire\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreatePtapRequest extends FormRequest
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
            'titre' => 'required|string|max:255|unique:documents_strategiques',
            'description' => 'nullable|string',
            'parent_id' => 'required|exists:documents_strategiques,id',
            'date_initiation' => 'nullable|date',
            'date_prevue_approbation' => 'nullable|date|after_or_equal:date_initiation',
            'objectif_principal' => 'nullable|string',
            'actions' => 'required|array',
            'actions.*.titre' => 'required|string|max:255',
            'actions.*.parent_id' => 'required|exists:element_documents,id',
            'actions.*.department_id' => 'required|exists:departments,id',
            'actions.*.responsable_id' => 'nullable|',
            'actions.*.budget_estime' => 'required|numeric|min:0',
            'actions.*.ressources' => 'required|array',
            'actions.*.ressources.*.id' => 'required|exists:ressources,id',
            'actions.*.ressources.*.qte' => 'required|integer|min:1'
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'titre.required' => 'Le titre est obligatoire',
            'parent_id.required' => 'Le document parent est obligatoire',
            'parent_id.exists' => 'Le document parent sélectionné n\'existe pas',
            'date_prevue_approbation.after_or_equal' => 'La date prévue d\'approbation doit être postérieure ou égale à la date d\'initiation',
            'actions.required' => 'Au moins une action est requise',
            'actions.*.titre.required' => 'Le titre de l\'action est obligatoire',
            'actions.*.parent_id.required' => 'L\'objectif parent est obligatoire',
            'actions.*.parent_id.exists' => 'L\'objectif parent sélectionné n\'existe pas',
            'actions.*.department_id.required' => 'Le département est obligatoire',
            'actions.*.department_id.exists' => 'Le département sélectionné n\'existe pas',
            'actions.*.responsable_id.required' => 'Le responsable est obligatoire',
            'actions.*.responsable_id.exists' => 'Le responsable sélectionné n\'existe pas',
            'actions.*.budget_estime.required' => 'Le budget estimé est obligatoire',
            'actions.*.budget_estime.numeric' => 'Le budget estimé doit être un nombre',
            'actions.*.budget_estime.min' => 'Le budget estimé doit être supérieur à 0',
            'actions.*.ressources.required' => 'Au moins une ressource est requise pour chaque action',
            'actions.*.ressources.*.id.required' => 'L\'ID de la ressource est obligatoire',
            'actions.*.ressources.*.id.exists' => 'La ressource sélectionnée n\'existe pas',
            'actions.*.ressources.*.qte.required' => 'La quantité est obligatoire',
            'actions.*.ressources.*.qte.integer' => 'La quantité doit être un nombre entier',
            'actions.*.ressources.*.qte.min' => 'La quantité doit être supérieure à 0'
        ];
    }
}
