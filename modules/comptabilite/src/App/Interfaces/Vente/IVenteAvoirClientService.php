<?php

namespace Asnec\Comptabilite\App\Interfaces\Vente;

use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\Paiement;

/**
 * Interface pour le flux 4 — Avoir client.
 *
 * Retour, geste commercial, erreur.
 * Écritures : Avoir → Client (C) + Ventes (D) + TVA (D). Puis imputation sur facture et/ou remboursement.
 */
interface IVenteAvoirClientService
{
    /**
     * Génère l'écriture comptable de l'avoir (Client C, Ventes D, TVA D).
     *
     * @param Facture $avoir Facture de type avoir
     * @return EcritureComptable
     */
    public function genererEcritureAvoir(Facture $avoir): EcritureComptable;

    /**
     * Génère l'écriture d'imputation de l'avoir sur une facture.
     *
     * @param int $avoirId ID de la facture avoir
     * @param int $factureId ID de la facture d'origine
     * @param float $montantImputation Montant à imputer
     * @return EcritureComptable
     */
    public function genererEcritureImputationAvoir(int $avoirId, int $factureId, float $montantImputation): EcritureComptable;

    /**
     * Génère l'écriture de remboursement client (Banque C, Client D).
     *
     * @param int $avoirId ID de la facture avoir
     * @param Paiement $paiement Paiement de remboursement
     * @return EcritureComptable
     */
    public function genererEcritureRemboursement(int $avoirId, Paiement $paiement): EcritureComptable;
}
