<?php

namespace Asnec\Comptabilite\App\Interfaces\Vente;

use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\Facture;

/**
 * Interface pour le flux 8 — Vente intracommunautaire.
 *
 * Client assujetti TVA dans un autre État membre de l'UE.
 * Écritures : 411 (Client D) + 707 (Ventes C), pas de TVA collectée (ou 4458 pour traçabilité).
 */
interface IVenteIntracommunautaireService
{
    /**
     * Génère l'écriture comptable de la livraison intracommunautaire (Client D, Ventes C).
     *
     * @param Facture $facture Facture client intracommunautaire (montant HT)
     * @return EcritureComptable
     */
    public function genererEcritureFacture(Facture $facture): EcritureComptable;
}
