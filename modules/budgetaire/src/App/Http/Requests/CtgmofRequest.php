<?php

namespace Asnec\Budgetaire\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CtgmofRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'titre' => 'required|string|max:255|unique:documents_strategiques',
            'description' => 'nullable|string',
            'parent_id' => 'required|exists:documents_strategiques,id',
            'date_initiation' => 'nullable|date',
            'date_prevue_approbation' => 'nullable|date|after:date_initiation',
            'objectif_principal' => 'nullable|string',
            'objectifs' => 'required|array',
            'objectifs.*.titre' => 'required|string|max:255',
            'objectifs.*.parent_id' => 'required|exists:element_documents,id',
            'objectifs.*.department_id' => 'required|exists:departments,id',
            //'objectifs.*.responsable_id' => 'required|exists:agents,id',
            'objectifs.*.budget_estime' => 'required|numeric|min:0',
            'objectifs.*.ressources' => 'nullable|array',
            'objectifs.*.ressources.*.id' => 'required|exists:ressources,id',
            'objectifs.*.ressources.*.qte' => 'required|integer|min:1'
        ];
    }
}
