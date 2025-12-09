<?php

namespace Asnec\Comptabilite\App\Services\Facture;

use Asnec\Comptabilite\App\Interfaces\Facture\IFactureEtatService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureHistoriqueService;
use Asnec\Comptabilite\App\Models\Facture;
use Illuminate\Support\Facades\DB;

class FactureEtatService implements IFactureEtatService
{
    protected IFactureHistoriqueService $historiqueService;

    public function __construct(IFactureHistoriqueService $historiqueService)
    {
        $this->historiqueService = $historiqueService;
    }

    /**
     * Valider un document par la hiérarchie (validation interne)
     * 
     * Cette méthode valide une facture ou un devis par la hiérarchie interne.
     * Lors de la validation d'une facture (fournisseur ou client), une écriture comptable
     * est automatiquement générée.
     * 
     * Workflow :
     * 1. Vérifie que le document est en brouillon
     * 2. Met à jour l'état de validation interne
     * 3. Si facture fournisseur → Génère l'écriture comptable automatiquement (journal "AC")
     * 4. Si facture client → Génère l'écriture comptable automatiquement (journal "VE")
     * 5. Enregistre l'historique avec référence à l'écriture
     * 
     * @param int $id ID de la facture/devis
     * @param int $userId ID de l'utilisateur validant
     * @return Facture La facture mise à jour
     * @throws \Exception Si le document ne peut pas être validé ou si l'écriture échoue
     * 
     * @see FactureEcritureComptableService Pour la génération de l'écriture comptable
     * @see DOCUMENTATION_GENERATION_ECRITURE_COMPTABLE.md Pour la documentation complète
     */
    public function validateInterne(int $id, int $userId)
    {
        DB::beginTransaction();
        try {
            // Charger les relations nécessaires pour la comptabilisation
            $facture = Facture::with([
                'tiers',
                'facture_prestations.prestation.categoriePrestation',
                'facture_prestations.taxes.taxe',
            ])->findOrFail($id);

            // Vérifier que le document est en brouillon
            if ($facture->etat_validation_interne !== 'brouillon') {
                throw new \Exception('Document déjà validé ou dans un état non modifiable');
            }

            $updateData = [
                'etat_validation_interne' => 'valide_par_hierarchie',
                'date_validation_interne' => now(),
                'validated_by' => $userId,
                'updated_by' => $userId
            ];

            // Si c'est une facture et que date_facture n'est pas encore définie, la définir automatiquement
            if ($facture->type === 'facture' && !$facture->date_facture) {
                $updateData['date_facture'] = now()->format('Y-m-d');
            }

            $facture->update($updateData);

            // Générer l'écriture comptable si c'est une facture (fournisseur ou client)
            $ecritureId = null;
            $ecritureIdentifiant = null;
            
            // Debug: Vérifier les conditions pour la génération d'écriture
            \Log::info('Validation facture - Vérification conditions écriture comptable', [
                'facture_id' => $facture->id,
                'facture_tiers_id' => $facture->tiers_id, // ID du tiers dans la facture
                'facture_type' => $facture->type,
                'tiers_exists' => $facture->tiers ? true : false,
                'tiers_id' => $facture->tiers?->id,
                'tiers_raison_sociale' => $facture->tiers?->raison_sociale,
                'tiers_type' => $facture->tiers?->type, // Colonne 'type' (pas type_tiers)
                'tiers_type_tiers' => $facture->tiers?->type_tiers, // Colonne 'type_tiers'
            ]);
            
            // Générer l'écriture comptable si c'est une facture (fournisseur ou client)
            if ($facture->type === 'facture' 
                && $facture->tiers 
                && in_array($facture->tiers->type, ['FOURNISSEUR', 'CLIENT'])) {
                \Log::info('Validation facture - Conditions remplies, génération de l\'écriture comptable', [
                    'facture_id' => $facture->id,
                    'tiers_type' => $facture->tiers->type,
                ]);
                
                try {
                    $ecritureService = app(\Asnec\Comptabilite\App\Services\Facture\FactureEcritureComptableService::class);
                    $ecriture = $ecritureService->genererEcritureComptable($facture->fresh());
                    
                    $ecritureId = $ecriture->id;
                    $ecritureIdentifiant = $ecriture->identifiant;
                    
                    \Log::info('Validation facture - Écriture comptable créée avec succès', [
                        'facture_id' => $facture->id,
                        'ecriture_id' => $ecritureId,
                        'ecriture_identifiant' => $ecritureIdentifiant,
                    ]);
                    
                    // Logger dans l'historique avec référence à l'écriture
                    $this->historiqueService->log($id, 'validation_interne', [
                        'description' => 'Document validé par la hiérarchie - Écriture comptable créée',
                        'validated_by' => $userId,
                        'ecriture_comptable_id' => $ecritureId,
                        'ecriture_identifiant' => $ecritureIdentifiant,
                    ], $userId);
                } catch (\Exception $e) {
                    // En cas d'erreur de comptabilisation, rollback et relancer l'exception
                    \Log::error('Validation facture - Erreur lors de la création de l\'écriture comptable', [
                        'facture_id' => $facture->id,
                        'erreur' => $e->getMessage(),
                        'trace' => $e->getTraceAsString(),
                    ]);
                    
                    DB::rollBack();
                    throw new \Exception(
                        'Erreur lors de la création de l\'écriture comptable: ' . $e->getMessage(),
                        0,
                        $e
                    );
                }
            } else {
                // Logger sans écriture comptable (devis ou facture client)
                \Log::info('Validation facture - Écriture comptable non générée (conditions non remplies)', [
                    'facture_id' => $facture->id,
                    'raison' => [
                        'type_est_facture' => $facture->type === 'facture',
                        'tiers_existe' => $facture->tiers ? true : false,
                        'tiers_est_fournisseur' => $facture->tiers && $facture->tiers->type === 'FOURNISSEUR',
                    ],
                ]);
                
            $this->historiqueService->log($id, 'validation_interne', [
                'description' => 'Document validé par la hiérarchie',
                'validated_by' => $userId
            ], $userId);
            }

            DB::commit();
            return $facture->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Valider ou refuser un devis par le client (validation externe)
     */
    public function validateExterne(int $id, string $etat, int $userId)
    {
        DB::beginTransaction();
        try {
            $facture = Facture::where('type', 'proforma')->findOrFail($id);

            if (!in_array($etat, ['valide_par_client', 'refuse'])) {
                throw new \InvalidArgumentException("État invalide pour validation externe: {$etat}");
            }

            $facture->update([
                'etat_validation_externe' => $etat,
                'date_validation_externe' => now(),
                'validation_externe_par' => $userId,
                'updated_by' => $userId
            ]);

            // Logger dans l'historique
            $description = $etat === 'valide_par_client' 
                ? 'Devis validé par le client' 
                : 'Devis refusé par le client';
            
            $this->historiqueService->log($id, 'validation_externe', [
                'description' => $description,
                'etat' => $etat,
                'validation_externe_par' => $userId
            ], $userId);

            DB::commit();
            return $facture->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Annuler un document
     */
    public function annuler(int $id, int $userId, ?string $raison = null)
    {
        DB::beginTransaction();
        try {
            $facture = Facture::findOrFail($id);

            $facture->update([
                'etat_validation_interne' => 'annule',
                'date_annulation' => now(),
                'annule_par' => $userId,
                'updated_by' => $userId
            ]);

            // Logger dans l'historique
            $this->historiqueService->log($id, 'annulation', [
                'description' => 'Document annulé' . ($raison ? " - Raison: {$raison}" : ''),
                'raison' => $raison,
                'annule_par' => $userId
            ], $userId);

            DB::commit();
            return $facture->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Archiver un document
     */
    public function archiver(int $id, int $userId)
    {
        DB::beginTransaction();
        try {
            $facture = Facture::findOrFail($id);

            $facture->update([
                'etat_validation_interne' => 'archive',
                'date_archivage' => now(),
                'archive_par' => $userId,
                'updated_by' => $userId
            ]);

            // Logger dans l'historique
            $this->historiqueService->log($id, 'archivage', [
                'description' => 'Document archivé',
                'archive_par' => $userId
            ], $userId);

            DB::commit();
            return $facture->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}

