<?php

namespace Asnec\Comptabilite\App\Http\Controllers\Achat;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Interfaces\Achat\IAchatEcritureController;
use Asnec\Comptabilite\App\Interfaces\Achat\IAchatCreditService;
use Asnec\Comptabilite\App\Interfaces\Achat\IAchatComptantService;
use Asnec\Comptabilite\App\Interfaces\Achat\IAchatAcompteFournisseurService;
use Asnec\Comptabilite\App\Interfaces\Achat\IAchatAvoirFournisseurService;
use Asnec\Comptabilite\App\Interfaces\Achat\IAchatIntracommunautaireService;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\Paiement;
use Asnec\Comptabilite\App\Http\Requests\Achat\AchatEcritureRequest;
use Illuminate\Http\JsonResponse;

class AchatEcritureController extends ApiResponse implements IAchatEcritureController
{
    public function __construct(
        protected IAchatCreditService $achatCreditService,
        protected IAchatComptantService $achatComptantService,
        protected IAchatAcompteFournisseurService $achatAcompteFournisseurService,
        protected IAchatAvoirFournisseurService $achatAvoirFournisseurService,
        protected IAchatIntracommunautaireService $achatIntracommunautaireService
    ) {
    }

    public function genererEcritureFactureCredit(int $factureId): JsonResponse
    {
        try {
            $facture = Facture::findOrFail($factureId);
            $ecriture = $this->achatCreditService->genererEcritureFacture($facture);
            return $this->sendSuccessResponse('Écriture facture crédit achat générée', $ecriture->load('lignes'));
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function genererEcritureDecaissementCredit(int $paiementId): JsonResponse
    {
        try {
            $paiement = Paiement::findOrFail($paiementId);
            $ecriture = $this->achatCreditService->genererEcritureDecaissement($paiement);
            return $this->sendSuccessResponse('Écriture décaissement crédit achat générée', $ecriture->load('lignes'));
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function genererEcritureComptant(AchatEcritureRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            $facture = Facture::findOrFail($validated['facture_id']);
            $paiement = Paiement::findOrFail($validated['paiement_id']);
            $ecritures = $this->achatComptantService->genererEcrituresFactureEtDecaissement($facture, $paiement);
            return $this->sendSuccessResponse('Écritures achat au comptant générées', $ecritures);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function genererEcritureDecaissementAcompte(AchatEcritureRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            $paiement = Paiement::findOrFail($validated['paiement_id']);
            $data = array_filter([
                'date_paiement' => $validated['date_paiement'] ?? null,
                'montant' => $validated['montant'] ?? null,
                'entreprise_id' => $validated['entreprise_id'] ?? null,
                'journal_id' => $validated['journal_id'] ?? null,
            ]);
            $ecriture = $this->achatAcompteFournisseurService->genererEcritureDecaissementAcompte($paiement, $data);
            return $this->sendSuccessResponse('Écriture décaissement acompte fournisseur générée', $ecriture->load('lignes'));
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function genererEcritureAvoir(int $avoirId): JsonResponse
    {
        try {
            $avoir = Facture::findOrFail($avoirId);
            $ecriture = $this->achatAvoirFournisseurService->genererEcritureAvoir($avoir);
            return $this->sendSuccessResponse('Écriture avoir fournisseur générée', $ecriture->load('lignes'));
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function genererEcritureImputationAvoir(AchatEcritureRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            $ecriture = $this->achatAvoirFournisseurService->genererEcritureImputationAvoir(
                $validated['avoir_id'],
                $validated['facture_id'],
                (float) $validated['montant_imputation']
            );
            return $this->sendSuccessResponse('Écriture imputation avoir fournisseur générée', $ecriture->load('lignes'));
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function genererEcritureRemboursementAvoir(int $avoirId, AchatEcritureRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            $paiement = new Paiement();
            $paiement->moyen_paiement_id = $validated['moyen_paiement_id'];
            $paiement->journal_id = $validated['journal_id'] ?? null;
            $ecriture = $this->achatAvoirFournisseurService->genererEcritureRemboursement($avoirId, $paiement);
            return $this->sendSuccessResponse('Écriture remboursement avoir fournisseur générée', $ecriture->load('lignes'));
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function genererEcritureFactureIntracommunautaire(int $factureId): JsonResponse
    {
        try {
            $facture = Facture::findOrFail($factureId);
            $ecriture = $this->achatIntracommunautaireService->genererEcritureFacture($facture);
            return $this->sendSuccessResponse('Écriture facture acquisition intracommunautaire générée', $ecriture->load('lignes'));
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
