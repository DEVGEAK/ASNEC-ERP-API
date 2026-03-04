<?php

namespace Asnec\Comptabilite\App\Http\Controllers\Vente;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Interfaces\Vente\IVenteEcritureController;
use Asnec\Comptabilite\App\Interfaces\Vente\IVenteCreditService;
use Asnec\Comptabilite\App\Interfaces\Vente\IVenteComptantService;
use Asnec\Comptabilite\App\Interfaces\Vente\IVenteAcompteClientService;
use Asnec\Comptabilite\App\Interfaces\Vente\IVenteAvoirClientService;
use Asnec\Comptabilite\App\Interfaces\Vente\IVenteIntracommunautaireService;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\Paiement;
use Asnec\Comptabilite\App\Http\Requests\Vente\VenteEcritureRequest;
use Illuminate\Http\JsonResponse;

class VenteEcritureController extends ApiResponse implements IVenteEcritureController
{
    public function __construct(
        protected IVenteCreditService $venteCreditService,
        protected IVenteComptantService $venteComptantService,
        protected IVenteAcompteClientService $venteAcompteClientService,
        protected IVenteAvoirClientService $venteAvoirClientService,
        protected IVenteIntracommunautaireService $venteIntracommunautaireService
    ) {
    }

    public function genererEcritureFactureCredit(int $factureId): JsonResponse
    {
        try {
            $facture = Facture::findOrFail($factureId);
            $ecriture = $this->venteCreditService->genererEcritureFacture($facture);
            return $this->sendSuccessResponse('Écriture facture crédit générée', $ecriture->load('lignes'));
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function genererEcritureEncaissementCredit(int $paiementId): JsonResponse
    {
        try {
            $paiement = Paiement::findOrFail($paiementId);
            $ecriture = $this->venteCreditService->genererEcritureEncaissement($paiement);
            return $this->sendSuccessResponse('Écriture encaissement crédit générée', $ecriture->load('lignes'));
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function genererEcritureComptant(VenteEcritureRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            $facture = Facture::findOrFail($validated['facture_id']);
            $paiement = Paiement::findOrFail($validated['paiement_id']);
            $ecritures = $this->venteComptantService->genererEcrituresFactureEtEncaissement($facture, $paiement);
            return $this->sendSuccessResponse('Écritures vente au comptant générées', $ecritures);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function genererEcritureEncaissementAcompte(VenteEcritureRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            $paiement = Paiement::findOrFail($validated['paiement_id']);
            $data = array_filter(['date_paiement' => $validated['date_paiement'] ?? null]);
            $ecriture = $this->venteAcompteClientService->genererEcritureEncaissementAcompte($paiement, $data);
            return $this->sendSuccessResponse('Écriture encaissement acompte générée', $ecriture->load('lignes'));
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function genererEcritureAvoir(int $avoirId): JsonResponse
    {
        try {
            $avoir = Facture::findOrFail($avoirId);
            $ecriture = $this->venteAvoirClientService->genererEcritureAvoir($avoir);
            return $this->sendSuccessResponse('Écriture avoir générée', $ecriture->load('lignes'));
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function genererEcritureImputationAvoir(VenteEcritureRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            $ecriture = $this->venteAvoirClientService->genererEcritureImputationAvoir(
                $validated['avoir_id'],
                $validated['facture_id'],
                (float) $validated['montant_imputation']
            );
            return $this->sendSuccessResponse('Écriture imputation avoir générée', $ecriture->load('lignes'));
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function genererEcritureRemboursementAvoir(int $avoirId, VenteEcritureRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            $paiement = new Paiement();
            $paiement->moyen_paiement_id = $validated['moyen_paiement_id'];
            $paiement->journal_id = $validated['journal_id'] ?? null;
            $ecriture = $this->venteAvoirClientService->genererEcritureRemboursement($avoirId, $paiement);
            return $this->sendSuccessResponse('Écriture remboursement avoir générée', $ecriture->load('lignes'));
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function genererEcritureFactureIntracommunautaire(int $factureId): JsonResponse
    {
        try {
            $facture = Facture::findOrFail($factureId);
            $ecriture = $this->venteIntracommunautaireService->genererEcritureFacture($facture);
            return $this->sendSuccessResponse('Écriture facture intracommunautaire générée', $ecriture->load('lignes'));
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
