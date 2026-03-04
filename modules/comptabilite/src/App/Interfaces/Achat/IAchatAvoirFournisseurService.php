<?php

namespace Asnec\Comptabilite\App\Interfaces\Achat;

use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\Paiement;

interface IAchatAvoirFournisseurService
{
    public function genererEcritureAvoir(Facture $avoir): EcritureComptable;

    public function genererEcritureImputationAvoir(int $avoirId, int $factureId, float $montantImputation): EcritureComptable;

    public function genererEcritureRemboursement(int $avoirId, Paiement $paiement): EcritureComptable;
}
