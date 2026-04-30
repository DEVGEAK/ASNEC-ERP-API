<?php

namespace Asnec\Comptabilite\App\Services\Vente;

use Asnec\Comptabilite\App\Interfaces\Vente\IVenteComptantService;
use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\Paiement;
use Asnec\Comptabilite\App\Services\Facture\FactureEcritureComptableService;
use Asnec\Comptabilite\App\Services\Facture\PaiementEcritureComptableService;

/**
 * Service Flux 2 — Vente au comptant.
 *
 * Génère facture + encaissement en une opération.
 */
class VenteComptantService implements IVenteComptantService
{
    public function __construct(
        protected FactureEcritureComptableService $factureEcritureService,
        protected PaiementEcritureComptableService $paiementEcritureService
    ) {
    }

    public function genererEcrituresFactureEtEncaissement(Facture $facture, Paiement $paiement): array
    {
        $facture->loadMissing('tiers');
        if (!$facture->tiers || !in_array($facture->tiers->type, ['CLIENT', 'PROSPECT'])) {
            throw new \InvalidArgumentException('La facture doit être associée à un tiers de type CLIENT.');
        }
        $paiement->loadMissing('tiers');
        if (!$paiement->tiers || !in_array($paiement->tiers->type, ['CLIENT', 'PROSPECT'])) {
            throw new \InvalidArgumentException('Le paiement doit concerner un client.');
        }

        $ecritureFacture = $this->factureEcritureService->genererEcritureComptable($facture);
        $ecriturePaiement = $this->paiementEcritureService->genererEcritureComptable($paiement);

        return [
            'facture' => $ecritureFacture,
            'paiement' => $ecriturePaiement,
        ];
    }
}
