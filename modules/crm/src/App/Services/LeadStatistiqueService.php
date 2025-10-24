<?php

namespace Asnec\Crm\App\Services;

use Asnec\Crm\App\Interfaces\LeadStatistiqueInterface;
use Asnec\Crm\App\Models\Lead;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class LeadStatistiqueService implements LeadStatistiqueInterface
{
    /**
     * Obtenir les dates de début et fin selon la période
     */
    private function getDatesFromPeriode(string $periode, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $now = Carbon::now();

        switch ($periode) {
            case 'today':
                return [
                    'debut' => $now->copy()->startOfDay(),
                    'fin' => $now->copy()->endOfDay()
                ];

            case 'week':
                return [
                    'debut' => $now->copy()->startOfWeek(),
                    'fin' => $now->copy()->endOfWeek()
                ];

            case 'month':
                return [
                    'debut' => $now->copy()->startOfMonth(),
                    'fin' => $now->copy()->endOfMonth()
                ];

            case 'year':
                return [
                    'debut' => $now->copy()->startOfYear(),
                    'fin' => $now->copy()->endOfYear()
                ];

            case 'last_year':
                return [
                    'debut' => $now->copy()->subYear()->startOfYear(),
                    'fin' => $now->copy()->subYear()->endOfYear()
                ];

            case 'custom':
                return [
                    'debut' => $dateDebut ? Carbon::parse($dateDebut)->startOfDay() : $now->copy()->startOfMonth(),
                    'fin' => $dateFin ? Carbon::parse($dateFin)->endOfDay() : $now->copy()->endOfMonth()
                ];

            default:
                return [
                    'debut' => $now->copy()->startOfMonth(),
                    'fin' => $now->copy()->endOfMonth()
                ];
        }
    }

    /**
     * Obtenir les statistiques des leads par période
     */
    public function getStatistiquesByPeriode(string $periode, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $dates = $this->getDatesFromPeriode($periode, $dateDebut, $dateFin);

        $query = Lead::whereBetween('created_at', [$dates['debut'], $dates['fin']]);

        $total = $query->count();
        $nouveaux = (clone $query)->where('etat_lead', 'NOUVEAU')->count();
        $qualifies = (clone $query)->where('etat_lead', 'QUALIFIE')->count();
        $propositions = (clone $query)->where('etat_lead', 'PROPOSITION')->count();
        $gagnes = (clone $query)->where('etat_lead', 'GAGNE')->count();
        $perdus = (clone $query)->where('etat_lead', 'PERDU')->count();
        $standby = (clone $query)->where('etat_lead', 'STANDBY')->count();

        return [
            'total' => $total,
            'nouveaux' => $nouveaux,
            'qualifies' => $qualifies,
            'propositions' => $propositions,
            'gagnes' => $gagnes,
            'perdus' => $perdus,
            'standby' => $standby,
            'periode' => $periode,
            'date_debut' => $dates['debut']->format('Y-m-d'),
            'date_fin' => $dates['fin']->format('Y-m-d'),
        ];
    }

    /**
     * Obtenir les statistiques par état
     */
    public function getStatistiquesByEtat(string $periode, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $dates = $this->getDatesFromPeriode($periode, $dateDebut, $dateFin);

        $stats = Lead::whereBetween('created_at', [$dates['debut'], $dates['fin']])
            ->select('etat_lead', DB::raw('count(*) as total'))
            ->groupBy('etat_lead')
            ->get()
            ->map(function ($item) {
                return [
                    'etat' => $item->etat_lead,
                    'total' => $item->total,
                    'label' => $this->getEtatLabel($item->etat_lead)
                ];
            });

        return $stats->toArray();
    }

    /**
     * Obtenir les statistiques par source
     */
    public function getStatistiquesBySource(string $periode, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $dates = $this->getDatesFromPeriode($periode, $dateDebut, $dateFin);

        $stats = Lead::whereBetween('created_at', [$dates['debut'], $dates['fin']])
            ->select('source_leads_id', DB::raw('count(*) as total'))
            ->with('sourceLead:id,name')
            ->groupBy('source_leads_id')
            ->get()
            ->map(function ($item) {
                return [
                    'source_id' => $item->source_leads_id,
                    'source_nom' => $item->sourceLead->name ?? 'Non définie',
                    'total' => $item->total
                ];
            });

        return $stats->toArray();
    }

    /**
     * Obtenir les statistiques par secteur d'activité
     */
    public function getStatistiquesBySecteur(string $periode, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $dates = $this->getDatesFromPeriode($periode, $dateDebut, $dateFin);

        $stats = Lead::whereBetween('created_at', [$dates['debut'], $dates['fin']])
            ->select('secteur_activite_id', DB::raw('count(*) as total'))
            ->with('secteurActivite:id,name')
            ->groupBy('secteur_activite_id')
            ->get()
            ->map(function ($item) {
                return [
                    'secteur_id' => $item->secteur_activite_id,
                    'secteur_nom' => $item->secteurActivite->name ?? 'Non défini',
                    'total' => $item->total
                ];
            });

        return $stats->toArray();
    }

    /**
     * Obtenir le taux de conversion
     */
    public function getTauxConversion(string $periode, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $dates = $this->getDatesFromPeriode($periode, $dateDebut, $dateFin);

        $total = Lead::whereBetween('created_at', [$dates['debut'], $dates['fin']])->count();
        $gagnes = Lead::whereBetween('created_at', [$dates['debut'], $dates['fin']])
            ->where('etat_lead', 'GAGNE')
            ->count();
        $perdus = Lead::whereBetween('created_at', [$dates['debut'], $dates['fin']])
            ->where('etat_lead', 'PERDU')
            ->count();

        $tauxConversion = $total > 0 ? round(($gagnes / $total) * 100, 2) : 0;
        $tauxPerte = $total > 0 ? round(($perdus / $total) * 100, 2) : 0;

        return [
            'total' => $total,
            'gagnes' => $gagnes,
            'perdus' => $perdus,
            'taux_conversion' => $tauxConversion,
            'taux_perte' => $tauxPerte,
            'periode' => $periode,
            'date_debut' => $dates['debut']->format('Y-m-d'),
            'date_fin' => $dates['fin']->format('Y-m-d'),
        ];
    }

    /**
     * Obtenir le label d'un état
     */
    private function getEtatLabel(string $etat): string
    {
        $labels = [
            'NOUVEAU' => 'Nouveau',
            'QUALIFIE' => 'Qualifié',
            'PROPOSITION' => 'Proposition',
            'GAGNE' => 'Gagné',
            'PERDU' => 'Perdu',
            'STANDBY' => 'En attente',
        ];

        return $labels[$etat] ?? $etat;
    }
}
