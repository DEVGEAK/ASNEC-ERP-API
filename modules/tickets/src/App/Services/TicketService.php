<?php

namespace Asnec\Tickets\App\Services;

use Asnec\Tickets\App\Interfaces\ITicketService;
use Asnec\Tickets\App\Models\Ticket;
use Asnec\Tickets\App\Models\TicketHistorique;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class TicketService implements ITicketService
{
    // Délais SLA en heures par priorité
    private const SLA_HEURES = [
        'critique' => 4,
        'haute'    => 24,
        'normale'  => 72,
        'basse'    => 168, // 7 jours
    ];

    public function lister(array $filtres): LengthAwarePaginator
    {
        $perPage = min((int) ($filtres['per_page'] ?? 50), 200);

        $query = Ticket::with(['categorie:id,nom,couleur', 'createur:id,username', 'agent:id,username'])
            ->withCount('commentaires');

        if (!empty($filtres['statut']))       $query->where('statut', $filtres['statut']);
        if (!empty($filtres['priorite']))     $query->where('priorite', $filtres['priorite']);
        if (!empty($filtres['categorie_id'])) $query->where('categorie_id', $filtres['categorie_id']);
        if (!empty($filtres['assigne_a']))    $query->where('assigne_a', $filtres['assigne_a']);
        if (!empty($filtres['tiers_id']))     $query->where('tiers_id', $filtres['tiers_id']);
        if (!empty($filtres['projet_id']))    $query->where('projet_id', $filtres['projet_id']);

        if (!empty($filtres['search'])) {
            $s = $filtres['search'];
            $query->where(function ($q) use ($s) {
                $q->where('titre', 'like', "%{$s}%")
                  ->orWhere('ref', 'like', "%{$s}%");
            });
        }

        return $query->orderByRaw("FIELD(statut, 'ouvert', 'en_cours', 'en_attente', 'resolu', 'ferme', 'annule')")
                     ->orderByRaw("FIELD(priorite, 'critique', 'haute', 'normale', 'basse')")
                     ->paginate($perPage);
    }

    public function getDetail(int $id): ?Ticket
    {
        return Ticket::with([
            'categorie:id,nom,couleur,icone',
            'createur:id,username,email',
            'agent:id,username,email',
            'equipe.agents.personne',
            'tiers:id,nom,email',
            'projet:id,nom,statut',
            'commentaires.auteur:id,username',
            'historique.user:id,username',
            'documents',
        ])->find($id);
    }

    public function creer(array $data, int $userId): Ticket
    {
        return DB::transaction(function () use ($data, $userId) {
            $data['cree_par'] = $userId;
            $data['ref']      = $this->genererRef();
            $data['date_echeance'] = $this->calculerEcheance($data['priorite'] ?? 'normale');

            return Ticket::create($data);
        });
    }

    public function modifier(int $id, array $data, int $userId): Ticket
    {
        return DB::transaction(function () use ($id, $data, $userId) {
            $ticket = Ticket::findOrFail($id);
            $champs = ['titre', 'description', 'priorite', 'categorie_id', 'tiers_id', 'projet_id', 'date_echeance', 'temps_passe'];

            foreach ($champs as $champ) {
                if (array_key_exists($champ, $data) && $ticket->$champ != $data[$champ]) {
                    TicketHistorique::create([
                        'ticket_id'      => $ticket->id,
                        'user_id'        => $userId,
                        'champ_modifie'  => $champ,
                        'ancienne_valeur'=> (string) $ticket->$champ,
                        'nouvelle_valeur'=> (string) $data[$champ],
                    ]);
                }
            }

            $ticket->update($data);

            return $ticket->fresh([
                'categorie:id,nom,couleur,icone',
                'createur:id,username,email',
                'agent:id,username,email',
                'equipe.agents.personne',
                'tiers:id,nom,email',
                'projet:id,nom,statut',
                'commentaires.auteur:id,username',
                'historique.user:id,username',
                'documents',
            ]);
        });
    }

    public function changerStatut(int $id, string $statut, int $userId): Ticket
    {
        return DB::transaction(function () use ($id, $statut, $userId) {
            $ticket = Ticket::findOrFail($id);
            $ancien = $ticket->statut;

            $ticket->statut = $statut;
            if ($statut === 'resolu' && !$ticket->date_resolution) {
                $ticket->date_resolution = now();
            }
            $ticket->save();

            TicketHistorique::create([
                'ticket_id'      => $ticket->id,
                'user_id'        => $userId,
                'champ_modifie'  => 'statut',
                'ancienne_valeur'=> $ancien,
                'nouvelle_valeur'=> $statut,
            ]);

            return $ticket->fresh();
        });
    }

    public function assigner(int $id, ?int $agentId, int $userId): Ticket
    {
        return DB::transaction(function () use ($id, $agentId, $userId) {
            $ticket = Ticket::findOrFail($id);
            $ancien = $ticket->assigne_a;

            $ticket->assigne_a = $agentId;
            if ($agentId && $ticket->statut === 'ouvert') {
                $ticket->statut = 'en_cours';
            }
            $ticket->save();

            TicketHistorique::create([
                'ticket_id'      => $ticket->id,
                'user_id'        => $userId,
                'champ_modifie'  => 'assigne_a',
                'ancienne_valeur'=> (string) $ancien,
                'nouvelle_valeur'=> (string) $agentId,
            ]);

            return $ticket->fresh(['agent:id,username']);
        });
    }

    public function assignerEquipe(int $id, ?int $equipeId, int $userId): Ticket
    {
        return DB::transaction(function () use ($id, $equipeId, $userId) {
            $ticket = Ticket::findOrFail($id);
            $ancien = $ticket->equipe_id;

            $ticket->equipe_id = $equipeId;
            $ticket->save();

            TicketHistorique::create([
                'ticket_id'      => $ticket->id,
                'user_id'        => $userId,
                'champ_modifie'  => 'equipe_id',
                'ancienne_valeur'=> (string) $ancien,
                'nouvelle_valeur'=> (string) $equipeId,
            ]);

            return $ticket->fresh([
                'categorie:id,nom,couleur,icone',
                'createur:id,username,email',
                'agent:id,username,email',
                'equipe.agents.personne',
                'tiers:id,nom,email',
                'projet:id,nom,statut',
                'commentaires.auteur:id,username',
                'historique.user:id,username',
                'documents',
            ]);
        });
    }

    public function supprimer(int $id): void
    {
        Ticket::findOrFail($id)->delete();
    }

    public function dashboard(): array
    {
        $total   = Ticket::count();
        $ouverts = Ticket::where('statut', 'ouvert')->count();
        $enCours = Ticket::where('statut', 'en_cours')->count();
        $resolus = Ticket::where('statut', 'resolu')
            ->whereMonth('date_resolution', now()->month)->count();
        $breachesSla = Ticket::whereIn('statut', ['ouvert', 'en_cours', 'en_attente'])
            ->whereNotNull('date_echeance')
            ->where('date_echeance', '<', now())
            ->count();

        $parStatut = Ticket::selectRaw('statut, COUNT(*) as total')
            ->groupBy('statut')->pluck('total', 'statut');

        $parPriorite = Ticket::selectRaw('priorite, COUNT(*) as total')
            ->groupBy('priorite')->pluck('total', 'priorite');

        return compact('total', 'ouverts', 'enCours', 'resolus', 'breachesSla', 'parStatut', 'parPriorite');
    }

    public function analytics(string $dateDebut, string $dateFin): array
    {
        $debut = Carbon::parse($dateDebut)->startOfDay();
        $fin   = Carbon::parse($dateFin)->endOfDay();

        // KPIs
        $crees = Ticket::whereBetween('created_at', [$debut, $fin])->count();

        $resolus = Ticket::where('statut', 'resolu')
            ->whereBetween('date_resolution', [$debut, $fin])->count();

        $delaiMoyen = Ticket::where('statut', 'resolu')
            ->whereBetween('date_resolution', [$debut, $fin])
            ->whereNotNull('date_resolution')
            ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, created_at, date_resolution)) as avg_h')
            ->value('avg_h');

        $violationsSla = Ticket::whereBetween('created_at', [$debut, $fin])
            ->whereNotNull('date_echeance')
            ->where(function ($q) {
                $q->where(function ($q2) {
                    $q2->whereNotNull('date_resolution')
                       ->whereColumn('date_resolution', '>', 'date_echeance');
                })->orWhere(function ($q2) {
                    $q2->whereIn('statut', ['ouvert', 'en_cours', 'en_attente'])
                       ->where('date_echeance', '<', now());
                });
            })->count();

        $enAttente = Ticket::where('statut', 'en_attente')->count();

        // Volume : par jour si ≤ 60 jours, par mois sinon
        $diffDays = $debut->diffInDays($fin);
        $volume   = $diffDays <= 60
            ? $this->volumeParJour($debut, $fin)
            : $this->volumeParMois($debut, $fin);

        // Par catégorie
        $parCategorie = Ticket::with('categorie:id,nom,couleur')
            ->whereBetween('created_at', [$debut, $fin])
            ->selectRaw('categorie_id, COUNT(*) as count')
            ->groupBy('categorie_id')
            ->orderByDesc('count')
            ->get()
            ->map(fn ($t) => [
                'nom'    => $t->categorie?->nom    ?? 'Non catégorisé',
                'couleur'=> $t->categorie?->couleur ?? '#6b7280',
                'count'  => (int) $t->count,
            ])->values();

        // Par priorité
        $parPriorite = Ticket::whereBetween('created_at', [$debut, $fin])
            ->selectRaw('priorite, COUNT(*) as count')
            ->groupBy('priorite')
            ->pluck('count', 'priorite')
            ->map(fn ($v) => (int) $v);

        // Par statut
        $parStatut = Ticket::whereBetween('created_at', [$debut, $fin])
            ->selectRaw('statut, COUNT(*) as count')
            ->groupBy('statut')
            ->pluck('count', 'statut')
            ->map(fn ($v) => (int) $v);

        // Top agents
        $topAgents = Ticket::where('statut', 'resolu')
            ->whereBetween('date_resolution', [$debut, $fin])
            ->whereNotNull('assigne_a')
            ->with('agent:id,username')
            ->selectRaw('assigne_a, COUNT(*) as resolus, AVG(TIMESTAMPDIFF(HOUR, created_at, date_resolution)) as delai_moyen')
            ->groupBy('assigne_a')
            ->orderByDesc('resolus')
            ->limit(5)
            ->get()
            ->map(fn ($t) => [
                'nom'          => $t->agent?->username ?? 'Inconnu',
                'resolus'      => (int) $t->resolus,
                'delai_moyen_h'=> round((float) ($t->delai_moyen ?? 0), 1),
            ]);

        return [
            'kpis' => [
                'crees'          => $crees,
                'resolus'        => $resolus,
                'taux_resolution'=> $crees > 0 ? round(($resolus / $crees) * 100) : 0,
                'delai_moyen_h'  => $delaiMoyen ? round((float) $delaiMoyen, 1) : null,
                'violations_sla' => $violationsSla,
                'en_attente'     => $enAttente,
            ],
            'volume'       => $volume,
            'par_categorie'=> $parCategorie,
            'par_priorite' => $parPriorite,
            'par_statut'   => $parStatut,
            'top_agents'   => $topAgents,
        ];
    }

    private function volumeParJour(Carbon $debut, Carbon $fin): array
    {
        $crees = Ticket::whereBetween('created_at', [$debut, $fin])
            ->selectRaw('DATE(created_at) as jour, COUNT(*) as count')
            ->groupBy('jour')->pluck('count', 'jour');

        $resolus = Ticket::where('statut', 'resolu')
            ->whereBetween('date_resolution', [$debut, $fin])
            ->selectRaw('DATE(date_resolution) as jour, COUNT(*) as count')
            ->groupBy('jour')->pluck('count', 'jour');

        $result  = [];
        $current = $debut->copy();
        while ($current <= $fin) {
            $dateStr  = $current->format('Y-m-d');
            $result[] = [
                'label'  => $current->format('d/m'),
                'crees'  => (int) ($crees[$dateStr]  ?? 0),
                'resolus'=> (int) ($resolus[$dateStr] ?? 0),
            ];
            $current->addDay();
        }
        return $result;
    }

    private function volumeParMois(Carbon $debut, Carbon $fin): array
    {
        $crees = Ticket::whereBetween('created_at', [$debut, $fin])
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as mois, COUNT(*) as count")
            ->groupBy('mois')->pluck('count', 'mois');

        $resolus = Ticket::where('statut', 'resolu')
            ->whereBetween('date_resolution', [$debut, $fin])
            ->selectRaw("DATE_FORMAT(date_resolution, '%Y-%m') as mois, COUNT(*) as count")
            ->groupBy('mois')->pluck('count', 'mois');

        $moisFr  = ['Jan','Fév','Mar','Avr','Mai','Juin','Juil','Aoû','Sep','Oct','Nov','Déc'];
        $result  = [];
        $current = $debut->copy()->startOfMonth();
        while ($current <= $fin) {
            $key      = $current->format('Y-m');
            $result[] = [
                'label'  => $moisFr[(int) $current->format('n') - 1] . ' ' . $current->format('y'),
                'crees'  => (int) ($crees[$key]  ?? 0),
                'resolus'=> (int) ($resolus[$key] ?? 0),
            ];
            $current->addMonth();
        }
        return $result;
    }

    // ── Helpers privés ─────────────────────────────────────────────────────────

    private function genererRef(): string
    {
        $annee = now()->year;
        // Verrou exclusif pour éviter les doublons en cas de créations simultanées
        $dernier = Ticket::withTrashed()
            ->whereYear('created_at', $annee)
            ->lockForUpdate()
            ->count();
        return 'TKT-' . $annee . '-' . str_pad($dernier + 1, 4, '0', STR_PAD_LEFT);
    }

    private function calculerEcheance(string $priorite): \Carbon\Carbon
    {
        $heures = self::SLA_HEURES[$priorite] ?? 72;
        return now()->addHours($heures);
    }
}
