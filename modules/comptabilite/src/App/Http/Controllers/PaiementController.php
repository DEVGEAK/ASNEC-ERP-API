<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Comptabilite\App\Services\PaiementService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaiementController extends ApiResponse
{
    use AuthUserTrait;

    protected $paiementService;

    public function __construct(PaiementService $paiementService)
    {
        $this->paiementService = $paiementService;
    }

    /**
     * Récupérer les paiements avec pagination et filtres avancés
     */
    public function get(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only([
                'search',
                'type',
                'etat',
                'mode',
                'journal_id',
                'moyen_paiement_id',
                'tiers_id',
                'facture_id',
                'entreprise_id',
                'montant_min',
                'montant_max',
                'date_start',
                'date_end',
                'sort_by',
                'sort_order'
            ]);

            $perPage = $request->input('per_page', 20);
            $paiements = $this->paiementService->getPaiementsWithFilters($filters, $perPage);

            // S'assurer que les relations sont bien sérialisées
            $paiementsData = $paiements->toArray();
            
            // Transformer les données pour s'assurer que les relations sont présentes avec le bon nom
            if (isset($paiementsData['data'])) {
                foreach ($paiementsData['data'] as &$paiement) {
                    // S'assurer que moyenPaiement est présent (peut être sérialisé en snake_case)
                    if (!isset($paiement['moyenPaiement']) && isset($paiement['moyen_paiement'])) {
                        $paiement['moyenPaiement'] = $paiement['moyen_paiement'];
                    }
                }
            }

            return $this->sendSuccessResponse("Liste des paiements filtrés", $paiementsData);
        } catch (Exception $e) {
            Log::error("PaiementController::get - Erreur", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer un paiement spécifique
     */
    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $paiement = $this->paiementService->getPaiement($id);
            
            // Convertir le paiement en array avec toutes les relations
            $paiementArray = $paiement->toArray();
            
            // S'assurer explicitement que les relations sont présentes
            $paiementArray['journal'] = $paiement->journal ? $paiement->journal->toArray() : null;
            $paiementArray['moyenPaiement'] = $paiement->moyenPaiement ? $paiement->moyenPaiement->toArray() : null;
            $paiementArray['tiers'] = $paiement->tiers ? $paiement->tiers->toArray() : null;
            $paiementArray['facture'] = $paiement->facture ? $paiement->facture->toArray() : null;
            $paiementArray['entreprise'] = $paiement->entreprise ? $paiement->entreprise->toArray() : null;
            $paiementArray['createdBy'] = $paiement->createdBy ? $paiement->createdBy->toArray() : null;
            $paiementArray['updatedBy'] = $paiement->updatedBy ? $paiement->updatedBy->toArray() : null;
            
            return $this->sendSuccessResponse("Paiement trouvé", $paiementArray);
        } catch (Exception $e) {
            Log::error("PaiementController::show - Erreur", [
                'error' => $e->getMessage(),
                'id' => $id,
                'trace' => $e->getTraceAsString()
            ]);
            return $this->sendErrorResponse($e);
        }
    }
}

