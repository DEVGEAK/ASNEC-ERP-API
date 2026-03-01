<?php

namespace Asnec\Notifications\App\Services;

use Asnec\Crm\App\Models\ActiviteCrm;
use Asnec\Crm\App\Models\Lead;
use Asnec\Crm\App\Models\LeadAgent;
use Asnec\Notifications\App\Models\Notification;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    /**
     * Génère (ou ignore si déjà existants) les rappels d'activités CRM
     * dont la date_debut est dans les 30 prochaines minutes.
     * Appelée à chaque requête count/list pour maintenir les notifs à jour.
     */
    public function generateActiviteNotifications(): void
    {
        $now  = Carbon::now();
        $soon = $now->copy()->addMinutes(5);

        Log::info('[NOTIF] generateActiviteNotifications démarré', [
            'now'  => $now->toDateTimeString(),
            'soon' => $soon->toDateTimeString(),
        ]);

        $activites = ActiviteCrm::where('statut', 'PLANIFIE')
            ->whereDate('date_debut', $now->toDateString())
            // ->whereBetween('date_debut', [$now, $soon]) // temporairement désactivé pour test
            ->get();

        Log::info('[NOTIF] Activités trouvées', [
            'count'     => $activites->count(),
            'activites' => $activites->map(fn($a) => [
                'id'         => $a->id,
                'titre'      => $a->titre,
                'statut'     => $a->statut,
                'date_debut' => $a->date_debut?->toDateTimeString(),
                'lead_id'    => $a->lead_id,
                'created_by' => $a->created_by,
            ])->toArray(),
        ]);

        foreach ($activites as $activite) {
            $userIds = $this->collectUserIds($activite);

            Log::info('[NOTIF] User IDs collectés pour activité', [
                'activite_id' => $activite->id,
                'titre'       => $activite->titre,
                'user_ids'    => $userIds,
            ]);

            foreach ($userIds as $userId) {
                $inserted = DB::table('notifications')->insertOrIgnore([
                    'user_id'         => $userId,
                    'module'          => 'crm',
                    'type'            => 'activite_rappel',
                    'titre'           => 'Rappel : ' . $activite->titre,
                    'message'         => 'Activité planifiée à ' . $activite->date_debut->format('H:i'),
                    'action_url'      => '/crm/activites/' . $activite->id,
                    'icon'            => 'heroicons:clock',
                    'icon_color'      => 'orange',
                    'reference_id'    => $activite->id,
                    'reference_type'  => 'activite_crm',
                    'reference_label' => $activite->titre,
                    'lu'              => false,
                    'lu_at'           => null,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ]);

                Log::info('[NOTIF] insertOrIgnore résultat', [
                    'activite_id' => $activite->id,
                    'user_id'     => $userId,
                    'inserted'    => $inserted, // 1 = nouvelle, 0 = doublon ignoré
                ]);
            }
        }

        Log::info('[NOTIF] generateActiviteNotifications terminé');
    }

    /**
     * Collecte tous les user_ids à notifier pour une activité :
     *  1. créateur de l'activité
     *  2. participants (array de user_ids)
     *  3. agents assignés au lead via leads_agents (actif = true)
     *  4. agents de l'équipe du lead via equipe_agent
     */
    private function collectUserIds(ActiviteCrm $activite): array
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
