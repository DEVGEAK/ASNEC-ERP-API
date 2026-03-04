<?php

namespace Asnec\Comptabilite\App\Services\Vente;

use Asnec\Comptabilite\App\Interfaces\Vente\IVenteAvoirClientService;
use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\Paiement;

/**
 * Service Flux 4 — Avoir client.
 *
 * Délègue à AvoirService pour la génération des écritures.
 */
class VenteAvoirClientService implements IVenteAvoirClientService
{
    public function __construct(
        protected \Asnec\Comptabilite\App\Services\AvoirService $avoirService
    ) {
    }

    public function genererEcritureAvoir(Facture $avoir): EcritureComptable
    {
        if (($avoir->tag ?? 'client') !== 'client') {
            throw new \InvalidArgumentException('L\'avoir doit concerner un client (tag=client).');
        }
        return $this->avoirService->genererEcritureAvoirPourFacture($avoir);
    }

    public function genererEcritureImputationAvoir(int $avoirId, int $factureId, float $montantImputation): EcritureComptable
    {
        $result = $this->avoirService->imputerAvoir($avoirId, $factureId, $montantImputation);
        $imputation = \Asnec\Comptabilite\App\Models\AvoirImputation::where('avoir_id', $avoirId)
            ->where('facture_id', $factureId)
            ->latest()
            ->firstOrFail();
        return EcritureComptable::findOrFail($imputation->ecriture_comptable_id);
    }

    public function genererEcritureRemboursement(int $avoirId, Paiement $paiement): EcritureComptable
    {
        $avoir = Facture::findOrFail($avoirId);
        $result = $this->avoirService->rembourserAvoir($avoirId, $paiement->moyen_paiement_id ?? 0, $paiement->journal_id);
        $ecriture = EcritureComptable::where('paiement_id', $result['paiement_id'])->first();
        return $ecriture ?? EcritureComptable::where('facture_id', $avoirId)->where('type_ecriture', 'paiement')->latest()->firstOrFail();
    }
}
