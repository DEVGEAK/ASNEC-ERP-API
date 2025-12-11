<?php

namespace Asnec\Comptabilite\App\Http\Controllers\Facture;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureService;
use Illuminate\Http\Request;

class FacturePaiementController extends ApiResponse
{
    protected IFactureService $factureService;

    public function __construct(IFactureService $factureService)
    {
        $this->factureService = $factureService;
    }

    /**
     * Recalculer les montants d'un document
     */
    public function recalculateMontants(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->factureService->recalculateMontants($id);
            
            // Recharger la facture avec toutes ses relations
            $facture = $this->factureService->get($id);
            
            return $this->sendSuccessResponse("Montants recalculés avec succès", $facture);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Mettre à jour l'état de paiement
     */
    public function updateEtatPaiement(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->factureService->updateEtatPaiement($id);
            
            // Recharger la facture avec toutes ses relations
            $facture = $this->factureService->get($id);
            
            return $this->sendSuccessResponse("État de paiement mis à jour", $facture);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Marquer une facture comme payée (enregistre un paiement complet)
     */
    public function marquerPaye(Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $facture = $this->factureService->get($id);
            
            // Vérifier que la facture est validée par la hiérarchie
            if ($facture->etat_validation_interne !== 'valide_par_hierarchie') {
                return $this->sendErrorResponse(new \Exception('La facture doit être validée par la hiérarchie avant d\'être marquée comme payée.'));
            }

            // Vérifier si déjà payée
            if ($facture->etat_paiement === 'paye') {
                return $this->sendErrorResponse(new \Exception('Cette facture est déjà marquée comme payée.'));
            }

            // Obtenir le service de paiement
            $paiementService = app(\Asnec\Comptabilite\App\Interfaces\Facture\IFacturePaiementService::class);
            
            // Calculer le montant restant à payer
            $montantAPayer = $facture->montant_a_payer ?? 0;
            $montantPaye = $facture->montant_paye ?? 0;
            $montantRestant = max($montantAPayer - $montantPaye, 0);

            // Enregistrer un paiement pour le montant restant
            $paiementData = [
                'montant' => $montantRestant,
                'date_paiement' => now(),
                'mode_paiement_id' => $request->input('mode_paiement_id'),
                'note' => $request->input('note', 'Paiement complet enregistré via le bouton "Payé"')
            ];

            $paiementService->enregistrerPaiement($id, $paiementData);
            
            // Recharger la facture avec toutes ses relations
            $facture = $this->factureService->get($id);
            
            return $this->sendSuccessResponse("Facture marquée comme payée avec succès", $facture);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}

