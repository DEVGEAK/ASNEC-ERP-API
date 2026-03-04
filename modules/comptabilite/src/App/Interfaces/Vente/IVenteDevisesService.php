<?php

namespace Asnec\Comptabilite\App\Interfaces\Vente;

use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\Facture;

/**
 * Interface pour le flux 7 — Vente en devises étrangères.
 *
 * Facturation en devise étrangère.
 * Écritures : Facture + éventuelles différences de change (668/768).
 */
interface IVenteDevisesService
{
    /**
     * Génère l'écriture comptable de la facture en devises.
     *
     * @param Facture $facture Facture client en devise étrangère
     * @return EcritureComptable
     */
    public function genererEcritureFactureDevises(Facture $facture): EcritureComptable;

    /**
     * Génère l'écriture de régularisation des différences de change (668/768).
     *
     * @param Facture $facture Facture concernée
     * @param float $montantDifference Montant de la différence (positif = gain, négatif = perte)
     * @return EcritureComptable
     */
    public function genererEcritureDifferenceChange(Facture $facture, float $montantDifference): EcritureComptable;
}
