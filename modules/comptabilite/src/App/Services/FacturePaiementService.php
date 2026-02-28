<?php

namespace Asnec\Comptabilite\App\Services\Facture;

use Asnec\Comptabilite\App\Interfaces\Facture\IFacturePaiementService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureCalculService;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\Paiement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class FacturePaiementService implements IFacturePaiementService
{
    protected IFactureCalculService $calculService;

    public function __construct(IFactureCalculService $calculService)
    {
        $this->calculService = $calculService;
    }

    /**
     * Enregistrer un paiement pour une facture
     */
    public function enregistrerPaiement(int $factureId, array $paiementData)
    {
        DB::beginTransaction();
        try {
            $facture = Facture::where('type', 'facture')->findOrFail($factureId);

            // Créer le paiement
            $paiement = Paiement::create([
                'facture_id' => $factureId,
                'montant' => $paiementData['montant'] ?? 0,
                'date_paiement' => $paiementData['date_paiement'] ?? now(),
                'mode_paiement_id' => $paiementData['mode_paiement_id'] ?? null,
                'note' => $paiementData['note'] ?? null,
                'created_by' => Auth::id()
            ]);

            // Recalculer le montant payé de la facture
            $this->updateMontantPaye($facture);

            // Mettre à jour l'état de paiement
            $this->calculService->updateEtatPaiement($factureId);
            
            // Calculer les dates de paiement
            $this->calculService->calculatePaiementDates($factureId);

            DB::commit();
            return $paiement;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Récupérer les paiements d'une facture
     */
    public function getPaiements(int $factureId)
    {
        $facture = Facture::findOrFail($factureId);
        return $facture->paiments()->orderBy('date_paiement', 'desc')->get();
    }

    /**
     * Annuler un paiement
     */
    public function annulerPaiement(int $paiementId): bool
    {
        DB::beginTransaction();
        try {
            $paiement = Paiement::findOrFail($paiementId);
            $factureId = $paiement->facture_id;
            
            $paiement->delete();

            // Recalculer le montant payé
            $facture = Facture::findOrFail($factureId);
            $this->updateMontantPaye($facture);
            
            // Mettre à jour l'état de paiement
            $this->calculService->updateEtatPaiement($factureId);
            $this->calculService->calculatePaiementDates($factureId);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Mettre à jour le montant payé d'une facture
     */
    private function updateMontantPaye(Facture $facture)
    {
        $montantPaye = $facture->paiments()
            ->whereNull('deleted_at')
            ->sum('montant');

        $facture->update([
            'montant_paye' => $montantPaye,
            'montant_restant' => ($facture->montant_a_payer ?? 0) - $montantPaye
        ]);
    }
}

