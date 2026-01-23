<?php

namespace Asnec\Comptabilite\App\Services\Facture;

use Asnec\Comptabilite\App\Interfaces\Facture\IFactureCreationService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFacturePrestationService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureCalculService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureHistoriqueService;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\NumeroFacture\Facades\NumeroFacture;
use Asnec\Crm\App\Models\Opportunite;
use Asnec\Crm\App\Models\Lead;
use Asnec\Crm\App\Models\HistoriqueOpportunite;
use Asnec\Crm\App\Models\HistoriqueLead;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class FactureCreationService implements IFactureCreationService
{
    protected IFacturePrestationService $prestationService;
    protected IFactureCalculService $calculService;
    protected IFactureHistoriqueService $historiqueService;

    public function __construct(
        IFacturePrestationService $prestationService,
        IFactureCalculService $calculService,
        IFactureHistoriqueService $historiqueService
    ) {
        $this->prestationService = $prestationService;
        $this->calculService = $calculService;
        $this->historiqueService = $historiqueService;
    }

    /**
     * Créer un nouveau document (devis ou facture)
     * 
     * @param array $data Données du document
     * @param string $type Type de document ('proforma' ou 'facture'). Par défaut: 'proforma'
     */
    public function create(array $data, string $type = 'proforma')
    {
        DB::beginTransaction();
        try {
            // Validation du type
            if (!in_array($type, ['proforma', 'facture'])) {
                throw new \InvalidArgumentException("Type invalide: {$type}. Doit être 'proforma' ou 'facture'");
            }

            // Générer un code unique si non fourni
            if (!isset($data['code'])) {
                $data['code'] = $this->generateCode($type);
            }

            // Générer le numéro de facture ou devis automatiquement selon le type
            // Passer false pour utiliser la transaction existante au lieu d'en créer une nouvelle
            if ($type === 'facture') {
                // Pour les factures : générer numero_facture et s'assurer que numero_devis est null
                if (!isset($data['numero_facture'])) {
                    $data['numero_facture'] = NumeroFacture::generateNumeroFacture(false);
                }
                $data['numero_devis'] = null; // Toujours null pour les factures
            } elseif ($type === 'proforma') {
                // Pour les devis : générer numero_devis et s'assurer que numero_facture est null
                if (!isset($data['numero_devis'])) {
                    $data['numero_devis'] = NumeroFacture::generateNumeroDevis(false);
                }
                $data['numero_facture'] = null; // Toujours null pour les devis
            }

            // Initialiser les statuts selon le type
            $statuts = $this->initializeStatuts($type, $data);

            // Déterminer automatiquement le tag en fonction du type de tiers
            // Utiliser le tag fourni dans les données s'il existe, sinon le déterminer automatiquement
            $tag = $data['tag'] ?? null;
            if (empty($tag) && !empty($data['tiers_id'])) {
                $tiers = \Asnec\Crm\App\Models\Tiers::find($data['tiers_id']);
                if ($tiers) {
                    $tag = in_array($tiers->type, ['CLIENT', 'PROSPECT']) ? 'client' : 'fournisseur';
                }
            }

            // Créer le document
            $facture = Facture::create(array_merge([
                'opportunite_id' => $data['opportunite_id'] ?? null,
                'lead_id' => $data['lead_id'] ?? null,
                'tiers_id' => $data['tiers_id'] ?? null,
                'tag' => $tag,
                'patient_id' => $data['patient_id'] ?? null,
                'reception_id' => $data['reception_id'] ?? null,
                'type' => $type,
                'taux_applicable' => $data['taux_applicable'] ?? 'standard',
                'date_proposition' => $data['date_proposition'] ?? ($type === 'proforma' ? now()->format('Y-m-d') : null),
                // date_facture sera renseignée automatiquement lors de la validation pour les factures
                'date_facture' => $data['date_facture'] ?? null,
                'date_echeance' => $data['date_echeance'] ?? null,
                'duree_validite' => $data['duree_validite'] ?? ($type === 'proforma' ? 30 : null),
                'mode_reglement_id' => $data['mode_reglement_id'] ?? null,
                'condition_reglement_id' => $data['condition_reglement_id'] ?? null,
                'moyen_paiement_id' => $data['moyen_paiement_id'] ?? null,
                'date_expedition' => $data['date_expedition'] ?? null,
                'date_livraison' => $data['date_livraison'] ?? null,
                'taux_assurance' => $data['taux_assurance'] ?? 0,
                'montant_reduction' => $data['montant_reduction'] ?? 0,
                'note_public' => $data['note_public'] ?? null,
                'note_privee' => $data['note_privee'] ?? null,
                'titre' => $data['titre'] ?? null,
                'code' => $data['code'],
                'numero_facture' => $data['numero_facture'] ?? null,
                'numero_devis' => $data['numero_devis'] ?? null,
                'montant_total' => 0,
                'montant_ht' => 0,
                'montant_tva' => 0,
                'montant_ttc' => 0,
                'montant_a_payer' => 0,
                'montant_paye' => 0,
                'montant_restant' => 0,
                'part_assureur' => 0,
                'part_client' => 0,
                'created_by' => Auth::id()
            ], $statuts));

            // Ajouter les prestations si fournies
            if (isset($data['prestations']) && is_array($data['prestations'])) {
                foreach ($data['prestations'] as $prestation) {
                    $this->prestationService->addPrestation($facture->id, $prestation);
                }
            }

            // Recalculer les montants
            $this->calculService->recalculateMontants($facture->id);

            // Mettre à jour les entités liées (opportunités, leads)
            $this->updateRelatedEntities($facture);

            // Logger dans l'historique
            $this->historiqueService->log($facture->id, 'created', [
                'description' => ucfirst($type) . ' créé',
                'type' => $type
            ]);

            DB::commit();
            return $facture->fresh($this->getRelations());
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Dupliquer un document existant
     */
    public function duplicate(int $factureId, array $overrides = [])
    {
        DB::beginTransaction();
        try {
            $originalFacture = Facture::with('facture_prestations')->findOrFail($factureId);

            // Préparer les données pour la duplication
            $newData = [
                'opportunite_id' => $overrides['opportunite_id'] ?? $originalFacture->opportunite_id,
                'lead_id' => $overrides['lead_id'] ?? $originalFacture->lead_id,
                'tiers_id' => $overrides['tiers_id'] ?? $originalFacture->tiers_id,
                'date_proposition' => $overrides['date_proposition'] ?? now()->format('Y-m-d'),
                'duree_validite' => $overrides['duree_validite'] ?? $originalFacture->duree_validite,
                'mode_reglement_id' => $overrides['mode_reglement_id'] ?? $originalFacture->mode_reglement_id,
                'titre' => $overrides['titre'] ?? ($originalFacture->titre ? $originalFacture->titre . ' (Copie)' : null),
            ];

            // Créer le nouveau document
            $newFacture = $this->create($newData, $originalFacture->type);

            // Dupliquer les prestations
            foreach ($originalFacture->facture_prestations as $prestation) {
                $this->prestationService->addPrestation($newFacture->id, [
                    'prestation_id' => $prestation->prestation_id,
                    'quantity' => $prestation->quantity,
                    'montant_prestation' => $prestation->montant_prestation,
                    'taux_applicable' => $prestation->taux_applicable,
                    'contenu' => $prestation->contenu,
                ]);
            }

            DB::commit();
            return $newFacture->fresh($this->getRelations());
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Initialiser les statuts selon le type
     */
    private function initializeStatuts(string $type, array $data): array
    {
        $statuts = [
            'etat_validation_interne' => $data['etat_validation_interne'] ?? 'brouillon',
            'etat_general' => 'actif',
        ];

        if ($type === 'proforma') {
            $statuts['statut_envoie_devis'] = $data['statut_envoie_devis'] ?? 'en_attente';
            $statuts['etat_validation_externe'] = $data['etat_validation_externe'] ?? 'en_attente';
            $statuts['statut_envoie_facture'] = null;
            $statuts['etat_paiement'] = null;
        } else {
            $statuts['statut_envoie_facture'] = $data['statut_envoie_facture'] ?? 'en_attente';
            $statuts['etat_paiement'] = $data['etat_paiement'] ?? 'non_paye';
            $statuts['statut_envoie_devis'] = null;
            $statuts['etat_validation_externe'] = null;
        }

        return $statuts;
    }

    /**
     * Générer un code unique
     */
    private function generateCode(string $type): string
    {
        $prefix = $type === 'proforma' ? 'DEV-' : 'FAC-';
        $year = date('Y');
        $lastFacture = Facture::where('code', 'like', $prefix . $year . '%')
            ->orderBy('code', 'desc')
            ->first();

        if ($lastFacture && preg_match('/' . $prefix . $year . '-(\d+)/', $lastFacture->code, $matches)) {
            $nextNumber = intval($matches[1]) + 1;
        } else {
            $nextNumber = 1;
        }

        return $prefix . $year . '-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }


    /**
     * Mettre à jour les entités liées
     */
    private function updateRelatedEntities(Facture $facture): void
    {
        // Mettre à jour l'opportunité si elle existe
        if ($facture->opportunite_id) {
            $this->updateOpportunite($facture);
        }

        // Mettre à jour le lead si il existe
        if ($facture->lead_id) {
            $this->updateLead($facture);
        }
    }

    /**
     * Mettre à jour l'opportunité
     */
    private function updateOpportunite(Facture $facture): void
    {
        $opportunite = Opportunite::find($facture->opportunite_id);
        if (!$opportunite) {
            return;
        }

        $description = ucfirst($facture->type) . " créé";
        if ($facture->montant_total) {
            $description .= " - Montant: " . number_format($facture->montant_total, 2, ',', ' ') . " €";
        }

        HistoriqueOpportunite::log(
            $opportunite->id,
            'facture_created',
            null,
            null,
            null,
            [
                'entity_type' => $facture->type,
                'entity_id' => $facture->id,
                'description' => $description,
                'montant_total' => $facture->montant_total,
            ]
        );

        // Changer l'étape si nécessaire (pour les devis)
        if ($facture->type === 'proforma' && $opportunite->etape_pipeline !== 'PROPOSITION') {
            $ancienneEtape = $opportunite->etape_pipeline;
            $opportunite->update([
                'etape_pipeline' => 'PROPOSITION'
            ]);

            HistoriqueOpportunite::log(
                $opportunite->id,
                'etape_changed',
                'etape_pipeline',
                $ancienneEtape,
                'PROPOSITION',
                [
                    'raison' => ucfirst($facture->type) . ' créé',
                    'facture_id' => $facture->id,
                ]
            );
        }
    }

    /**
     * Mettre à jour le lead
     */
    private function updateLead(Facture $facture): void
    {
        $lead = Lead::find($facture->lead_id);
        if (!$lead) {
            return;
        }

        // Incrémenter le compteur de propositions (pour les devis)
        if ($facture->type === 'proforma') {
            $lead->increment('nombre_proposition_effectuee');
        }

        if ($facture->type === 'proforma' && $lead->etat_lead !== 'PROPOSITION') {
            $ancienEtat = $lead->etat_lead;
            $lead->update([
                'etat_lead' => 'PROPOSITION',
                'updated_by' => Auth::id(),
                'date_derniere_interaction' => now()
            ]);

            $raison = ucfirst($facture->type) . " créé (Facture #{$facture->id})";
            $description = "État changé de {$ancienEtat} à PROPOSITION - {$raison}";

            HistoriqueLead::log(
                $lead->id,
                'status_changed',
                $description,
                [
                    'old_status' => $ancienEtat,
                    'new_status' => 'PROPOSITION',
                    'raison' => $raison,
                    'entity_type' => 'Facture',
                    'entity_id' => $facture->id,
                ]
            );
        }
    }

    /**
     * Relations par défaut
     */
    private function getRelations(): array
    {
        return [
            'opportunite',
            'lead',
            'tiers',
            'facture_prestations.prestation',
            'facture_prestations.prestation.categoriePrestation.compteAchatPlanComptable',
            'facture_prestations.compteComptable',
            'modeReglement',
            'createdBy.agent.personne',
            'updatedBy.agent.personne',
        ];
    }
}

