<?php

namespace Asnec\Facturation\App\Services;

use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\NumeroFacture\Facades\NumeroFacture;
use Asnec\Crm\App\Models\HistoriqueLead;
use Asnec\Crm\App\Models\HistoriqueOpportunite;
use Asnec\Crm\App\Models\Lead;
use Asnec\Crm\App\Models\Opportunite;
use Asnec\Facturation\App\Interfaces\IFacturationCalculService;
use Asnec\Facturation\App\Interfaces\IFacturationCreationService;
use Asnec\Facturation\App\Interfaces\IFacturationHistoriqueService;
use Asnec\Facturation\App\Interfaces\IFacturationPrestationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FacturationCreationService implements IFacturationCreationService
{
    public function __construct(
        protected IFacturationPrestationService $prestationService,
        protected IFacturationCalculService $calculService,
        protected IFacturationHistoriqueService $historiqueService
    ) {
    }

    public function create(array $data, string $type = 'proforma')
    {
        DB::beginTransaction();

        try {
            if (!in_array($type, ['proforma', 'facture'], true)) {
                throw new \InvalidArgumentException("Type invalide: {$type}. Doit etre 'proforma' ou 'facture'");
            }

            if (!isset($data['code'])) {
                $data['code'] = $this->generateCode($type);
            }

            if ($type === 'facture') {
                if (!isset($data['numero_facture'])) {
                    $data['numero_facture'] = NumeroFacture::generateNumeroFacture(false);
                }
                $data['numero_devis'] = null;
            } else {
                if (!isset($data['numero_devis'])) {
                    $data['numero_devis'] = NumeroFacture::generateNumeroDevis(false);
                }
                $data['numero_facture'] = null;
            }

            $statuts = $this->initializeStatuts($type, $data);

            // Le tag est défini par le frontend selon la page : client (factures clients, propositions) ou fournisseur (factures fournisseurs)
            // Priorité absolue au tag envoyé par la requête ; n'inférer qu'en son absence
            $tag = (isset($data['tag']) && in_array($data['tag'], ['client', 'fournisseur'], true)) ? $data['tag'] : null;

            if (!empty($data['tiers_id'])) {
                $tiers = \Asnec\Crm\App\Models\Tiers::find($data['tiers_id']);
                if ($tiers) {
                    $isFournisseur = $tiers->hasStatutActif('FOURNISSEUR');
                    $isClient = $tiers->hasStatutActif('CLIENT') || $tiers->hasStatutActif('PROSPECT');

                    if ($tag !== null) {
                        // Tag fourni par le frontend : on le conserve, on vérifie seulement que le tiers a le statut correspondant
                        if ($tag === 'fournisseur' && !$isFournisseur) {
                            throw new \InvalidArgumentException('Le tiers sélectionné n\'a pas le statut Fournisseur actif. Vérifiez les statuts du tiers (statut_tiers).');
                        }
                        if ($tag === 'client' && !$isClient) {
                            throw new \InvalidArgumentException('Le tiers sélectionné n\'a pas le statut Client ou Prospect actif. Vérifiez les statuts du tiers (statut_tiers).');
                        }
                    } else {
                        // Pas de tag envoyé : déduire à partir des statuts actifs du tiers
                        if ($isFournisseur && !$isClient) {
                            $tag = 'fournisseur';
                        } elseif ($isClient && !$isFournisseur) {
                            $tag = 'client';
                        } else {
                            $tag = 'client'; // défaut si les deux ou aucun
                        }
                    }
                }
            }

            // Tag pour validation des comptes (vente client / achat fournisseur)
            $tagForValidation = $tag;
            if ($tagForValidation === null && $type === 'proforma') {
                $tagForValidation = 'client';
            }

            if (isset($data['prestations']) && is_array($data['prestations']) && count($data['prestations']) > 0) {
                $this->prestationService->validatePrestationsForFacture($data['prestations'], $tagForValidation, $type);
            }

            $facture = Facture::create(array_merge([
                'opportunite_id' => $data['opportunite_id'] ?? null,
                'lead_id' => $data['lead_id'] ?? null,
                'tiers_id' => $data['tiers_id'] ?? null,
                'tag' => $tag,
                'type' => $type,
                'taux_applicable' => $data['taux_applicable'] ?? 'standard',
                'date_proposition' => $data['date_proposition'] ?? ($type === 'proforma' ? now()->format('Y-m-d') : null),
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
                'created_by' => Auth::id(),
            ], $statuts));

            if (isset($data['prestations']) && is_array($data['prestations'])) {
                foreach ($data['prestations'] as $prestation) {
                    $this->prestationService->addPrestation($facture->id, $prestation);
                }
            }

            $this->calculService->recalculateMontants($facture->id);
            $this->updateRelatedEntities($facture);

            $this->historiqueService->log($facture->id, 'created', [
                'description' => ucfirst($type) . ' cree',
                'type' => $type,
            ]);

            DB::commit();

            return $facture->fresh($this->getRelations());
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function duplicate(int $factureId, array $overrides = [])
    {
        DB::beginTransaction();

        try {
            $originalFacture = Facture::with('facture_prestations')->findOrFail($factureId);

            $newData = [
                'tag' => $overrides['tag'] ?? $originalFacture->tag,
                'opportunite_id' => $overrides['opportunite_id'] ?? $originalFacture->opportunite_id,
                'lead_id' => $overrides['lead_id'] ?? $originalFacture->lead_id,
                'tiers_id' => $overrides['tiers_id'] ?? $originalFacture->tiers_id,
                'date_proposition' => $overrides['date_proposition'] ?? now()->format('Y-m-d'),
                'duree_validite' => $overrides['duree_validite'] ?? $originalFacture->duree_validite,
                'mode_reglement_id' => $overrides['mode_reglement_id'] ?? $originalFacture->mode_reglement_id,
                'titre' => $overrides['titre'] ?? ($originalFacture->titre ? $originalFacture->titre . ' (Copie)' : null),
            ];

            $newFacture = $this->create($newData, $originalFacture->type);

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

    private function initializeStatuts(string $type, array $data): array
    {
        $statuts = [
            'etat_validation_interne' => $data['etat_validation_interne'] ?? 'brouillon',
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

    private function generateCode(string $type): string
    {
        $prefix = $type === 'proforma' ? 'DEV-' : 'FAC-';
        $year = date('Y');
        $lastFacture = Facture::where('code', 'like', $prefix . $year . '%')
            ->orderBy('code', 'desc')
            ->first();

        if ($lastFacture && preg_match('/' . $prefix . $year . '-(\d+)/', $lastFacture->code, $matches)) {
            $nextNumber = (int) $matches[1] + 1;
        } else {
            $nextNumber = 1;
        }

        return $prefix . $year . '-' . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    private function updateRelatedEntities(Facture $facture): void
    {
        if ($facture->opportunite_id) {
            $this->updateOpportunite($facture);
        }

        if ($facture->lead_id) {
            $this->updateLead($facture);
        }
    }

    private function updateOpportunite(Facture $facture): void
    {
        $opportunite = Opportunite::find($facture->opportunite_id);
        if (!$opportunite) {
            return;
        }

        $description = ucfirst($facture->type) . ' cree';
        if ($facture->montant_total) {
            $description .= ' - Montant: ' . number_format($facture->montant_total, 2, ',', ' ');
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

        if ($facture->type === 'proforma' && $opportunite->etape_pipeline !== 'PROPOSITION') {
            $ancienneEtape = $opportunite->etape_pipeline;
            $opportunite->update([
                'etape_pipeline' => 'PROPOSITION',
            ]);

            HistoriqueOpportunite::log(
                $opportunite->id,
                'etape_changed',
                'etape_pipeline',
                $ancienneEtape,
                'PROPOSITION',
                [
                    'raison' => ucfirst($facture->type) . ' cree',
                    'facture_id' => $facture->id,
                ]
            );
        }
    }

    private function updateLead(Facture $facture): void
    {
        $lead = Lead::find($facture->lead_id);
        if (!$lead) {
            return;
        }

        if ($facture->type === 'proforma') {
            $lead->increment('nombre_proposition_effectuee');
        }

        if ($facture->type === 'proforma' && $lead->etat_lead !== 'PROPOSITION') {
            $ancienEtat = $lead->etat_lead;
            $lead->update([
                'etat_lead' => 'PROPOSITION',
                'updated_by' => Auth::id(),
                'date_derniere_interaction' => now(),
            ]);

            $raison = ucfirst($facture->type) . " cree (Facture #{$facture->id})";
            $description = "Etat change de {$ancienEtat} a PROPOSITION - {$raison}";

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
