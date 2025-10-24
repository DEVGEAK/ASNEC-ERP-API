<?php

namespace Asnec\Crm\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Crm\App\Models\HistoriqueLead;

class HistoriqueLeadService
{
    use AuthUserTrait;

    /**
     * Créer un historique pour un lead
     * @deprecated Utiliser HistoriqueLead::log() à la place
     */
    public function createHistorique(int $leadId, string $content, string $actionType = 'manual_entry', array $metadata = [])
    {
        return HistoriqueLead::create([
            'lead_id' => $leadId,
            'user_id' => $this->getAuthenticatedUserId(),
            'action_type' => $actionType,
            'description' => $content,
            'metadata' => $metadata,
        ]);
    }

    /**
     * Récupérer l'historique d'un lead avec les informations utilisateur
     */
    public function getHistoriqueByLead(int $leadId)
    {
        return HistoriqueLead::where('lead_id', $leadId)
            ->with('user:id,username,nom,prenom')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'action_type' => $item->action_type,
                    'entity_type' => $item->entity_type,
                    'entity_id' => $item->entity_id,
                    'description' => $item->description,
                    'metadata' => $item->metadata,
                    'created_at' => $item->created_at,
                    'created_by' => $item->user ? [
                        'id' => $item->user->id,
                        'username' => $item->user->username,
                        'nom' => $item->user->nom ?? '',
                        'prenom' => $item->user->prenom ?? '',
                    ] : null,
                ];
            });
    }

    /**
     * Récupérer l'historique des 7 derniers jours
     */
    public function getRecentHistoriqueByLead(int $leadId)
    {
        return HistoriqueLead::where('lead_id', $leadId)
            ->where('created_at', '>=', now()->subDays(7))
            ->with('user:id,username,nom,prenom')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'action_type' => $item->action_type,
                    'entity_type' => $item->entity_type,
                    'entity_id' => $item->entity_id,
                    'description' => $item->description,
                    'metadata' => $item->metadata,
                    'created_at' => $item->created_at,
                    'created_by' => $item->user ? [
                        'id' => $item->user->id,
                        'username' => $item->user->username,
                        'nom' => $item->user->nom ?? '',
                        'prenom' => $item->user->prenom ?? '',
                    ] : null,
                ];
            });
    }
}
