<?php

namespace Asnec\Crm\App\Http\Request;

use Carbon\Carbon;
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

        // Convertir "periode" en date_start / date_end
        if ($this->has('periode') && !$this->has('date_start')) {
            $periode  = $this->input('periode');
            $dateDebut = $this->input('date_debut');
            $dateFin   = $this->input('date_fin');
            $now = Carbon::now();

            switch ($periode) {
                case 'today':
                    $start = $now->copy()->startOfDay();
                    $end   = $now->copy()->endOfDay();
                    break;
                case 'week':
                    $start = $now->copy()->startOfWeek();
                    $end   = $now->copy()->endOfWeek();
                    break;
                case 'month':
                    $start = $now->copy()->startOfMonth();
                    $end   = $now->copy()->endOfMonth();
                    break;
                case 'year':
                    $start = $now->copy()->startOfYear();
                    $end   = $now->copy()->endOfYear();
                    break;
                case 'last_year':
                    $start = $now->copy()->subYear()->startOfYear();
                    $end   = $now->copy()->subYear()->endOfYear();
                    break;
                case 'custom':
                    $start = $dateDebut ? Carbon::parse($dateDebut)->startOfDay() : $now->copy()->startOfMonth();
                    $end   = $dateFin   ? Carbon::parse($dateFin)->endOfDay()     : $now->copy()->endOfMonth();
                    break;
                default:
                    $start = null;
                    $end   = null;
            }

            if ($start && $end) {
                $this->merge([
                    'date_start' => $start->toDateString(),
                    'date_end'   => $end->toDateString(),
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
            'date_creation_start' => ['nullable', 'date'],
            'date_creation_end' => ['nullable', 'date'],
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
            'periode' => ['nullable', Rule::in(['today', 'week', 'month', 'year', 'last_year', 'custom'])],
            'date_debut' => ['nullable', 'date'],
            'date_fin' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ];
    }
}
