<?php

namespace Asnec\Comptabilite\App\Interfaces\Vente;

use Asnec\Comptabilite\App\Http\Requests\Vente\VenteEcritureRequest;
use Illuminate\Http\JsonResponse;

/**
 * Interface pour le contrôleur des écritures comptables de vente.
 *
 * Expose les endpoints pour générer les écritures selon le flux (crédit, comptant, acompte, avoir, intracommunautaire, etc.).
 */
interface IVenteEcritureController
{
    /**
     * Génère l'écriture facture pour une vente à crédit.
     */
    public function genererEcritureFactureCredit(int $factureId): JsonResponse;

    /**
     * Génère l'écriture encaissement pour une vente à crédit.
     */
    public function genererEcritureEncaissementCredit(int $paiementId): JsonResponse;

    /**
     * Génère les écritures facture + encaissement pour une vente au comptant.
     */
    public function genererEcritureComptant(VenteEcritureRequest $request): JsonResponse;

    /**
     * Génère l'écriture d'encaissement acompte.
     */
    public function genererEcritureEncaissementAcompte(VenteEcritureRequest $request): JsonResponse;

    /**
     * Génère l'écriture avoir client.
     */
    public function genererEcritureAvoir(int $avoirId): JsonResponse;

    /**
     * Génère l'écriture d'imputation avoir sur facture.
     */
    public function genererEcritureImputationAvoir(VenteEcritureRequest $request): JsonResponse;

    /**
     * Génère l'écriture de remboursement avoir.
     */
    public function genererEcritureRemboursementAvoir(int $avoirId, VenteEcritureRequest $request): JsonResponse;

    /**
     * Génère l'écriture facture intracommunautaire.
     */
    public function genererEcritureFactureIntracommunautaire(int $factureId): JsonResponse;
}
