<?php

namespace Asnec\Comptabilite\App\Services;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class TableauTresorerieService
{
    /**
     * Génère le tableau de trésorerie simplifié.
     *
     * Logique PCG : comptes classe 5 (Trésorerie).
     *   - Encaissements  = débits sur comptes 5xx (argent entrant)
     *   - Décaissements  = crédits sur comptes 5xx (argent sortant)
     *   - Solde ouverture = solde cumulé des comptes 5xx avant date_debut
     *   - Solde clôture   = solde ouverture + encaissements - décaissements
     *
     * Regroupement par semaine ou par mois selon le paramètre `granularite`.
     */
    public function generer(int $entrepriseId, string $dateDebut, string $dateFin, string $granularite = 'mois'): array
    {
        $debut = Carbon::parse($dateDebut)->startOfDay();
        $fin   = Carbon::parse($dateFin)->endOfDay();

        // 1. Solde d'ouverture (tout ce qui s'est passé avant date_debut sur comptes 5xx)
        $soldeOuverture = $this->calculerSolde($entrepriseId, null, $debut->copy()->subSecond());

        // 2. Mouvements sur la période, groupés par compte et par période
        $mouvements = DB::table('lignes_ecritures_comptables as lec')
            ->join('ecritures_comptables as ec', 'lec.ecriture_comptable_id', '=', 'ec.id')
            ->join('plan_comptable as pc', 'lec.compte_id', '=', 'pc.id')
            ->where('ec.entreprise_id', $entrepriseId)
            ->where('ec.statut', 'validee')
            ->whereBetween('ec.date_comptable', [$debut->toDateString(), $fin->toDateString()])
            ->where(function ($q) {
                $q->where('pc.code', 'LIKE', '5%')
                  ->orWhere('pc.code_plan_comptable', 'LIKE', '5%');
            })
            ->select([
                'ec.date_comptable',
                'lec.compte_id',
                'pc.code',
                'pc.code_plan_comptable',
                'pc.libelle as compte_libelle',
                DB::raw('COALESCE(SUM(lec.debit), 0) as total_debit'),
                DB::raw('COALESCE(SUM(lec.credit), 0) as total_credit'),
            ])
            ->groupBy('ec.date_comptable', 'lec.compte_id', 'pc.code', 'pc.code_plan_comptable', 'pc.libelle')
            ->orderBy('ec.date_comptable')
            ->get();

        // 3. Agréger par comptes pour le détail
        $parCompte = [];
        foreach ($mouvements as $m) {
            $code = $m->code ?? $m->code_plan_comptable ?? '';
            $key  = $m->compte_id;
            if (!isset($parCompte[$key])) {
                $parCompte[$key] = [
                    'compte_id'     => $m->compte_id,
                    'code'          => $code,
                    'libelle'       => $m->compte_libelle ?? '-',
                    'encaissements' => 0.0,
                    'decaissements' => 0.0,
                    'solde_net'     => 0.0,
                ];
            }
            $parCompte[$key]['encaissements'] += (float)$m->total_debit;
            $parCompte[$key]['decaissements'] += (float)$m->total_credit;
        }
        foreach ($parCompte as &$c) {
            $c['solde_net']     = round($c['encaissements'] - $c['decaissements'], 2);
            $c['encaissements'] = round($c['encaissements'], 2);
            $c['decaissements'] = round($c['decaissements'], 2);
        }
        unset($c);

        // 4. Construire les périodes (semaines ou mois)
        $periodes = $this->construirePeriodes($mouvements, $debut, $fin, $granularite, $soldeOuverture);

        // 5. Totaux globaux
        $totalEncaissements = round(array_sum(array_column($periodes, 'encaissements')), 2);
        $totalDecaissements = round(array_sum(array_column($periodes, 'decaissements')), 2);
        $soldeCloture       = round($soldeOuverture + $totalEncaissements - $totalDecaissements, 2);

        return [
            'periode'            => ['debut' => $dateDebut, 'fin' => $dateFin],
            'granularite'        => $granularite,
            'solde_ouverture'    => round($soldeOuverture, 2),
            'total_encaissements'=> $totalEncaissements,
            'total_decaissements'=> $totalDecaissements,
            'solde_cloture'      => $soldeCloture,
            'variation_nette'    => round($soldeCloture - $soldeOuverture, 2),
            'periodes'           => $periodes,
            'par_compte'         => array_values($parCompte),
        ];
    }

