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
                return $this->sendErrorResponse('La facture doit être validée par la hiérarchie avant d\'être marquée comme payée.');
            }

            // Vérifier si déjà payée
            if ($facture->etat_paiement === 'paye') {
                return $this->sendErrorResponse('Cette facture est déjà marquée comme payée.');
            }

            // Obtenir le service de paiement
            $paiementService = app(\Asnec\Comptabilite\App\Interfaces\Facture\IFacturePaiementService::class);
            
            // Calculer le montant restant à payer
            // Utiliser montant_ttc si montant_a_payer n'est pas défini ou est 0
            $montantAPayer = $facture->montant_a_payer ?? $facture->montant_ttc ?? $facture->montant_total ?? 0;
            $montantPaye = $facture->montant_paye ?? 0;
            $montantRestant = max($montantAPayer - $montantPaye, 0);
            
            // Si le montant restant est 0, simplement mettre à jour l'état de paiement
            if ($montantRestant <= 0) {
                // Mettre à jour l'état de paiement à "paye" si ce n'est pas déjà le cas
                if ($facture->etat_paiement !== 'paye') {
                    $this->factureService->updateEtatPaiement($id);
                    $facture = $this->factureService->get($id);
                }
                return $this->sendSuccessResponse(
                    'La facture est déjà complètement payée. ' .
                    'Montant à payer: ' . number_format($montantAPayer, 2, ',', ' ') . '€, ' .
                    'Montant déjà payé: ' . number_format($montantPaye, 2, ',', ' ') . '€.',
                    $facture
                );
            }

            // Enregistrer un paiement pour le montant restant
            // Utiliser le moyen de paiement de la requête si fourni, sinon celui de la facture
            $moyenPaiementId = $request->input('moyen_paiement_id') ?? $facture->moyen_paiement_id;
            
            $paiementData = [
                'montant' => $montantRestant,
                'date_paiement' => $request->input('date_paiement') ?? now(),
                'moyen_paiement_id' => $moyenPaiementId,
                'ref' => $request->input('ref'),
                'note' => $request->input('note', 'Paiement complet enregistré via le bouton "Payé"')
            ];

            $paiementService->enregistrerPaiement($id, $paiementData);
            
            // Recharger la facture avec toutes ses relations
            $facture = $this->factureService->get($id);
            
            return $this->sendSuccessResponse("Facture marquée comme payée avec succès", $facture);
        } catch (\Exception $e) {
            // Log l'erreur pour le débogage
            \Illuminate\Support\Facades\Log::error('Erreur lors du marquage comme payé', [
                'facture_id' => $id,
                'erreur' => $e->getMessage(),
                'fichier' => $e->getFile(),
                'ligne' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);
            return $this->sendExceptionResponse($e);
        }
    }
}

