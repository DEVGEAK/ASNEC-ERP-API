<?php

namespace Asnec\Comptabilite\App\Interfaces\Vente;

use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\Paiement;

/**
 * Interface pour le flux 1 — Vente à crédit.
 *
 * Facture émise, règlement ultérieur (30j, 45j, etc.).
 * Écritures : 1) Facture → Client (D) + Ventes (C) + TVA (C). 2) Encaissement → Client (C) + Banque (D).
 */
interface IVenteCreditService
{
    /**
     * Génère l'écriture comptable de la facture (Client D, Ventes C, TVA C).
     *
     * @param Facture $facture Facture client à comptabiliser
     * @return EcritureComptable
     */
    public function genererEcritureFacture(Facture $facture): EcritureComptable;

    /**
     * Génère l'écriture comptable de l'encaissement (Client C, Banque D).
     *
     * @param Paiement $paiement Paiement client à comptabiliser
     * @return EcritureComptable
     */
    public function genererEcritureEncaissement(Paiement $paiement): EcritureComptable;
}
