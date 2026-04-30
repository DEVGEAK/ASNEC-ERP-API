<?php

namespace Asnec\Comptabilite\App\Services;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ControleComptesService
{
    /**
     * Vérifie la cohérence des écritures comptables d'une entreprise sur une période.
     *
     * Contrôles effectués :
     *   1. Écritures déséquilibrées (Σdebit ≠ Σcredit)
     *   2. Écritures sans aucune ligne
     *   3. Lignes avec montants nuls (debit=0 ET credit=0)
     *   4. Vérification de la partie double (au moins 1 débit et 1 crédit par écriture)
     */
    public function verifier(int $entrepriseId, string $dateDebut, string $dateFin): array
    {
        $debut = Carbon::parse($dateDebut)->toDateString();
        $fin   = Carbon::parse($dateFin)->toDateString();

        $stats = ['nb_total' => 0, 'nb_ok' => 0, 'nb_anomalies' => 0];
        $anomalies = [];

        // 1. Statistiques globales
        $stats['nb_total'] = DB::table('ecritures_comptables')
            ->where('entreprise_id', $entrepriseId)
            ->where('statut', 'validee')
            ->whereBetween('date_comptable', [$debut, $fin])
            ->count();

        // 2. Écritures déséquilibrées
        $desequilibrees = DB::table('ecritures_comptables as ec')
            ->join('lignes_ecritures_comptables as lec', 'lec.ecriture_comptable_id', '=', 'ec.id')
            ->where('ec.entreprise_id', $entrepriseId)
            ->where('ec.statut', 'validee')
            ->whereBetween('ec.date_comptable', [$debut, $fin])
            ->groupBy('ec.id', 'ec.identifiant', 'ec.date_comptable', 'ec.libelle')
            ->havingRaw('ABS(COALESCE(SUM(lec.debit), 0) - COALESCE(SUM(lec.credit), 0)) > 0.01')
            ->select([
                'ec.id',
                'ec.identifiant',
                'ec.date_comptable',
                'ec.libelle',
                DB::raw('COALESCE(SUM(lec.debit), 0) as total_debit'),
                DB::raw('COALESCE(SUM(lec.credit), 0) as total_credit'),
                DB::raw('COALESCE(SUM(lec.debit), 0) - COALESCE(SUM(lec.credit), 0) as ecart'),
            ])
            ->orderBy('ec.date_comptable')
            ->get();

        foreach ($desequilibrees as $e) {
            $anomalies[] = [
                'type'           => 'desequilibre',
                'label'          => 'Écriture déséquilibrée',
                'severite'       => 'critique',
                'ecriture_id'    => $e->id,
                'identifiant'    => $e->identifiant,
                'date_comptable' => $e->date_comptable,
                'libelle'        => $e->libelle,
                'detail'         => "Débit : {$e->total_debit} | Crédit : {$e->total_credit} | Écart : " . number_format(abs($e->ecart), 2) . " FCFA",
            ];
        }

        // 3. Écritures validées sans aucune ligne
        $sansligne = DB::table('ecritures_comptables as ec')
            ->leftJoin('lignes_ecritures_comptables as lec', 'lec.ecriture_comptable_id', '=', 'ec.id')
            ->where('ec.entreprise_id', $entrepriseId)
            ->where('ec.statut', 'validee')
            ->whereBetween('ec.date_comptable', [$debut, $fin])
            ->whereNull('lec.id')
            ->select(['ec.id', 'ec.identifiant', 'ec.date_comptable', 'ec.libelle'])
            ->orderBy('ec.date_comptable')
            ->get();

        foreach ($sansligne as $e) {
            $anomalies[] = [
                'type'           => 'sans_ligne',
                'label'          => 'Écriture sans ligne comptable',
                'severite'       => 'critique',
                'ecriture_id'    => $e->id,
                'identifiant'    => $e->identifiant,
                'date_comptable' => $e->date_comptable,
                'libelle'        => $e->libelle,
                'detail'         => 'Aucune ligne de journal associée à cette écriture',
            ];
        }

        // 4. Écritures n'ayant pas les deux sens (uniquement débit OU uniquement crédit)
        $partieSimple = DB::table('ecritures_comptables as ec')
            ->join('lignes_ecritures_comptables as lec', 'lec.ecriture_comptable_id', '=', 'ec.id')
            ->where('ec.entreprise_id', $entrepriseId)
            ->where('ec.statut', 'validee')
            ->whereBetween('ec.date_comptable', [$debut, $fin])
            ->groupBy('ec.id', 'ec.identifiant', 'ec.date_comptable', 'ec.libelle')
            ->havingRaw('(COALESCE(SUM(lec.debit), 0) = 0 OR COALESCE(SUM(lec.credit), 0) = 0)')
            ->havingRaw('COUNT(lec.id) > 0')
            ->select([
                'ec.id', 'ec.identifiant', 'ec.date_comptable', 'ec.libelle',
                DB::raw('COALESCE(SUM(lec.debit), 0) as total_debit'),
                DB::raw('COALESCE(SUM(lec.credit), 0) as total_credit'),
            ])
            ->orderBy('ec.date_comptable')
            ->get();

        foreach ($partieSimple as $e) {
            $anomalies[] = [
                'type'           => 'partie_simple',
                'label'          => 'Partie simple (pas de double entrée)',
                'severite'       => 'avertissement',
                'ecriture_id'    => $e->id,
                'identifiant'    => $e->identifiant,
                'date_comptable' => $e->date_comptable,
                'libelle'        => $e->libelle,
                'detail'         => "Uniquement " . ($e->total_debit > 0 ? "des débits ({$e->total_debit})" : "des crédits ({$e->total_credit})"),
            ];
        }

        // Synthèse par type d'anomalie
        $parType = [];
        foreach ($anomalies as $a) {
            $parType[$a['type']] = ($parType[$a['type']] ?? 0) + 1;
        }

        $stats['nb_anomalies'] = count($anomalies);
        $stats['nb_ok']        = $stats['nb_total'] - count(array_unique(array_column($anomalies, 'ecriture_id')));

        return [
            'periode'    => ['debut' => $debut, 'fin' => $fin],
            'stats'      => $stats,
            'par_type'   => $parType,
            'anomalies'  => $anomalies,
            'est_sain'   => count($anomalies) === 0,
        ];
    }
}
