<?php

namespace Asnec\Comptabilite\App\Services\Facture;

use Asnec\Comptabilite\App\Interfaces\Facture\IFactureValidationWorkflowService;
use Asnec\Comptabilite\App\Interfaces\Vente\IVenteCreditService;
use Asnec\Comptabilite\App\Interfaces\Achat\IAchatCreditService;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\NumeroFacture\Facades\NumeroFacture;
use Asnec\Facturation\App\Interfaces\IFacturationHistoriqueService;
use Illuminate\Support\Facades\DB;

class FactureValidationWorkflowService implements IFactureValidationWorkflowService
{
    public function __construct(
        protected IFacturationHistoriqueService $historiqueService,
        protected IVenteCreditService $venteCreditService,
        protected IAchatCreditService $achatCreditService
    ) {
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
     * @see IVenteCreditService Facture client (vente à crédit)
     * @see IAchatCreditService Facture fournisseur (achat à crédit)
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

            // Mémoriser si c'était un proforma avant la conversion
            $wasProforma = $facture->type === 'proforma';

            $updateData = [
                'etat_validation_interne' => 'valide_par_hierarchie',
                'date_validation_interne' => now(),
                'validated_by' => $userId,
                'updated_by' => $userId
            ];

            // Corriger le tag si incohérent : facture avec tiers fournisseur mais tag=client (ex. création depuis fournisseurs)
            if ($facture->tiers_id && $facture->tiers) {
                $tiers = $facture->tiers;
                $isTiersFournisseur = ($tiers->type ?? $tiers->type_tiers ?? null) === 'FOURNISSEUR'
                    || (method_exists($tiers, 'hasStatutActif') && $tiers->hasStatutActif('FOURNISSEUR'));
                if ($isTiersFournisseur && ($facture->tag !== 'fournisseur')) {
                    $updateData['tag'] = 'fournisseur';
                }
            }

            // Si c'est un proforma, le convertir en facture lors de la validation
            if ($wasProforma) {
                $updateData['type'] = 'facture';

                // Générer le numéro de facture si non défini
                // Passer false pour utiliser la transaction existante
                if (!$facture->numero_facture) {
                    $updateData['numero_facture'] = NumeroFacture::generateNumeroFacture(false);
                }

                // Mettre à jour les statuts pour une facture
                $updateData['statut_envoie_facture'] = 'en_attente';
                $updateData['etat_paiement'] = 'non_paye';
                // Mettre à null les statuts spécifiques aux devis
                $updateData['statut_envoie_devis'] = null;
                $updateData['etat_validation_externe'] = null;
            }

            // Si c'est une facture (peut-être convertie par acompte) sans numero_facture, le générer
            // Ce cas peut se produire si la facture a été convertie de proforma en facture lors du paiement par acompte
            if ($facture->type === 'facture' && !$facture->numero_facture) {
                $updateData['numero_facture'] = NumeroFacture::generateNumeroFacture(false);
            }

            // Si c'est une facture (ou un proforma converti) et que date_facture n'est pas encore définie, la définir automatiquement
            if (($facture->type === 'facture' || $wasProforma) && !$facture->date_facture) {
                $updateData['date_facture'] = now()->format('Y-m-d');
            }

            $facture->update($updateData);

            // Recharger la facture avec les relations nécessaires pour avoir le type mis à jour
            $facture = Facture::with([
                'tiers',
                'lead',
                'facture_prestations.prestation.categoriePrestation',
                'facture_prestations.taxes.taxe',
            ])->findOrFail($id);

            // Facture client issue du CRM sans tiers : créer/lier un tiers à partir du lead, puis marquer lead et opportunité comme gagnés
            if ($facture->type === 'facture' && $facture->tag === 'client' && !$facture->tiers && $facture->lead_id) {
                $lead = $facture->lead;
                if ($lead && class_exists(\Asnec\Crm\App\Services\TiersService::class)) {
                    $tiersService = app(\Asnec\Crm\App\Services\TiersService::class);
                    $tiers = $tiersService->ensureClientFromLead($lead);
                    $facture->update(['tiers_id' => $tiers->id]);
                    $facture = Facture::with([
                        'tiers',
                        'facture_prestations.prestation.categoriePrestation',
                        'facture_prestations.taxes.taxe',
                    ])->findOrFail($id);

                    // Raison de gain : celle dont l'id est 1
                    $raisonGagne = class_exists(\Asnec\Crm\App\Models\RaisonGagne::class)
                        ? \Asnec\Crm\App\Models\RaisonGagne::find(1)
                        : null;

                    // Marquer le lead comme gagné
                    $leadUpdate = [
                        'etat_lead' => 'GAGNE',
                        'date_derniere_interaction' => now(),
                    ];
                    if ($raisonGagne) {
                        $leadUpdate['raison_gagne_id'] = $raisonGagne->id;
                        $leadUpdate['raison_perte_id'] = null;
                    }
                    $lead->update($leadUpdate);

                    // Marquer l'opportunité (proposition commerciale liée) comme gagnée si présente
                    if ($facture->opportunite_id && class_exists(\Asnec\Crm\App\Services\OpportuniteService::class)) {
                        if ($raisonGagne) {
                            $opportuniteService = app(\Asnec\Crm\App\Services\OpportuniteService::class);
                            $opportuniteService->gagnerOpportunite($facture->opportunite_id, [
                                'raison_gagne_id' => $raisonGagne->id,
                                'budget_valide' => $facture->montant_ttc ?? $facture->montant_total ?? $facture->montant_ht,
                            ]);
                        } else {
                            // Pas de raison de gain active : on met juste l'étape à GAGNE et budget_valide
                            $opportunite = \Asnec\Crm\App\Models\Opportunite::find($facture->opportunite_id);
                            if ($opportunite) {
                                $opportunite->update([
                                    'etape_pipeline' => 'GAGNE',
                                    'probabilite' => 100,
                                    'date_cloture_reelle' => now(),
                                    'budget_valide' => $facture->montant_ttc ?? $facture->montant_total ?? $opportunite->budget_valide ?? $opportunite->budget_estimatif,
                                ]);
                            }
                        }
                    }
                }
            }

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

            // Décider si facture client (vente) ou fournisseur (achat) : priorité au tag, sinon au type du tiers
            $tiersType = $facture->tiers ? ($facture->tiers->type ?? $facture->tiers->type_tiers ?? null) : null;
            $isClient = ($facture->tag === 'client') || ($tiersType && in_array($tiersType, ['CLIENT', 'PROSPECT'], true));
            $isFournisseur = ($facture->tag === 'fournisseur') || ($tiersType === 'FOURNISSEUR');

            // Générer l'écriture comptable via les flux Vente/Achat (même chemin que les routes manuelles)
            if ($facture->type === 'facture' && $facture->tiers && ($isClient || $isFournisseur)) {
                \Log::info('Validation facture - Conditions remplies, génération de l\'écriture comptable', [
                    'facture_id' => $facture->id,
                    'tag' => $facture->tag,
                    'tiers_type' => $facture->tiers->type,
                ]);

                try {
                    $factureFresh = $facture->fresh();
                    $ecriture = $isClient
                        ? $this->venteCreditService->genererEcritureFacture($factureFresh)
                        : $this->achatCreditService->genererEcritureFacture($factureFresh);

                    $ecritureId = $ecriture->id;
                    $ecritureIdentifiant = $ecriture->identifiant;

                    \Log::info('Validation facture - Écriture comptable créée avec succès', [
                        'facture_id' => $facture->id,
                        'ecriture_id' => $ecritureId,
                        'ecriture_identifiant' => $ecritureIdentifiant,
                    ]);

                    // Logger dans l'historique avec référence à l'écriture
                    $description = $wasProforma
                        ? 'Devis validé par la hiérarchie, converti en facture - Écriture comptable créée'
                        : 'Document validé par la hiérarchie - Écriture comptable créée';

                    $this->historiqueService->log($id, 'validation_interne', [
                        'description' => $description,
                        'validated_by' => $userId,
                        'ecriture_comptable_id' => $ecritureId,
                        'ecriture_identifiant' => $ecritureIdentifiant,
                        'converted_to_facture' => $wasProforma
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
                // Logger sans écriture comptable (conditions non remplies)
                \Log::info('Validation facture - Écriture comptable non générée (conditions non remplies)', [
                    'facture_id' => $facture->id,
                    'raison' => [
                        'type_est_facture' => $facture->type === 'facture',
                        'tiers_existe' => $facture->tiers ? true : false,
                        'tag' => $facture->tag,
                        'tiers_type' => $facture->tiers?->type,
                    ],
                ]);

            // Message de description selon si conversion ou non
            $description = $wasProforma
                ? 'Devis validé par la hiérarchie et converti en facture'
                : 'Document validé par la hiérarchie';

            $this->historiqueService->log($id, 'validation_interne', [
                'description' => $description,
                'validated_by' => $userId,
                'converted_to_facture' => $wasProforma
            ], $userId);
            }

            DB::commit();

            // Recharger la facture avec les écritures comptables pour que le frontend les affiche immédiatement
            $facture = $facture->fresh();
            $facture->load([
                'ecritureComptable.lignes.compte',
                'ecritureComptable.journal',
                'ecrituresComptables.lignes.compte',
                'ecrituresComptables.journal',
            ]);
            return $facture;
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
