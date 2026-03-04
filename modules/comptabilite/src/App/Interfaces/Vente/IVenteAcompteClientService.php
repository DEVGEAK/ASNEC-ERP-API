<?php

namespace Asnec\Comptabilite\App\Interfaces\Vente;

use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\Paiement;

/**
 * Interface pour le flux 3 — Vente avec acompte client.
 *
 * Client paie un acompte avant livraison, puis le solde à la facture.
 * Écritures : 1) Encaissement acompte → Banque (D) + 4191 (C). 2) Facture acompte (TVA) → 4191 (D) + 44571 (C).
 * 3) Facture finale → Client (D) + Ventes (C) + TVA (C). 4) Imputation acompte + encaissement solde.
 */
interface IVenteAcompteClientService
{
    /**
     * Génère l'écriture d'encaissement de l'acompte (Banque D, 4191 C).
     *
     * @param Paiement $acompte Paiement acompte reçu
     * @param array $data Données complémentaires (date_paiement, etc.)
     * @return EcritureComptable
     */
    public function genererEcritureEncaissementAcompte(Paiement $acompte, array $data): EcritureComptable;

    /**
     * Génère l'écriture de facture d'acompte (TVA) : 4191 (D) + 44571 (C).
     *
     * @param Paiement $acompte Paiement acompte
     * @param float $montantTva Montant TVA à déclarer
     * @return EcritureComptable
     */
    public function genererEcritureFactureAcompteTva(Paiement $acompte, float $montantTva): EcritureComptable;

    /**
     * Génère l'écriture de la facture finale (Client D, Ventes C, TVA C).
     *
     * @param Facture $facture Facture client finale
     * @return EcritureComptable
     */
    public function genererEcritureFactureFinale(Facture $facture): EcritureComptable;

    /**
     * Génère l'écriture d'imputation de l'acompte et encaissement du solde (4191 D, Banque D, Client C).
     *
     * @param Paiement $acompte Acompte imputé
     * @param Facture $facture Facture concernée
     * @param float $montantImputation Montant de l'acompte imputé
     * @param Paiement|null $paiementSolde Paiement du solde (si encaissement simultané)
     * @return EcritureComptable
     */
    public function genererEcritureImputationAcompteEtSolde(
        Paiement $acompte,
        Facture $facture,
        float $montantImputation,
        ?Paiement $paiementSolde = null
    ): EcritureComptable;
}
