<?php

namespace Asnec\Comptabilite\App\Services;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DeclarationTvaService
{
    /**
     * Génère la déclaration TVA pour une période.
     *
     * Logique PCG OHADA :
     *   TVA collectée  → crédit des comptes 4431/compte_tva_collectee_id sur écritures validées
     *   TVA déductible → débit  des comptes 4452/compte_tva_deductible_id sur écritures validées
     *   TVA due        → collectée - déductible
     */
    public function generer(int $entrepriseId, string $dateDebut, string $dateFinParam): array
    {
        $debut = Carbon::parse($dateDebut)->startOfDay();
        $fin   = Carbon::parse($dateFinParam)->endOfDay();

        // 1. Récupérer les taux TVA avec leurs comptes
        $tauxTva = DB::table('taux_tva')
            ->where('entreprise_id', $entrepriseId)
            ->where('actif', true)
            ->whereNull('deleted_at')
            ->get(['id', 'code', 'libelle', 'taux_pourcentage',
                   'compte_tva_collectee_id', 'compte_tva_deductible_id', 'compte_tva_a_decaisser_id']);

        // Collecter tous les IDs de comptes TVA
        $comptesCollecteeIds  = $tauxTva->pluck('compte_tva_collectee_id')->filter()->unique()->values();
        $comptesDeductibleIds = $tauxTva->pluck('compte_tva_deductible_id')->filter()->unique()->values();

        // Fallback: chercher aussi dans les taxes (ancien système)
        $taxesComptes = DB::table('taxes')
            ->whereNotNull('compte_collecte_id')
            ->get(['compte_collecte_id']);
        $comptesCollecteeIds = $comptesCollecteeIds->merge($taxesComptes->pluck('compte_collecte_id'))->unique()->values();

        // 2. Requête sur les lignes d'écritures validées dans la période
        $baseQuery = DB::table('lignes_ecritures_comptables as lec')
            ->join('ecritures_comptables as ec', 'lec.ecriture_comptable_id', '=', 'ec.id')
            ->join('plan_comptable as pc', 'lec.compte_id', '=', 'pc.id')
            ->where('ec.entreprise_id', $entrepriseId)
            ->where('ec.statut', 'validee')
            ->whereBetween('ec.date_comptable', [$debut->toDateString(), $fin->toDateString()]);

        // 3. TVA collectée = crédit net sur comptes collectée
        $collectee = (clone $baseQuery)
            ->whereIn('lec.compte_id', $comptesCollecteeIds->toArray())
            ->selectRaw('
                lec.compte_id,
                pc.code_plan_comptable as code_compte,
                pc.libelle as libelle_compte,
                COALESCE(SUM(lec.credit), 0) - COALESCE(SUM(lec.debit), 0) as montant_net,
                COALESCE(SUM(lec.credit), 0) as total_credit,
                COALESCE(SUM(lec.debit), 0)  as total_debit,
                COUNT(DISTINCT ec.id) as nb_ecritures
            ')
            ->groupBy('lec.compte_id', 'pc.code_plan_comptable', 'pc.libelle')
            ->get();

        // 4. TVA déductible = débit net sur comptes déductible
        $deductible = (clone $baseQuery)
            ->whereIn('lec.compte_id', $comptesDeductibleIds->toArray())
            ->selectRaw('
                lec.compte_id,
                pc.code_plan_comptable as code_compte,
                pc.libelle as libelle_compte,
                COALESCE(SUM(lec.debit), 0)  - COALESCE(SUM(lec.credit), 0) as montant_net,
                COALESCE(SUM(lec.debit), 0)  as total_debit,
                COALESCE(SUM(lec.credit), 0) as total_credit,
                COUNT(DISTINCT ec.id) as nb_ecritures
            ')
            ->groupBy('lec.compte_id', 'pc.code_plan_comptable', 'pc.libelle')
            ->get();

        // 5. Si aucun compte configuré, fallback par code PCG (4431 / 4452)
        if ($comptesCollecteeIds->isEmpty()) {
            $collectee = (clone $baseQuery)
                ->where('pc.code_plan_comptable', 'like', '4431%')
                ->selectRaw('
                    lec.compte_id,
                    pc.code_plan_comptable as code_compte,
                    pc.libelle as libelle_compte,
                    COALESCE(SUM(lec.credit), 0) - COALESCE(SUM(lec.debit), 0) as montant_net,
                    COALESCE(SUM(lec.credit), 0) as total_credit,
                    COALESCE(SUM(lec.debit), 0)  as total_debit,
                    COUNT(DISTINCT ec.id) as nb_ecritures
                ')
                ->groupBy('lec.compte_id', 'pc.code_plan_comptable', 'pc.libelle')
                ->get();
        }

        if ($comptesDeductibleIds->isEmpty()) {
            $deductible = (clone $baseQuery)
                ->where('pc.code_plan_comptable', 'like', '4452%')
                ->selectRaw('
                    lec.compte_id,
                    pc.code_plan_comptable as code_compte,
                    pc.libelle as libelle_compte,
                    COALESCE(SUM(lec.debit), 0)  - COALESCE(SUM(lec.credit), 0) as montant_net,
                    COALESCE(SUM(lec.debit), 0)  as total_debit,
                    COALESCE(SUM(lec.credit), 0) as total_credit,
                    COUNT(DISTINCT ec.id) as nb_ecritures
                ')
                ->groupBy('lec.compte_id', 'pc.code_plan_comptable', 'pc.libelle')
                ->get();
        }

        $totalCollectee  = $collectee->sum('montant_net');
        $totalDeductible = $deductible->sum('montant_net');
        $tvaDue          = $totalCollectee - $totalDeductible;

        // 6. Répartition mensuelle (pour le tableau détaillé)
        $mensuel = (clone $baseQuery)
            ->whereIn('lec.compte_id', array_merge(
                $comptesCollecteeIds->toArray(),
                $comptesDeductibleIds->toArray()
            ))
            ->selectRaw("
                DATE_FORMAT(ec.date_comptable, '%Y-%m') as mois,
                lec.compte_id,
                pc.code_plan_comptable as code_compte,
                COALESCE(SUM(lec.credit), 0) as total_credit,
                COALESCE(SUM(lec.debit), 0)  as total_debit
            ")
            ->groupBy(DB::raw("DATE_FORMAT(ec.date_comptable, '%Y-%m')"), 'lec.compte_id', 'pc.code_plan_comptable')
            ->orderBy('mois')
            ->get();

        // Formater lignes mensuelles
        $comptesCollecteeSet  = $comptesCollecteeIds->flip()->toArray();
        $comptesDeductibleSet = $comptesDeductibleIds->flip()->toArray();

        $parMois = [];
        foreach ($mensuel as $row) {
            $mois = $row->mois;
            if (!isset($parMois[$mois])) {
                $parMois[$mois] = ['mois' => $mois, 'collectee' => 0.0, 'deductible' => 0.0, 'due' => 0.0];
            }
            if (array_key_exists($row->compte_id, $comptesCollecteeSet)) {
                $parMois[$mois]['collectee'] += $row->total_credit - $row->total_debit;
            } elseif (array_key_exists($row->compte_id, $comptesDeductibleSet)) {
                $parMois[$mois]['deductible'] += $row->total_debit - $row->total_credit;
            }
        }
        foreach ($parMois as &$m) {
            $m['due'] = round($m['collectee'] - $m['deductible'], 2);
            $m['collectee']  = round($m['collectee'], 2);
            $m['deductible'] = round($m['deductible'], 2);
        }

        return [
            'periode'          => ['debut' => $debut->toDateString(), 'fin' => $fin->toDateString()],
            'tva_collectee'    => $collectee->map(fn ($r) => [
                'compte_id'      => $r->compte_id,
                'code_compte'    => $r->code_compte,
                'libelle_compte' => $r->libelle_compte,
                'montant'        => round((float)$r->montant_net, 2),
                'nb_ecritures'   => $r->nb_ecritures,
            ])->values()->all(),
            'tva_deductible'   => $deductible->map(fn ($r) => [
                'compte_id'      => $r->compte_id,
                'code_compte'    => $r->code_compte,
                'libelle_compte' => $r->libelle_compte,
                'montant'        => round((float)$r->montant_net, 2),
                'nb_ecritures'   => $r->nb_ecritures,
            ])->values()->all(),
            'total_collectee'  => round((float)$totalCollectee, 2),
            'total_deductible' => round((float)$totalDeductible, 2),
            'tva_due'          => round((float)$tvaDue, 2),
            'solde_type'       => $tvaDue >= 0 ? 'a_payer' : 'credit',
            'par_mois'         => array_values($parMois),
        ];
    }
}
