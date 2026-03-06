<?php

namespace Asnec\Comptabilite\App\Services\Vente;

use Asnec\Comptabilite\App\Interfaces\Vente\IVenteCreditService;
use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\Paiement;
use Asnec\Comptabilite\App\Services\Facture\FactureEcritureComptableService;
use Asnec\Comptabilite\App\Services\Facture\PaiementEcritureComptableService;

/**
 * Service Flux 1 — Vente à crédit.
 *
 * Délègue à FactureEcritureComptableService et PaiementEcritureComptableService
 * en vérifiant que la facture/paiement concerne un client.
 */
class VenteCreditService implements IVenteCreditService
{
    public function __construct(
        protected FactureEcritureComptableService $factureEcritureService,
        protected PaiementEcritureComptableService $paiementEcritureService
    ) {
    }

    public function genererEcritureFacture(Facture $facture): EcritureComptable
    {
        $this->verifierFactureClient($facture);
        return $this->factureEcritureService->genererEcritureComptable($facture);
    }

    public function genererEcritureEncaissement(Paiement $paiement): EcritureComptable
    {
        $this->verifierPaiementClient($paiement);
        return $this->paiementEcritureService->genererEcritureComptable($paiement);
    }

    private function verifierFactureClient(Facture $facture): void
    {
        $facture->loadMissing('tiers');
        if (!$facture->tiers) {
            throw new \InvalidArgumentException('La facture doit être associée à un tiers pour une vente à crédit.');
        }
        $type = $facture->tiers->type ?? $facture->tiers->type_tiers ?? null;
        if (!in_array($type, ['CLIENT', 'PROSPECT'], true)) {
            throw new \InvalidArgumentException('La facture doit être associée à un tiers de type CLIENT ou PROSPECT pour une vente à crédit.');
        }
    }

    private function verifierPaiementClient(Paiement $paiement): void
    {
        $paiement->loadMissing('tiers');
        if (!$paiement->tiers || $paiement->tiers->type !== 'CLIENT') {
            throw new \InvalidArgumentException('Le paiement doit concerner un client.');
        }
    }
}
