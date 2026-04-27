<?php

namespace Asnec\Projet\App\Services;

use Asnec\Projet\App\Models\Projet;
use Asnec\Projet\App\Models\Tache;
use Asnec\Projet\App\Models\Phase;
use Asnec\Projet\App\Models\Jalon;
use Illuminate\Support\Facades\DB;

class ProjetAnalyticsService
{
    // ── Helpers ───────────────────────────────────────────────────────────────

    private function projetBaseQuery(int $entrepriseId, ?string $dateDebut, ?string $dateFin)
    {
        $q = Projet::parEntreprise($entrepriseId)->projetsRacine();
        if ($dateDebut && $dateFin) {
            $q->whereBetween('created_at', [
                $dateDebut . ' 00:00:00',
                $dateFin   . ' 23:59:59',
            ]);
        }
        return $q;
    }

    // ── Vue d'ensemble ────────────────────────────────────────────────────────

    public function overview(int $entrepriseId, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $today     = now()->toDateString();
        $projetIds = $this->projetBaseQuery($entrepriseId, $dateDebut, $dateFin)->pluck('id');

        // ── KPIs projets ──────────────────────────────────────────────────────
        $projets = Projet::whereIn('id', $projetIds)
            ->select([
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN statut = 'en_cours' THEN 1 ELSE 0 END) as en_cours"),
                DB::raw("SUM(CASE WHEN statut = 'termine'  THEN 1 ELSE 0 END) as termines"),
                DB::raw("SUM(CASE WHEN statut = 'en_pause' THEN 1 ELSE 0 END) as en_pause"),
                DB::raw("SUM(CASE WHEN statut = 'planifie' THEN 1 ELSE 0 END) as planifies"),
                DB::raw("SUM(CASE WHEN statut = 'annule'   THEN 1 ELSE 0 END) as annules"),
                DB::raw("SUM(CASE WHEN statut != 'termine' AND date_fin_prevue IS NOT NULL AND date_fin_prevue < '{$today}' THEN 1 ELSE 0 END) as en_retard"),
                DB::raw('ROUND(AVG(avancement), 1) as avancement_moyen'),
            ])
            ->first();

        // ── Répartition par statut ────────────────────────────────────────────
        $parStatut = Projet::whereIn('id', $projetIds)
            ->select('statut', DB::raw('COUNT(*) as total'))
            ->groupBy('statut')
            ->orderByDesc('total')
            ->get()
            ->map(fn($r) => ['statut' => $r->statut, 'total' => (int) $r->total])
            ->values();

        // ── Répartition par priorité ──────────────────────────────────────────
        $parPriorite = Projet::whereIn('id', $projetIds)
            ->select('priorite', DB::raw('COUNT(*) as total'))
            ->groupBy('priorite')
            ->orderByDesc('total')
            ->get()
            ->map(fn($r) => ['priorite' => $r->priorite, 'total' => (int) $r->total])
            ->values();

