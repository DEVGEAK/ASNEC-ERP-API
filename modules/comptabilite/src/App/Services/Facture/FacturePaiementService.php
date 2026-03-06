<?php

namespace Asnec\Comptabilite\App\Services\Facture;

use Asnec\Comptabilite\App\Interfaces\Facture\IFacturePaiementService;
use Asnec\Comptabilite\App\Interfaces\Vente\IVenteCreditService;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\Paiement;
use Asnec\Comptabilite\App\Services\Facture\PaiementEcritureComptableService;
use Asnec\Facturation\App\Interfaces\IFacturationCalculService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class FacturePaiementService implements IFacturePaiementService
{
    protected IFacturationCalculService $calculService;
    protected PaiementEcritureComptableService $ecritureService;
    protected IVenteCreditService $venteCreditService;

    public function __construct(
        IFacturationCalculService $calculService,
        PaiementEcritureComptableService $ecritureService,
        IVenteCreditService $venteCreditService
    ) {
        $this->calculService = $calculService;
        $this->ecritureService = $ecritureService;
        $this->venteCreditService = $venteCreditService;
    }

    /**
     * Enregistrer un paiement pour une facture
     * 
     * Crée le paiement, met à jour la facture, et génère automatiquement
     * l'écriture comptable associée.
     */
    public function enregistrerPaiement(int $factureId, array $paiementData)
    {
        DB::beginTransaction();
        try {
            // Log pour déboguer
            Log::info('Enregistrement paiement - Données reçues', [
                'facture_id' => $factureId,
                'paiement_data' => $paiementData,
            ]);

            // Ne payer que les factures de type 'facture' (pas les devis/proforma)
            // Inclure aussi les factures soft-deleted pour permettre l'accès à l'historique
            $facture = Facture::withTrashed()->where('type', 'facture')->findOrFail($factureId);
            
            // Charger les relations nécessaires
            $facture->load(['tiers', 'moyenPaiement']);

            // Log pour déboguer
            Log::info('Facture chargée', [
                'facture_id' => $facture->id,
                'facture_moyen_paiement_id' => $facture->moyen_paiement_id,
            ]);

            // Déterminer le type de paiement selon le type de facture
            // Si la facture est une facture client (tiers type CLIENT), le paiement est entrant
            // Si la facture est une facture fournisseur (tiers type FOURNISSEUR), le paiement est sortant
            $typePaiement = 'entrant'; // Par défaut
            if ($facture->tiers && $facture->tiers->type === 'FOURNISSEUR') {
                $typePaiement = 'sortant';
            }

            // Utiliser le moyen de paiement dans l'ordre de priorité :
            // 1. Depuis les données du paiement (priorité)
            // 2. Depuis la facture
            // 3. null si aucun n'est fourni
            $moyenPaiementId = $paiementData['moyen_paiement_id'] 
                ?? $paiementData['mode_paiement_id'] // Compatibilité avec l'ancien nom
                ?? $facture->moyen_paiement_id 
                ?? null;

            // Log pour déboguer
            Log::info('Moyen de paiement déterminé', [
                'moyen_paiement_id' => $moyenPaiementId,
                'depuis_paiement_data' => isset($paiementData['moyen_paiement_id']) || isset($paiementData['mode_paiement_id']),
                'depuis_facture' => !empty($facture->moyen_paiement_id),
            ]);
            
            // Déterminer le journal_id automatiquement :
            // 1. Depuis le moyen de paiement sélectionné (priorité)
            // 2. Depuis le moyen de paiement de la facture
            // 3. Depuis la facture directement (si elle a un journal_id)
            // 4. Depuis les données fournies en dernier recours
            $journalId = null;
            
            if ($moyenPaiementId) {
                // Charger le moyen de paiement pour récupérer son journal_id
                $moyenPaiement = \Asnec\Comptabilite\App\Models\MoyenPaiement::find($moyenPaiementId);
                if ($moyenPaiement && $moyenPaiement->journal_id) {
                    $journalId = $moyenPaiement->journal_id;
                }
            }
            
            // Si pas de journal depuis le moyen de paiement, essayer depuis la facture
            if (!$journalId && $facture->journal_id) {
                $journalId = $facture->journal_id;
            }
            
            // En dernier recours, utiliser celui fourni dans les données
            if (!$journalId && isset($paiementData['journal_id'])) {
                $journalId = $paiementData['journal_id'];
            }
            
            // Créer le paiement
            $paiement = Paiement::create([
                'ref' => $paiementData['ref'] ?? null,
                'facture_id' => $factureId,
                'moyen_paiement_id' => $moyenPaiementId,
                'date_paiement' => $paiementData['date_paiement'] ?? now(),
                'created_by' => Auth::id(),
                'tiers_id' => $facture->tiers_id,
                'journal_id' => $journalId,
                'etat' => $paiementData['etat'] ?? 'brouillon',
                'entreprise_id' => $facture->tiers->entreprise_id ?? null,
                'type' => $typePaiement,
                'montant' => $paiementData['montant'] ?? 0,
                'mode' => $paiementData['mode'] ?? 'NA',
                'note' => $paiementData['note'] ?? null,
                'updated_by' => Auth::id(),
            ]);

            // Générer l'écriture comptable automatiquement
            // Seulement si le moyen de paiement est configuré
            if ($moyenPaiementId) {
                try {
                    // Pour les factures clients (vente à crédit), utiliser IVenteCreditService (Client C, Banque D)
                    if ($typePaiement === 'entrant' && $facture->tiers && in_array($facture->tiers->type ?? null, ['CLIENT', 'PROSPECT'], true)) {
                        $ecriture = $this->venteCreditService->genererEcritureEncaissement($paiement);
                    } else {
                        // Fournisseur ou autre : écriture générique
                        $ecriture = $this->ecritureService->genererEcritureComptable($paiement);
                    }
                    Log::info('Écriture comptable générée automatiquement pour le paiement', [
                        'paiement_id' => $paiement->id,
                        'facture_id' => $factureId,
                        'ecriture_id' => $ecriture->id,
                        'moyen_paiement_id' => $moyenPaiementId,
                    ]);
                } catch (\Exception $e) {
                    // Log l'erreur avec tous les détails
                    Log::error('Impossible de générer l\'écriture comptable pour le paiement', [
                        'paiement_id' => $paiement->id,
                        'facture_id' => $factureId,
                        'moyen_paiement_id' => $moyenPaiementId,
                        'tiers_id' => $paiement->tiers_id,
                        'type' => $paiement->type,
                        'montant' => $paiement->montant,
                        'erreur' => $e->getMessage(),
                        'fichier' => $e->getFile(),
                        'ligne' => $e->getLine(),
                        'trace' => $e->getTraceAsString(),
                    ]);
                    // Relancer l'exception pour que l'utilisateur voie l'erreur
                    throw new \Exception(
                        'Impossible de générer l\'écriture comptable : ' . $e->getMessage() . 
                        '. Veuillez vérifier la configuration du moyen de paiement, du journal comptable et des comptes.',
                        $e->getCode(),
                        $e
                    );
                }
            } else {
                $message = 'Écriture comptable non générée : moyen de paiement non configuré. ' .
                          'Veuillez configurer un moyen de paiement sur la facture ou lors de l\'enregistrement du paiement.';
                Log::warning($message, [
                    'paiement_id' => $paiement->id,
                    'facture_id' => $factureId,
                ]);
                throw new \Exception($message);
            }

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
        // Inclure aussi les factures soft-deleted pour permettre l'accès à l'historique
        $facture = Facture::withTrashed()->findOrFail($factureId);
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
            // Inclure aussi les factures soft-deleted pour permettre l'accès à l'historique
            $facture = Facture::withTrashed()->findOrFail($factureId);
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
        $montantPaye = Paiement::where('facture_id', $facture->id)
            ->whereNull('deleted_at')
            ->sum('montant');

        $facture->update([
            'montant_paye' => $montantPaye,
            'montant_restant' => ($facture->montant_a_payer ?? 0) - $montantPaye
        ]);
    }
}

