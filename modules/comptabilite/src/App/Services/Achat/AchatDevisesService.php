<?php

namespace Asnec\Comptabilite\App\Services\Achat;

use Asnec\Comptabilite\App\Interfaces\Achat\IAchatDevisesService;
use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\Paiement;

class AchatDevisesService implements IAchatDevisesService
{
    public function genererEcritureFacture(Facture $facture): EcritureComptable
    {
        throw new \RuntimeException('Flux Achat Devises : à implémenter.');
    }

    public function genererEcritureDecaissement(Paiement $paiement): EcritureComptable
    {
        throw new \RuntimeException('Flux Achat Devises : à implémenter.');
    }
}
