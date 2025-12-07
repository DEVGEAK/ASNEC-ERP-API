<?php

namespace Asnec\Comptabilite\App\Services\Facture;

use Asnec\Comptabilite\App\Interfaces\Facture\IFactureCalculService;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\FacturePrestation;
use Asnec\Comptabilite\App\Models\FacturePrestationTaxe;
use Illuminate\Support\Facades\DB;

class FactureCalculService implements IFactureCalculService
{
    /**
     * Recalculer les montants d'un document (HT, TVA, TTC)
     */
    public function recalculateMontants(int $factureId)
    {
        $facture = Facture::findOrFail($factureId);
        $prestations = FacturePrestation::where('facture_id', $facture->id)->get();

        $montantHT = 0;
        $montantTVA = 0;
        $montantTotal = 0;

        // Calculer le montant HT et TVA pour chaque prestation
        foreach ($prestations as $prestation) {
            $montantLigne = $prestation->montant_prestation * $prestation->quantity;
            $montantHT += $montantLigne;

            // Calculer les taxes depuis la table pivot
            $montantTaxesLigne = $this->calculateTaxesForPrestation($prestation->id);
            $montantTVA += $montantTaxesLigne;
        }

        $montantTotal = $montantHT + $montantTVA;
        $montantReduction = $facture->montant_reduction ?? 0;
        $montantAPayer = $montantTotal - $montantReduction;

        // Calculer les parts assureur/client si applicable
        $tauxAssurance = $facture->taux_assurance ?? 0;
        $partAssureur = 0;
        $partClient = $montantAPayer;

        if ($tauxAssurance > 0 && $facture->taux_applicable !== 'standard') {
            $partAssureur = ($montantAPayer * $tauxAssurance) / 100;
            $partClient = $montantAPayer - $partAssureur;
        }

        $facture->update([
            'montant_ht' => round($montantHT, 2),
            'montant_tva' => round($montantTVA, 2),
            'montant_ttc' => round($montantTotal, 2),
            'montant_total' => round($montantTotal, 2),
            'montant_a_payer' => round($montantAPayer, 2),
            'montant_restant' => round($montantAPayer - ($facture->montant_paye ?? 0), 2),
            'part_assureur' => round($partAssureur, 2),
            'part_client' => round($partClient, 2),
        ]);

        return $facture;
    }

    /**
     * Calculer et mettre à jour l'état de paiement
     */
    public function updateEtatPaiement(int $factureId)
    {
        $facture = Facture::findOrFail($factureId);
        
        // Seulement pour les factures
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
            'etat_paiement' => $nouvelEtat
        ]);

        return $facture;
    }

    /**
     * Calculer les dates de paiement
     */
    public function calculatePaiementDates(int $factureId)
    {
        $facture = Facture::findOrFail($factureId);
        
        // Récupérer les paiements depuis la table paiements
        $paiements = $facture->paiments()
            ->whereNotNull('date_paiement')
            ->orderBy('date_paiement', 'asc')
            ->get();

        if ($paiements->isEmpty()) {
            $facture->update([
                'date_premier_paiement' => null,
                'date_paiement_complet' => null
            ]);
            return $facture;
        }

        $premierPaiement = $paiements->first();
        $datePremierPaiement = $premierPaiement->date_paiement ?? $premierPaiement->created_at;

        // Vérifier si le paiement est complet
        $montantAPayer = $facture->montant_a_payer ?? 0;
        $montantPaye = $facture->montant_paye ?? 0;
        
        $datePaiementComplet = null;
        if ($montantPaye >= $montantAPayer && $montantAPayer > 0) {
            // Trouver la date où le paiement est devenu complet
            $montantCumule = 0;
            foreach ($paiements as $paiement) {
                $montantCumule += $paiement->montant ?? 0;
                if ($montantCumule >= $montantAPayer) {
                    $datePaiementComplet = $paiement->date_paiement ?? $paiement->created_at;
                    break;
                }
            }
            
            // Si un seul paiement et qu'il couvre tout, les deux dates sont identiques
            if ($paiements->count() === 1 && $datePaiementComplet === null) {
                $datePaiementComplet = $datePremierPaiement;
            }
        }

        $facture->update([
            'date_premier_paiement' => $datePremierPaiement,
            'date_paiement_complet' => $datePaiementComplet
        ]);

        return $facture;
    }

    /**
     * Calculer le montant total des taxes pour une prestation
     * 
     * @param int $prestationId ID de la prestation
     * @return float Montant total des taxes (parentes + enfants)
     */
    private function calculateTaxesForPrestation(int $prestationId): float
    {
        $taxes = FacturePrestationTaxe::where('facture_prestation_id', $prestationId)->get();
        
        if ($taxes->isEmpty()) {
            return 0;
        }
        
        // Somme de tous les montants de taxes (parentes + enfants)
        return $taxes->sum('montant_taxe');
    }
}

