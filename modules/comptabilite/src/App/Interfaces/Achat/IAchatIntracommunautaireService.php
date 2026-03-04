<?php

namespace Asnec\Comptabilite\App\Interfaces\Achat;

use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\Facture;

interface IAchatIntracommunautaireService
{
    public function genererEcritureFacture(Facture $facture): EcritureComptable;
}
