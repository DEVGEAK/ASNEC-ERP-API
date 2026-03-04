<?php

namespace Asnec\Comptabilite\App\Interfaces\Achat;

use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\Paiement;

interface IAchatAcompteFournisseurService
{
    public function genererEcritureDecaissementAcompte(Paiement $acompte, array $data): EcritureComptable;

    public function genererEcritureFactureFinale(Facture $facture): EcritureComptable;
}
