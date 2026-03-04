<?php

namespace Asnec\Comptabilite\App\Interfaces\Achat;

use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\Paiement;

interface IAchatComptantService
{
    /**
     * @return array{facture: EcritureComptable, paiement: EcritureComptable}
     */
    public function genererEcrituresFactureEtDecaissement(Facture $facture, Paiement $paiement): array;
}
