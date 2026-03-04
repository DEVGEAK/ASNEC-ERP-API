<?php

namespace Asnec\Comptabilite\App\Services\Achat;

use Asnec\Comptabilite\App\Interfaces\Achat\IAchatCreditService;
use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\Paiement;
use Asnec\Comptabilite\App\Services\Facture\FactureEcritureComptableService;
use Asnec\Comptabilite\App\Services\Facture\PaiementEcritureComptableService;

class AchatCreditService implements IAchatCreditService
{
    public function __construct(
        protected FactureEcritureComptableService $factureEcritureService,
        protected PaiementEcritureComptableService $paiementEcritureService
    ) {
    }

    public function genererEcritureFacture(Facture $facture): EcritureComptable
    {
        $this->verifierFactureFournisseur($facture);
        return $this->factureEcritureService->genererEcritureComptable($facture);
    }

    public function genererEcritureDecaissement(Paiement $paiement): EcritureComptable
    {
        $this->verifierPaiementFournisseur($paiement);
        return $this->paiementEcritureService->genererEcritureComptable($paiement);
    }

    private function verifierFactureFournisseur(Facture $facture): void
    {
        $facture->loadMissing('tiers');
        if (!$facture->tiers || $facture->tiers->type !== 'FOURNISSEUR') {
            throw new \InvalidArgumentException('La facture doit être associée à un tiers de type FOURNISSEUR.');
        }
    }

    private function verifierPaiementFournisseur(Paiement $paiement): void
    {
        $paiement->loadMissing('tiers');
        if (!$paiement->tiers || $paiement->tiers->type !== 'FOURNISSEUR') {
            throw new \InvalidArgumentException('Le paiement doit concerner un fournisseur.');
        }
    }
}