    /**
     * Calcule le solde des comptes 5xx jusqu'à (et incluant) une date donnée.
     * Si $debut est null, calcule depuis l'origine.
     */
    private function calculerSolde(int $entrepriseId, ?Carbon $debut, Carbon $fin): float
    {
        $query = DB::table('lignes_ecritures_comptables as lec')
            ->join('ecritures_comptables as ec', 'lec.ecriture_comptable_id', '=', 'ec.id')
            ->join('plan_comptable as pc', 'lec.compte_id', '=', 'pc.id')
            ->where('ec.entreprise_id', $entrepriseId)
            ->where('ec.statut', 'validee')
            ->where('ec.date_comptable', '<=', $fin->toDateString())
            ->where(function ($q) {
                $q->where('pc.code', 'LIKE', '5%')
                  ->orWhere('pc.code_plan_comptable', 'LIKE', '5%');
            });

        if ($debut !== null) {
            $query->where('ec.date_comptable', '>=', $debut->toDateString());
        }

        $result = $query->selectRaw(
            'COALESCE(SUM(lec.debit), 0) as total_debit, COALESCE(SUM(lec.credit), 0) as total_credit'
        )->first();

        return (float)($result->total_debit ?? 0) - (float)($result->total_credit ?? 0);
    }

    /**
     * Regroupe les mouvements par semaine ou mois et calcule le solde courant.
     */
    private function construirePeriodes($mouvements, Carbon $debut, Carbon $fin, string $granularite, float $soldeOuverture): array
    {
        // Indexer les mouvements par clé de période
        $grouped = [];
        foreach ($mouvements as $m) {
            $date = Carbon::parse($m->date_comptable);
            $key  = $granularite === 'semaine'
                ? $date->format('Y') . '-S' . $date->format('W')
                : $date->format('Y-m');

            if (!isset($grouped[$key])) {
                $grouped[$key] = ['encaissements' => 0.0, 'decaissements' => 0.0];
            }
            $grouped[$key]['encaissements'] += (float)$m->total_debit;
            $grouped[$key]['decaissements'] += (float)$m->total_credit;
        }

        // Construire toutes les périodes dans la plage, même si vides
        $periodes = [];
        $soldeCourant = $soldeOuverture;

        if ($granularite === 'semaine') {
            $current = $debut->copy()->startOfWeek();
            $periodeFin = $fin->copy()->endOfWeek();
            while ($current->lte($periodeFin)) {
                $key   = $current->format('Y') . '-S' . $current->format('W');
                $label = 'Sem. ' . $current->format('W') . ' — ' . $current->format('d/m/Y');
                $data  = $grouped[$key] ?? ['encaissements' => 0.0, 'decaissements' => 0.0];

                $variation    = $data['encaissements'] - $data['decaissements'];
                $soldeCourant += $variation;

                $periodes[] = [
                    'cle'            => $key,
                    'label'          => $label,
                    'encaissements'  => round($data['encaissements'], 2),
                    'decaissements'  => round($data['decaissements'], 2),
                    'variation'      => round($variation, 2),
                    'solde_cloture'  => round($soldeCourant, 2),
                ];
                $current->addWeek();
            }
        } else {
            $current = $debut->copy()->startOfMonth();
            while ($current->lte($fin)) {
                $key   = $current->format('Y-m');
                $label = ucfirst($current->locale('fr')->translatedFormat('F Y'));
                $data  = $grouped[$key] ?? ['encaissements' => 0.0, 'decaissements' => 0.0];

                $variation    = $data['encaissements'] - $data['decaissements'];
                $soldeCourant += $variation;

                $periodes[] = [
                    'cle'            => $key,
                    'label'          => $label,
                    'encaissements'  => round($data['encaissements'], 2),
                    'decaissements'  => round($data['decaissements'], 2),
                    'variation'      => round($variation, 2),
                    'solde_cloture'  => round($soldeCourant, 2),
                ];
                $current->addMonth();
            }
        }

        return $periodes;
    }
}
