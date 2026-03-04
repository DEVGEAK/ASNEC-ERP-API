<?php

namespace Asnec\Comptabilite\App\Interfaces\Vente;

use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\Facture;

/**
 * Interface pour le flux 6 — Vente avec escompte.
 *
 * Réduction pour règlement anticipé.
 * Écritures : Facture standard + ligne escompte accordé (708).
 */
interface IVenteEscompteService
{
    /**
     * Génère l'écriture comptable de la facture avec escompte (Client D, Ventes C, TVA C, Escompte accordé 708 C).
     *
     * @param Facture $facture Facture client avec escompte
     * @param float $montantEscompte Montant de l'escompte accordé
     * @return EcritureComptable
     */
    public function genererEcritureFactureAvecEscompte(Facture $facture, float $montantEscompte): EcritureComptable;
}
