<?php

namespace Asnec\Comptabilite\App\Interfaces\Vente;

use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\Paiement;

/**
 * Interface pour le flux 2 — Vente au comptant.
 *
 * Facture émise et payée immédiatement.
 * Écritures : 1) Facture → Client (D) + Ventes (C) + TVA (C). 2) Encaissement → Client (C) + Banque/Caisse (D).
 */
interface IVenteComptantService
{
    /**
     * Génère les écritures comptables (facture + encaissement) en une seule opération.
     *
     * @param Facture $facture Facture client à comptabiliser
     * @param Paiement $paiement Paiement reçu (banque ou caisse)
     * @return array ['facture' => EcritureComptable, 'paiement' => EcritureComptable]
     */
    public function genererEcrituresFactureEtEncaissement(Facture $facture, Paiement $paiement): array;
}
