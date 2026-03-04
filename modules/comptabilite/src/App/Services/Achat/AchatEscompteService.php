<?php

namespace Asnec\Comptabilite\App\Services\Achat;

use Asnec\Comptabilite\App\Interfaces\Achat\IAchatEscompteService;
use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\Facture;

class AchatEscompteService implements IAchatEscompteService
{
    public function genererEcritureFacture(Facture $facture): EcritureComptable
    {
        throw new \RuntimeException('Flux Achat Escompte : à implémenter.');
    }
}
