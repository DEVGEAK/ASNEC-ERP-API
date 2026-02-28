<?php

namespace Asnec\Crm\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GetLeadsFilteredRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach ([
            'source_leads_id',
            'secteur_activite_id',
            'type',
            'taille',
            'interet',
            'etat_lead',
        ] as $field) {
            if ($this->has($field) && !is_array($this->input($field))) {
                $this->merge([
                    $field => [$this->input($field)],
                ]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string'],
            'source_leads_id' => ['nullable', 'array'],
            'source_leads_id.*' => ['integer', 'exists:source_leads,id'],
            'secteur_activite_id' => ['nullable', 'array'],
            'secteur_activite_id.*' => ['integer', 'exists:secteur_activites_tiers,id'],
            'type' => ['nullable', 'array'],
            'type.*' => [Rule::in(['Particulier', 'Entreprise', 'Organisation'])],
            'taille' => ['nullable', 'array'],
            'taille.*' => [Rule::in(['1-5', '6-10', '11-20', '20-50', '51-100', '101 +'])],
            'interet' => ['nullable', 'array'],
            'interet.*' => [Rule::in(['FAIBLE', 'MOYEN', 'ELEVE'])],
            'etat_lead' => ['nullable', 'array'],
            'etat_lead.*' => [Rule::in(['NOUVEAU', 'QUALIFIE', 'PROPOSITION', 'GAGNE', 'PERDU', 'STANDBY'])],
            'score_min' => ['nullable', 'integer', 'min:0'],
            'score_max' => ['nullable', 'integer', 'min:0'],
            'budget_estimatif_min' => ['nullable', 'numeric', 'min:0'],
            'budget_estimatif_max' => ['nullable', 'numeric', 'min:0'],
            'budget_valide_min' => ['nullable', 'numeric', 'min:0'],
            'budget_valide_max' => ['nullable', 'numeric', 'min:0'],
            'date_start' => ['nullable', 'date'],
            'date_end' => ['nullable', 'date'],
            'sort_by' => ['nullable', Rule::in([
                'interet',
                'created_at',
                'updated_at',
                'date_derniere_interaction',
                'score',
                'budget_estimatif',
                'budget_valide',
            ])],
            'sort_order' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
