<?php

namespace Asnec\Comptabilite\App\Services\Achat;

use Asnec\Comptabilite\App\Interfaces\Achat\IAchatIntracommunautaireService;
use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\LigneEcritureComptable;
use Asnec\Comptabilite\App\Models\JournalComptable;
use Asnec\Comptabilite\App\Models\ExerciceComptable;
use Asnec\Comptabilite\App\Models\Entreprise;
use Asnec\Comptabilite\App\Services\CompteTiersService;
use Asnec\Comptabilite\App\Services\CompteCategoriePrestationService;
use Illuminate\Support\Facades\DB;

/**
 * Service — Acquisition intracommunautaire.
 *
 * Fournisseur assujetti TVA UE. Écritures : 401 (C) + 606 (D), pas de TVA déductible.
 */
class AchatIntracommunautaireService implements IAchatIntracommunautaireService
{
    public function __construct(
        protected CompteTiersService $compteTiersService,
        protected CompteCategoriePrestationService $compteCategoriePrestationService
    ) {
    }

    public function genererEcritureFacture(Facture $facture): EcritureComptable
    {
        DB::beginTransaction();
        try {
            $facture->load(['tiers.entreprise', 'facture_prestations.prestation.categoriePrestation']);
            $tiers = $facture->tiers;
            if (!$tiers || $tiers->type !== 'FOURNISSEUR') {
                throw new \InvalidArgumentException('La facture doit être associée à un fournisseur.');
            }

            $entreprise = $tiers->entreprise ?? Entreprise::where('actif', true)->first() ?? Entreprise::first();
            $journal = JournalComptable::where('entreprise_id', $entreprise->id)->where('code', 'AC')->where('actif', true)->firstOrFail();
            $exercice = ExerciceComptable::where('entreprise_id', $entreprise->id)
                ->where('date_debut', '<=', $facture->date_facture)
                ->where('date_fin', '>=', $facture->date_facture)
                ->where('statut', 'ouvert')
                ->first();

            $montantHT = (float) ($facture->montant_ht ?? 0);
            if ($montantHT <= 0) {
                throw new \Exception('Montant HT requis pour une acquisition intracommunautaire.');
            }

            $compteFournisseurId = $this->compteTiersService->resoudreCompteFournisseur($tiers, $entreprise);
            $lignesCharge = [];
            foreach ($facture->facture_prestations as $fp) {
                $prestation = $fp->prestation;
                if (!$prestation?->categoriePrestation) {
                    throw new \Exception('Prestation sans catégorie.');
                }
                $compteChargeId = $this->compteCategoriePrestationService->resoudreCompteAchat($prestation->categoriePrestation, $entreprise);
                $mt = (float) (($fp->montant_prestation ?? 0) * ($fp->quantity ?? 1));
                $lignesCharge[$compteChargeId] = ($lignesCharge[$compteChargeId] ?? 0) + $mt;
            }
            if (empty($lignesCharge)) {
                $compteDefaut = $entreprise->compte_achat_par_defaut_id ?? \Asnec\Comptabilite\App\Models\PlanComptableInstance::where('code', 'like', '606%')->first()?->id;
                if (!$compteDefaut) {
                    throw new \Exception('Compte achat par défaut requis.');
                }
                $lignesCharge[$compteDefaut] = $montantHT;
            }

            $ecriture = EcritureComptable::create([
                'identifiant' => 'EC-AC-INTRA-' . $facture->id . '-' . uniqid(),
                'numero' => $facture->numero_facture,
                'entreprise_id' => $entreprise->id,
                'journal_id' => $journal->id,
                'exercice_id' => $exercice?->id,
                'facture_id' => $facture->id,
                'tiers_id' => $facture->tiers_id,
                'type_ecriture' => 'facture',
                'numero_piece' => $facture->numero_facture,
                'date_comptable' => $facture->date_facture,
                'date_piece' => $facture->date_facture,
                'libelle' => 'Acquisition intracommunautaire - ' . ($tiers->raison_sociale ?? '') . ' - ' . $facture->numero_facture,
                'statut' => 'validee',
                'est_equilibree' => false,
                'piece_justificative' => $facture->numero_facture,
                'type_piece' => 'facture_fournisseur_intracommunautaire',
                'total_debit' => 0,
                'total_credit' => 0,
                'ecart' => 0,
                'montant_lettre' => 0,
                'montant_non_lettre' => 0,
                'statut_lettrage' => 'non_lettre',
                'validee_par' => auth()->id(),
                'date_validation' => now(),
                'cree_par' => auth()->id(),
            ]);

            $comptes = \Asnec\Comptabilite\App\Models\PlanComptableInstance::whereIn('id', array_merge([$compteFournisseurId], array_keys($lignesCharge)))->pluck('code', 'id')->toArray();

            $ordre = 1;
            foreach ($lignesCharge as $compteId => $mt) {
                LigneEcritureComptable::create([
                    'ecriture_comptable_id' => $ecriture->id,
                    'compte_id' => $compteId,
                    'numero_compte' => $comptes[$compteId] ?? null,
                    'debit' => $mt,
                    'credit' => 0,
                    'libelle' => 'Achats intracommunautaires',
                    'reference' => $facture->numero_facture,
                    'date_ecriture' => $facture->date_facture,
                    'ordre' => $ordre++,
                    'created_by' => auth()->id(),
                ]);
            }

            LigneEcritureComptable::create([
                'ecriture_comptable_id' => $ecriture->id,
                'compte_id' => $compteFournisseurId,
                'numero_compte' => $comptes[$compteFournisseurId] ?? null,
                'debit' => 0,
                'credit' => $montantHT,
                'libelle' => ($tiers->raison_sociale ?? '') . ' - Acquisition intracommunautaire',
                'reference' => $facture->numero_facture,
                'date_ecriture' => $facture->date_facture,
                'ordre' => $ordre++,
                'created_by' => auth()->id(),
            ]);

            $ecriture->verifierEquilibre();
            $ecriture->montant_non_lettre = $ecriture->total_credit;
            $ecriture->save();

            DB::commit();
            return $ecriture;
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
