<?php

namespace Asnec\Comptabilite\App\Services\Vente;

use Asnec\Comptabilite\App\Interfaces\Vente\IVenteEscompteService;
use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\Facture;

/**
 * Service Flux 6 — Vente avec escompte.
 *
 * Non implémenté : délègue au flux standard et lève une exception pour l'escompte.
 */
class VenteEscompteService implements IVenteEscompteService
{
    public function genererEcritureFactureAvecEscompte(Facture $facture, float $montantEscompte): EcritureComptable
    {
        throw new \RuntimeException('Flux 6 (Vente avec escompte) non implémenté. Utiliser le flux standard pour l\'instant.');
    }
}
