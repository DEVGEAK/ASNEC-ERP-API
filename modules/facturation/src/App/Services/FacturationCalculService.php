<?php

namespace Asnec\Facturation\App\Services;

use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\FacturePrestation;
use Asnec\Comptabilite\App\Models\FacturePrestationTaxe;
use Asnec\Facturation\App\Interfaces\IFacturationCalculService;

class FacturationCalculService implements IFacturationCalculService
{
    public function recalculateMontants(int $factureId)
    {
        $facture = Facture::findOrFail($factureId);
        $prestations = FacturePrestation::where('facture_id', $facture->id)->get();

        $montantHT = 0;
        $montantTVA = 0;

        foreach ($prestations as $prestation) {
            $montantLigne = $prestation->montant_prestation * $prestation->quantity;
            $montantHT += $montantLigne;
            $montantTVA += $this->calculateTaxesForPrestation($prestation->id);
        }

        // La réduction impacte la base HT avant le calcul des taxes
        $montantReduction = $facture->montant_reduction ?? 0;
        $montantHTNet = max(0, $montantHT - $montantReduction);
        $ratio = $montantHT > 0 ? $montantHTNet / $montantHT : 1;
        $montantTVANet = $montantTVA * $ratio;
        $montantAPayer = $montantHTNet + $montantTVANet;

        $tauxAssurance = $facture->taux_assurance ?? 0;
        $partAssureur = 0;
        $partClient = $montantAPayer;

        if ($tauxAssurance > 0 && $facture->taux_applicable !== 'standard') {
            $partAssureur = ($montantAPayer * $tauxAssurance) / 100;
            $partClient = $montantAPayer - $partAssureur;
        }

        $facture->update([
            'montant_ht' => round($montantHT, 2),
            'montant_tva' => round($montantTVANet, 2),
            'montant_ttc' => round($montantAPayer, 2),
            'montant_total' => round($montantAPayer, 2),
            'montant_a_payer' => round($montantAPayer, 2),
            'montant_restant' => round($montantAPayer - ($facture->montant_paye ?? 0), 2),
            'part_assureur' => round($partAssureur, 2),
            'part_client' => round($partClient, 2),
        ]);

        return $facture;
    }

    public function updateEtatPaiement(int $factureId)
    {
        $facture = Facture::findOrFail($factureId);

        if ($facture->type !== 'facture') {
            return $facture;
        }

        $montantAPayer = $facture->montant_a_payer ?? 0;
        $montantPaye = $facture->montant_paye ?? 0;
        $nouvelEtat = 'non_paye';

        if ($montantPaye < 0) {
            $nouvelEtat = 'rembourse';
        } elseif ($montantPaye >= $montantAPayer && $montantAPayer > 0) {
            $nouvelEtat = 'paye';
        } elseif ($montantPaye > 0) {
            $nouvelEtat = 'partiel';
        }

        $facture->update([
            'etat_paiement' => $nouvelEtat,
        ]);

        return $facture;
    }

    public function calculatePaiementDates(int $factureId)
    {
        $facture = Facture::findOrFail($factureId);

        $paiements = $facture->paiments()
            ->whereNotNull('date_paiement')
            ->orderBy('date_paiement', 'asc')
            ->get();

        if ($paiements->isEmpty()) {
            $facture->update([
                'date_premier_paiement' => null,
                'date_paiement_complet' => null,
            ]);

            return $facture;
        }

        $premierPaiement = $paiements->first();
        $datePremierPaiement = $premierPaiement->date_paiement ?? $premierPaiement->created_at;
        $montantAPayer = $facture->montant_a_payer ?? 0;
        $montantPaye = $facture->montant_paye ?? 0;
        $datePaiementComplet = null;

        if ($montantPaye >= $montantAPayer && $montantAPayer > 0) {
            $montantCumule = 0;

            foreach ($paiements as $paiement) {
                $montantCumule += $paiement->montant ?? 0;
                if ($montantCumule >= $montantAPayer) {
                    $datePaiementComplet = $paiement->date_paiement ?? $paiement->created_at;
                    break;
                }
            }

            if ($paiements->count() === 1 && $datePaiementComplet === null) {
                $datePaiementComplet = $datePremierPaiement;
            }
        }

        $facture->update([
            'date_premier_paiement' => $datePremierPaiement,
            'date_paiement_complet' => $datePaiementComplet,
        ]);

        return $facture;
    }

    private function calculateTaxesForPrestation(int $prestationId): float
    {
        $taxes = FacturePrestationTaxe::where('facture_prestation_id', $prestationId)->get();

        if ($taxes->isEmpty()) {
            return 0;
        }

        return $taxes->sum('montant_taxe');
    }
}
