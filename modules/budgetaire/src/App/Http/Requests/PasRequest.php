<?php

namespace Asnec\Budgetaire\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'titre' => 'required|string|max:255|unique:documents_strategiques',
            'description' => 'nullable|string',
            'date_initiation' => 'nullable|date',
            'date_prevue_approbation' => 'nullable|date|after:date_initiation',
            'objectif_principal' => 'nullable|string',
            'axes' => 'required|array',
            'axes.*.titre' => 'required|string|max:255',
            'axes.*.objectifs' => 'required|array',
            'axes.*.objectifs.*.titre' => 'required|string|max:255',
            //'axes.*.objectifs.*.responsable_id' => 'nullable|exists:users,id',
            'axes.*.objectifs.*.date_prevue_debut' => 'required|date',
            'axes.*.objectifs.*.date_prevue_fin' => 'required|date|after:date_prevue_debut',
        ];

        if ($this->isMethod('PUT')) {
            $rules['titre'] = 'required|string|max:255|unique:documents_strategiques,titre,' . $this->route('id');
        }

        return $rules;
    }
}
