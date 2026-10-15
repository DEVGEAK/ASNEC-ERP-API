<?php

namespace Asnec\Notifications\App\Services;

use Asnec\Crm\App\Models\ActiviteCrm;
use Asnec\Crm\App\Models\Lead;
use Asnec\Crm\App\Models\LeadAgent;
use Asnec\Crm\App\Models\SuiviRelanceTiers;
use Asnec\Notifications\App\Models\Notification;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    /**
     * Génère toutes les notifications du jour (activités + relances planifiées).
     * Appelée à chaque requête count/list — les doublons sont ignorés par la contrainte unique.
     */
    public function generateDailyNotifications(): void
    {
        $now   = Carbon::now();
        $today = $now->toDateString();

        Log::info('[NOTIF] generateDailyNotifications démarré', ['date' => $today]);

        $this->generateActiviteNotifications($now, $today);
        $this->generateRelanceNotifications($now, $today);

        Log::info('[NOTIF] generateDailyNotifications terminé');
    }

    private function generateActiviteNotifications(Carbon $now, string $today): void
    {
        $activites = ActiviteCrm::where('statut', 'PLANIFIE')
            ->whereDate('date_debut', $today)
            ->get();

        Log::info('[NOTIF] Activités du jour trouvées', ['count' => $activites->count()]);

        foreach ($activites as $activite) {
            $userIds = $this->collectActiviteUserIds($activite);

            Log::info('[NOTIF] Activité user IDs', [
                'activite_id' => $activite->id,
                'titre'       => $activite->titre,
                'user_ids'    => $userIds,
            ]);

            foreach ($userIds as $userId) {
                $inserted = DB::table('notifications')->insertOrIgnore([
                    'user_id'         => $userId,
                    'module'          => 'crm',
                    'type'            => 'activite_du_jour',
                    'titre'           => 'Activité : ' . $activite->titre,
                    'message'         => 'Planifiée à ' . $activite->date_debut->format('H:i'),
                    'action_url'      => '/crm/activites/' . $activite->id,
                    'icon'            => 'heroicons:calendar-days',
                    'icon_color'      => 'orange',
                    'reference_id'    => $activite->id,
                    'reference_type'  => 'activite_crm',
                    'reference_label' => $activite->titre,
                    'lu'              => false,
                    'lu_at'           => null,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ]);

                Log::info('[NOTIF] Activité insert', [
                    'activite_id' => $activite->id,
                    'user_id'     => $userId,
                    'inserted'    => $inserted,
                ]);
            }
        }
    }

    private function generateRelanceNotifications(Carbon $now, string $today): void
    {
        $relances = SuiviRelanceTiers::where('statut', 'PLANIFIE')
            ->whereDate('date_prevue', $today)
            ->with(['objetRelance', 'lead'])
            ->get();

        Log::info('[NOTIF] Relances du jour trouvées', ['count' => $relances->count()]);

        foreach ($relances as $relance) {
            $userIds = $this->collectRelanceUserIds($relance);

            Log::info('[NOTIF] Relance user IDs', [
                'relance_id' => $relance->id,
                'user_ids'   => $userIds,
            ]);

            $label = $relance->objetRelance?->name ?? 'Relance';

            foreach ($userIds as $userId) {
                $inserted = DB::table('notifications')->insertOrIgnore([
                    'user_id'         => $userId,
                    'module'          => 'crm',
                    'type'            => 'relance_du_jour',
                    'titre'           => 'Relance : ' . $label,
                    'message'         => 'Prévue le ' . $relance->date_prevue->format('d/m/Y'),
                    'action_url'      => $relance->lead_id ? '/crm/leads/' . $relance->lead_id . '/show' : '/crm',
                    'icon'            => 'heroicons:phone-arrow-up-right',
                    'icon_color'      => 'blue',
                    'reference_id'    => $relance->id,
                    'reference_type'  => 'suivi_relance_tiers',
                    'reference_label' => $label,
                    'lu'              => false,
                    'lu_at'           => null,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ]);

                Log::info('[NOTIF] Relance insert', [
                    'relance_id' => $relance->id,
                    'user_id'    => $userId,
                    'inserted'   => $inserted,
                ]);
            }
        }
    }

    /**
     * Collecte tous les user_ids à notifier pour une activité :
     *  1. créateur, 2. participants, 3. leads_agents, 4. équipe du lead
     */
    private function collectActiviteUserIds(ActiviteCrm $activite): array
    {
        $userIds = [];

        // 1. Créateur
        if ($activite->created_by) {
            $userIds[] = (int) $activite->created_by;
        }

        // 2. Participants
        if (!empty($activite->participants)) {
            foreach ($activite->participants as $p) {
                if (is_int($p) || (is_string($p) && ctype_digit($p))) {
                    $userIds[] = (int) $p;
                } elseif (is_array($p) && isset($p['id'])) {
                    $userIds[] = (int) $p['id'];
                } elseif (is_array($p) && isset($p['user_id'])) {
                    $userIds[] = (int) $p['user_id'];
                }
            }
        }

        // 3. Agents du lead via leads_agents → agent → user
        if ($activite->lead_id) {
            $leadAgents = LeadAgent::where('lead_id', $activite->lead_id)
                ->where('actif', true)
                ->with('agent.user')
                ->get();

            foreach ($leadAgents as $la) {
                if ($la->agent && $la->agent->user) {
                    $userIds[] = (int) $la->agent->user->id;
                }
            }

            // 4. Agents de l'équipe du lead via equipe → equipe_agent → agent → user
            $lead = Lead::with('equipe.agents.user')->find($activite->lead_id);
            if ($lead && $lead->equipe) {
                foreach ($lead->equipe->agents as $agent) {
                    if ($agent->user) {
                        $userIds[] = (int) $agent->user->id;
                    }
                }
            }
        }

        return array_values(array_unique(array_filter($userIds)));
    }

    /**
     * Collecte les user_ids à notifier pour une relance :
     *  1. créateur, 2. agents assignés au lead via leads_agents
     */
    private function collectRelanceUserIds(SuiviRelanceTiers $relance): array
    {
        $userIds = [];

        if ($relance->created_by) {
            $userIds[] = (int) $relance->created_by;
        }

        if ($relance->lead_id) {
            $leadAgents = LeadAgent::where('lead_id', $relance->lead_id)
                ->where('actif', true)
                ->with('agent.user')
                ->get();

            foreach ($leadAgents as $la) {
                if ($la->agent && $la->agent->user) {
                    $userIds[] = (int) $la->agent->user->id;
                }
            }
        }

        return array_values(array_unique(array_filter($userIds)));
    }

    public function getForUser(int $userId, ?bool $lu = null, int $perPage = 20): LengthAwarePaginator
    {
        $query = Notification::where('user_id', $userId)
            ->orderBy('created_at', 'desc');

        if ($lu !== null) {
            $query->where('lu', $lu);
        }

        return $query->paginate($perPage);
    }

    public function getUnreadCount(int $userId): int
    {
        return Notification::where('user_id', $userId)
            ->where('lu', false)
            ->count();
    }

    public function getLatestForUser(int $userId, int $limit = 5): array
    {
        return Notification::where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get(['id', 'type', 'titre', 'message', 'lu', 'created_at'])
            ->toArray();
    }

    public function markAsRead(int $id, int $userId): void
    {
        Notification::where('id', $id)
            ->where('user_id', $userId)
            ->update([
                'lu'    => true,
                'lu_at' => now(),
            ]);
    }

    public function markAllAsRead(int $userId): void
    {
        Notification::where('user_id', $userId)
            ->where('lu', false)
            ->update([
                'lu'    => true,
                'lu_at' => now(),
            ]);
    }

    public function delete(int $id, int $userId): void
    {
        Notification::where('id', $id)
            ->where('user_id', $userId)
            ->delete();
    }
}
