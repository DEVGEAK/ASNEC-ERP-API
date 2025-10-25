<?php

namespace Asnec\Crm\App\Http\Controllers;

use Asnec\Crm\App\Models\HistoriqueLead;
use Asnec\Crm\App\Models\Lead;
use App\Http\Controllers\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HistoriqueLeadController extends ApiResponse
{
    /**
     * Récupérer l'historique d'un lead
     */
    public function getHistoriqueByLead(int $leadId): JsonResponse
    {
        try {
            // Vérifier que le lead existe
            $lead = Lead::findOrFail($leadId);

            // Récupérer l'historique avec les informations utilisateur
            $historique = HistoriqueLead::where('lead_id', $leadId)
                ->with('user:id,username,nom,prenom') // Charger les infos utilisateur
                ->orderBy('created_at', 'desc')
                ->limit(100) // Limiter à 100 entrées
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

            return response()->json([
                'status' => true,
                'data' => $historique,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Une erreur s\'est produite lors de la récupération de l\'historique',
                'errors' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Récupérer l'historique des 7 derniers jours d'un lead
     */
    public function getRecentHistoriqueByLead(int $leadId): JsonResponse
    {
        try {
            // Vérifier que le lead existe
            $lead = Lead::findOrFail($leadId);

            // Récupérer l'historique des 7 derniers jours
            $historique = HistoriqueLead::where('lead_id', $leadId)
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

            return response()->json([
                'status' => true,
                'data' => $historique,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Une erreur s\'est produite lors de la récupération de l\'historique',
                'errors' => $e->getMessage(),
            ], 500);
        }
    }
}

