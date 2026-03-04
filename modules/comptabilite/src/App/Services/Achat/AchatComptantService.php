<?php

namespace Asnec\Comptabilite\App\Services\Achat;

use Asnec\Comptabilite\App\Interfaces\Achat\IAchatComptantService;
use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\Paiement;
use Asnec\Comptabilite\App\Services\Facture\FactureEcritureComptableService;
use Asnec\Comptabilite\App\Services\Facture\PaiementEcritureComptableService;

class AchatComptantService implements IAchatComptantService
{
    public function __construct(
        protected FactureEcritureComptableService $factureEcritureService,
        protected PaiementEcritureComptableService $paiementEcritureService
    ) {
    }

    public function genererEcrituresFactureEtDecaissement(Facture $facture, Paiement $paiement): array
    {
        $facture->loadMissing('tiers');
        if (!$facture->tiers || $facture->tiers->type !== 'FOURNISSEUR') {
            throw new \InvalidArgumentException('La facture doit être associée à un tiers de type FOURNISSEUR.');
        }
        $paiement->loadMissing('tiers');
        if (!$paiement->tiers || $paiement->tiers->type !== 'FOURNISSEUR') {
            throw new \InvalidArgumentException('Le paiement doit concerner un fournisseur.');
        }

        $ecritureFacture = $this->factureEcritureService->genererEcritureComptable($facture);
        $ecriturePaiement = $this->paiementEcritureService->genererEcritureComptable($paiement);

        return [
            'facture' => $ecritureFacture,
            'paiement' => $ecriturePaiement,
        ];
    }
}
