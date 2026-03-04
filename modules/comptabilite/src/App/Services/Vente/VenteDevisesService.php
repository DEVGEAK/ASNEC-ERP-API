<?php

namespace Asnec\Comptabilite\App\Services\Vente;

use Asnec\Comptabilite\App\Interfaces\Vente\IVenteDevisesService;
use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\Facture;

/**
 * Service Flux 7 — Vente en devises.
 *
 * Non implémenté.
 */
class VenteDevisesService implements IVenteDevisesService
{
    public function genererEcritureFactureDevises(Facture $facture): EcritureComptable
    {
        throw new \RuntimeException('Flux 7 (Vente en devises) non implémenté.');
    }

    public function genererEcritureDifferenceChange(Facture $facture, float $montantDifference): EcritureComptable
    {
        throw new \RuntimeException('Flux 7 (Différence de change) non implémenté.');
    }
}
