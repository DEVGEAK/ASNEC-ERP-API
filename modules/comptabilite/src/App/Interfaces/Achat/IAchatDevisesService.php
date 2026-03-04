<?php

namespace Asnec\Comptabilite\App\Interfaces\Achat;

use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\Paiement;

interface IAchatDevisesService
{
    public function genererEcritureFacture(Facture $facture): EcritureComptable;

    public function genererEcritureDecaissement(Paiement $paiement): EcritureComptable;
}