        // ── KPIs tâches ───────────────────────────────────────────────────────
        $taches = Tache::whereIn('projet_id', $projetIds)
            ->select([
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN statut = 'terminee'  THEN 1 ELSE 0 END) as terminees"),
                DB::raw("SUM(CASE WHEN statut = 'en_cours'  THEN 1 ELSE 0 END) as en_cours"),
                DB::raw("SUM(CASE WHEN statut = 'bloquee'   THEN 1 ELSE 0 END) as bloquees"),
                DB::raw("SUM(CASE WHEN statut = 'en_revue'  THEN 1 ELSE 0 END) as en_revue"),
                DB::raw("SUM(CASE WHEN statut = 'a_faire'   THEN 1 ELSE 0 END) as a_faire"),
            ])
            ->first();

        // ── KPIs phases ───────────────────────────────────────────────────────
        $phases = Phase::whereIn('projet_id', $projetIds)
            ->select([
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN statut = 'terminee'  THEN 1 ELSE 0 END) as terminees"),
                DB::raw("SUM(CASE WHEN statut = 'en_cours'  THEN 1 ELSE 0 END) as en_cours"),
                DB::raw("SUM(CASE WHEN statut = 'a_venir'   THEN 1 ELSE 0 END) as a_venir"),
                DB::raw("SUM(CASE WHEN statut = 'bloquee'   THEN 1 ELSE 0 END) as bloquees"),
            ])
            ->first();

        // ── KPIs jalons ───────────────────────────────────────────────────────
        $jalons = Jalon::whereIn('projet_id', $projetIds)
            ->select([
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN statut = 'atteint' THEN 1 ELSE 0 END) as atteints"),
                DB::raw("SUM(CASE WHEN statut != 'atteint' AND date_cible IS NOT NULL AND date_cible < '{$today}' THEN 1 ELSE 0 END) as en_retard"),
                DB::raw("SUM(CASE WHEN statut = 'en_attente' AND (date_cible IS NULL OR date_cible >= '{$today}') THEN 1 ELSE 0 END) as a_venir"),
            ])
            ->first();

        return [
            'projets' => [
                'total'            => (int)   ($projets->total            ?? 0),
                'en_cours'         => (int)   ($projets->en_cours         ?? 0),
                'termines'         => (int)   ($projets->termines         ?? 0),
                'en_pause'         => (int)   ($projets->en_pause         ?? 0),
                'planifies'        => (int)   ($projets->planifies        ?? 0),
                'annules'          => (int)   ($projets->annules          ?? 0),
                'en_retard'        => (int)   ($projets->en_retard        ?? 0),
                'avancement_moyen' => (float) ($projets->avancement_moyen ?? 0),
            ],
            'par_statut'   => $parStatut,
            'par_priorite' => $parPriorite,
            'taches' => [
                'total'    => (int) ($taches->total    ?? 0),
                'terminees'=> (int) ($taches->terminees?? 0),
                'en_cours' => (int) ($taches->en_cours ?? 0),
                'bloquees' => (int) ($taches->bloquees ?? 0),
                'en_revue' => (int) ($taches->en_revue ?? 0),
                'a_faire'  => (int) ($taches->a_faire  ?? 0),
            ],
            'phases' => [
                'total'    => (int) ($phases->total    ?? 0),
                'terminees'=> (int) ($phases->terminees?? 0),
                'en_cours' => (int) ($phases->en_cours ?? 0),
                'a_venir'  => (int) ($phases->a_venir  ?? 0),
                'bloquees' => (int) ($phases->bloquees ?? 0),
            ],
            'jalons' => [
                'total'    => (int) ($jalons->total    ?? 0),
                'atteints' => (int) ($jalons->atteints ?? 0),
                'en_retard'=> (int) ($jalons->en_retard?? 0),
                'a_venir'  => (int) ($jalons->a_venir  ?? 0),
            ],
        ];
    }

    // ── Avancement ────────────────────────────────────────────────────────────

    public function avancement(int $entrepriseId, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $today   = now()->toDateString();
        $projets = $this->projetBaseQuery($entrepriseId, $dateDebut, $dateFin)
            ->select([
                'id', 'nom', 'statut', 'priorite', 'avancement',
                'date_debut_prevue', 'date_fin_prevue',
                'archived_at',
            ])
            ->withCount([
                'taches as taches_total',
                'taches as taches_terminees' => fn($q) => $q->where('statut', 'terminee'),
            ])
            ->orderByDesc('avancement')
            ->get()
            ->map(fn($p) => [
                'id'               => $p->id,
                'nom'              => $p->nom,
                'statut'           => $p->statut,
                'priorite'         => $p->priorite,
                'avancement'       => (int) $p->avancement,
                'date_debut_prevue'=> $p->date_debut_prevue?->toDateString(),
                'date_fin_prevue'  => $p->date_fin_prevue?->toDateString(),
                'en_retard'        => $p->statut !== 'termine'
                                   && $p->date_fin_prevue !== null
                                   && $p->date_fin_prevue->lt(now()),
                'est_archive'      => $p->archived_at !== null,
                'taches_total'     => (int) $p->taches_total,
                'taches_terminees' => (int) $p->taches_terminees,
            ])
            ->values();

        $tranches = [
            ['tranche' => '0%',     'min' => 0,   'max' => 0,   'total' => 0],
            ['tranche' => '1–25%',  'min' => 1,   'max' => 25,  'total' => 0],
            ['tranche' => '26–50%', 'min' => 26,  'max' => 50,  'total' => 0],
            ['tranche' => '51–75%', 'min' => 51,  'max' => 75,  'total' => 0],
            ['tranche' => '76–99%', 'min' => 76,  'max' => 99,  'total' => 0],
            ['tranche' => '100%',   'min' => 100, 'max' => 100, 'total' => 0],
        ];

        foreach ($projets as $p) {
            $v = $p['avancement'];
            if ($v === 0)      $tranches[0]['total']++;
            elseif ($v <= 25)  $tranches[1]['total']++;
            elseif ($v <= 50)  $tranches[2]['total']++;
            elseif ($v <= 75)  $tranches[3]['total']++;
            elseif ($v <= 99)  $tranches[4]['total']++;
            else               $tranches[5]['total']++;
        }

        $total   = count($projets);
        $moyenne = $total > 0 ? round($projets->avg('avancement'), 1) : 0;

        return [
            'stats' => [
                'total'            => $total,
                'avancement_moyen' => $moyenne,
                'a_zero'           => $projets->where('avancement', 0)->count(),
                'complets'         => $projets->where('avancement', 100)->count(),
                'en_retard'        => $projets->where('en_retard', true)->count(),
            ],
            'distribution' => $tranches,
            'projets'      => $projets,
        ];
    }

    // ── Charge équipe ─────────────────────────────────────────────────────────

    public function charge(int $entrepriseId, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $today = now()->toDateString();

        $query = DB::table('taches_assignation as ta')
            ->join('taches as t',     't.id',  '=', 'ta.tache_id')
            ->join('projets as p',    'p.id',  '=', 't.projet_id')
            ->join('users as u',      'u.id',  '=', 'ta.user_id')
            ->join('agents as a',     'a.id',  '=', 'u.agent_id')
            ->join('personnes as pe', 'pe.id', '=', 'a.personne_id')
            ->where('p.entreprise_id', $entrepriseId)
            ->whereNull('p.deleted_at')
            ->whereNull('t.deleted_at')
            ->whereNull('u.deleted_at');

        if ($dateDebut && $dateFin) {
            $query->whereBetween('t.created_at', [
                $dateDebut . ' 00:00:00',
                $dateFin   . ' 23:59:59',
            ]);
        }

        $membres = $query
            ->select([
                'ta.user_id',
                DB::raw("CONCAT(pe.prenom, ' ', pe.nom) AS nom_complet"),
                'u.username',
                DB::raw('COUNT(DISTINCT ta.tache_id) AS taches_total'),
                DB::raw("SUM(CASE WHEN t.statut = 'terminee'  THEN 1 ELSE 0 END) AS terminees"),
                DB::raw("SUM(CASE WHEN t.statut = 'en_cours'  THEN 1 ELSE 0 END) AS en_cours"),
                DB::raw("SUM(CASE WHEN t.statut = 'bloquee'   THEN 1 ELSE 0 END) AS bloquees"),
                DB::raw("SUM(CASE WHEN t.statut = 'a_faire'   THEN 1 ELSE 0 END) AS a_faire"),
                DB::raw("SUM(CASE WHEN t.statut != 'terminee' AND t.date_echeance IS NOT NULL AND t.date_echeance < '{$today}' THEN 1 ELSE 0 END) AS en_retard"),
                DB::raw('SUM(COALESCE(t.duree_estimee, 0)) AS duree_totale'),
                DB::raw('COUNT(DISTINCT t.projet_id) AS projets_impliques'),
            ])
            ->groupBy('ta.user_id', 'pe.prenom', 'pe.nom', 'u.username')
            ->orderByDesc('taches_total')
            ->get()
            ->map(fn($r) => [
                'user_id'          => $r->user_id,
                'nom_complet'      => $r->nom_complet,
                'username'         => $r->username,
                'taches_total'     => (int) $r->taches_total,
                'terminees'        => (int) $r->terminees,
                'en_cours'         => (int) $r->en_cours,
                'bloquees'         => (int) $r->bloquees,
                'a_faire'          => (int) $r->a_faire,
                'en_retard'        => (int) $r->en_retard,
                'duree_totale'     => (int) $r->duree_totale,
                'projets_impliques'=> (int) $r->projets_impliques,
            ])
            ->values();

        return [
            'stats' => [
                'membres_actifs'   => $membres->count(),
                'taches_assignees' => $membres->sum('taches_total'),
                'taches_terminees' => $membres->sum('terminees'),
                'en_retard_total'  => $membres->sum('en_retard'),
                'duree_totale'     => $membres->sum('duree_totale'),
            ],
            'membres' => $membres,
        ];
    }
}
