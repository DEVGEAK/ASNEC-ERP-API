<?php

namespace Asnec\Comptabilite\App\Services\Facture;

use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\Paiement;
use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\FacturePrestation;
use Asnec\Comptabilite\App\Models\FacturePrestationTaxe;
use Asnec\Comptabilite\App\NumeroFacture\Facades\NumeroFacture;
use Asnec\Crm\App\Models\Tiers;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Exception;
use InvalidArgumentException;

/**
 * Service de création et paiement immédiat de facture
 *
 * Ce service permet de créer une facture et d'enregistrer son paiement
 * en une seule opération atomique. Il génère automatiquement :
 * - Les écritures comptables de la facture (selon type CLIENT ou FOURNISSEUR)
 * - Les écritures comptables du paiement
 * - Met à jour tous les statuts et montants
 *
 * Flux complet :
 * 1. Validation des données
 * 2. Création de la facture avec prestations et taxes
 * 3. Validation de la facture → génération écritures comptables facture
 * 4. Création du paiement → génération écritures comptables paiement
 * 5. Mise à jour des statuts (facture payée intégralement)
 *
 * @package Asnec\Comptabilite\App\Services\Facture
 */
class FactureCreationPaiementService
{
    protected FactureEcritureComptableService $factureEcritureService;
    protected PaiementEcritureComptableService $paiementEcritureService;

    public function __construct(
        FactureEcritureComptableService $factureEcritureService,
        PaiementEcritureComptableService $paiementEcritureService
    ) {
        $this->factureEcritureService = $factureEcritureService;
        $this->paiementEcritureService = $paiementEcritureService;
    }

    /**
     * Créer et payer une facture en une seule opération atomique
     *
     * @param array $data Données complètes (facture + prestations + paiement)
     * @return array ['success' => bool, 'facture' => Facture, 'paiement' => Paiement, 'ecriture_facture' => EcritureComptable, 'ecriture_paiement' => EcritureComptable]
     * @throws Exception Si une étape échoue
     */
    public function creerEtPayerFacture(array $data): array
    {
        // Validation préalable des données
        $this->validerDonnees($data);

        DB::beginTransaction();
        try {
            Log::info('[FactureCreationPaiement] Début de la création et paiement de facture', [
                'type_tiers' => $data['type_tiers'],
                'tiers_id' => $data['tiers_id'],
                'nombre_prestations' => count($data['prestations'] ?? [])
            ]);

            // ====================================================
            // ÉTAPE 1 : CRÉATION DE LA FACTURE
            // ====================================================
            $facture = $this->creerFacture($data);
            Log::info('[FactureCreationPaiement] Facture créée', ['facture_id' => $facture->id]);

            // ====================================================
            // ÉTAPE 2 : CRÉATION DES PRESTATIONS ET TAXES
            // ====================================================
            $montants = $this->creerPrestationsEtTaxes($facture, $data['prestations']);
            Log::info('[FactureCreationPaiement] Prestations et taxes créées', $montants);

            // Mettre à jour les montants de la facture
            $facture->update([
                'montant_ht' => $montants['montant_ht'],
                'montant_tva' => $montants['montant_taxes'],
                'montant_ttc' => $montants['montant_ttc'],
                'montant_total' => $montants['montant_ttc'],
                'montant_a_payer' => $montants['montant_ttc'],
                'montant_restant' => $montants['montant_ttc'],
            ]);

            // ====================================================
            // ÉTAPE 3 : VALIDATION ET GÉNÉRATION ÉCRITURES FACTURE
            // ====================================================
            $facture = $this->validerFacture($facture);
            Log::info('[FactureCreationPaiement] Facture validée', ['facture_id' => $facture->id]);

            // Générer les écritures comptables de la facture
            $ecritureFacture = $this->factureEcritureService->genererEcritureComptable($facture->fresh());
            Log::info('[FactureCreationPaiement] Écriture comptable facture générée', [
                'ecriture_id' => $ecritureFacture->id,
                'identifiant' => $ecritureFacture->identifiant
            ]);

            // ====================================================
            // ÉTAPE 4 : CRÉATION DU PAIEMENT
            // ====================================================
            $paiement = $this->creerPaiement($facture, $data, $montants['montant_ttc']);
            Log::info('[FactureCreationPaiement] Paiement créé', ['paiement_id' => $paiement->id]);

            // ====================================================
            // ÉTAPE 5 : GÉNÉRATION ÉCRITURES PAIEMENT
            // ====================================================
            $ecriturePaiement = $this->paiementEcritureService->genererEcritureComptable($paiement->fresh());
            Log::info('[FactureCreationPaiement] Écriture comptable paiement générée', [
                'ecriture_id' => $ecriturePaiement->id,
                'identifiant' => $ecriturePaiement->identifiant
            ]);

            // ====================================================
            // ÉTAPE 6 : VÉRIFICATION DE COHÉRENCE
            // ====================================================
            $this->verifierCoherenceEcritures($ecritureFacture, $ecriturePaiement);
            Log::info('[FactureCreationPaiement] Vérification de cohérence réussie');

            // ====================================================
            // ÉTAPE 7 : MISE À JOUR STATUTS FACTURE
            // ====================================================
            $facture->update([
                'montant_paye' => $montants['montant_ttc'],
                'montant_restant' => 0,
                'etat_paiement' => 'paye',
                'date_premier_paiement' => $data['paiement']['date_paiement'],
                'date_paiement_complet' => $data['paiement']['date_paiement'],
            ]);
            Log::info('[FactureCreationPaiement] Statuts facture mis à jour');

            DB::commit();

            Log::info('[FactureCreationPaiement] Transaction terminée avec succès', [
                'facture_id' => $facture->id,
                'paiement_id' => $paiement->id,
                'ecriture_facture_id' => $ecritureFacture->id,
                'ecriture_paiement_id' => $ecriturePaiement->id
            ]);

            return [
                'success' => true,
                'message' => 'Facture créée, validée et payée avec succès. Écritures comptables générées.',
                'facture' => $facture->fresh(),
                'paiement' => $paiement->fresh(),
                'ecriture_facture' => $ecritureFacture,
                'ecriture_paiement' => $ecriturePaiement,
            ];

        } catch (Exception $e) {
            DB::rollback();
            Log::error('[FactureCreationPaiement] Erreur lors de la création et paiement', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Valider les données du payload
     */
    private function validerDonnees(array $data): void
    {
        // Vérifier les champs obligatoires
        if (empty($data['type_tiers'])) {
            throw new InvalidArgumentException("Le champ 'type_tiers' est obligatoire");
        }

        if (!in_array($data['type_tiers'], ['CLIENT', 'FOURNISSEUR'])) {
            throw new InvalidArgumentException("Le type_tiers doit être 'CLIENT' ou 'FOURNISSEUR'");
        }

        if (empty($data['tiers_id'])) {
            throw new InvalidArgumentException("Le champ 'tiers_id' est obligatoire");
        }

        // Vérifier que le tiers existe
        $tiers = Tiers::find($data['tiers_id']);
        if (!$tiers) {
            throw new InvalidArgumentException("Tiers introuvable avec l'ID: {$data['tiers_id']}");
        }

        // Vérifier que le type du tiers correspond au type envoyé
        if ($tiers->type !== $data['type_tiers']) {
            throw new InvalidArgumentException(
                "Le type du tiers ({$tiers->type}) ne correspond pas au type envoyé ({$data['type_tiers']})"
            );
        }

        // Vérifier qu'il y a au moins une prestation
        if (empty($data['prestations']) || !is_array($data['prestations'])) {
            throw new InvalidArgumentException("Au moins une prestation est requise");
        }

        // Vérifier les données de paiement
        if (empty($data['paiement'])) {
            throw new InvalidArgumentException("Les données de paiement sont obligatoires");
        }

        if (empty($data['paiement']['moyen_paiement_id'])) {
            throw new InvalidArgumentException("Le moyen de paiement est obligatoire");
        }

        if (empty($data['paiement']['date_paiement'])) {
            throw new InvalidArgumentException("La date de paiement est obligatoire");
        }

        // Vérifier que le moyen de paiement existe
        $moyenPaiement = \Asnec\Comptabilite\App\Models\MoyenPaiement::find($data['paiement']['moyen_paiement_id']);
        if (!$moyenPaiement) {
            throw new InvalidArgumentException("Moyen de paiement introuvable avec l'ID: {$data['paiement']['moyen_paiement_id']}");
        }

        // Vérifier chaque prestation
        foreach ($data['prestations'] as $index => $prestation) {
            if (empty($prestation['prestation_id'])) {
                throw new InvalidArgumentException("La prestation #{$index} doit avoir un prestation_id");
            }

            if (!isset($prestation['quantite']) || $prestation['quantite'] <= 0) {
                throw new InvalidArgumentException("La prestation #{$index} doit avoir une quantité > 0");
            }

            if (!isset($prestation['prix_unitaire']) || $prestation['prix_unitaire'] < 0) {
                throw new InvalidArgumentException("La prestation #{$index} doit avoir un prix unitaire >= 0");
            }
        }
    }

    /**
     * Créer la facture
     */
    private function creerFacture(array $data): Facture
    {
        // Générer le numéro de facture
        // Passer false pour utiliser la transaction existante
        $numeroFacture = $data['numero_facture'] ?? NumeroFacture::generateNumeroFacture(false);

        // Générer un code unique
        $code = $data['code'] ?? $this->genererCodeFacture();

        return Facture::create([
            'type' => 'facture', // Important : pas 'proforma'
            'code' => $code,
            'numero_facture' => $numeroFacture,
            'numero_devis' => null,
            'tiers_id' => $data['tiers_id'],
            'entreprise_id' => $data['entreprise_id'] ?? $this->getEntrepriseId(),
            'date_facture' => $data['date_facture'] ?? now()->format('Y-m-d'),
            'date_echeance' => $data['date_echeance'] ?? null,
            'etat_validation_interne' => 'brouillon', // Sera mis à jour lors de la validation
            'etat_paiement' => 'non_paye',
            'titre' => $data['titre'] ?? 'Facture',
            'note_public' => $data['note_public'] ?? null,
            'note_privee' => $data['note_privee'] ?? null,
            'created_by' => Auth::id(),
            'montant_ht' => 0, // Sera calculé
            'montant_tva' => 0,
            'montant_ttc' => 0,
            'montant_total' => 0,
            'montant_a_payer' => 0,
            'montant_paye' => 0,
            'montant_restant' => 0,
        ]);
    }

    /**
     * Créer les prestations et leurs taxes
     *
     * @return array ['montant_ht' => float, 'montant_taxes' => float, 'montant_ttc' => float]
     */
    private function creerPrestationsEtTaxes(Facture $facture, array $prestations): array
    {
        $montantHT = 0;
        $montantTaxes = 0;

        foreach ($prestations as $prestationData) {
            // Calculer le montant HT de cette prestation
            $montantPrestationHT = $prestationData['quantite'] * $prestationData['prix_unitaire'];
            $montantHT += $montantPrestationHT;

            // Créer la facture prestation
            $facturePrestation = FacturePrestation::create([
                'facture_id' => $facture->id,
                'prestation_id' => $prestationData['prestation_id'],
                'quantity' => $prestationData['quantite'],
                'montant_prestation' => $prestationData['prix_unitaire'],
                'contenu' => $prestationData['designation'] ?? null,
                'created_by' => Auth::id(),
            ]);

            // Créer les taxes pour cette prestation
            if (!empty($prestationData['taxes']) && is_array($prestationData['taxes'])) {
                foreach ($prestationData['taxes'] as $taxeData) {
                    $montantTaxe = $taxeData['montant'];
                    $montantTaxes += $montantTaxe;

                    FacturePrestationTaxe::create([
                        'facture_prestation_id' => $facturePrestation->id,
                        'taxe_id' => $taxeData['taxe_id'],
                        'taux' => $taxeData['taux'],
                        'montant_taxe' => $montantTaxe,
                    ]);
                }
            }
        }

        $montantTTC = $montantHT + $montantTaxes;

        return [
            'montant_ht' => $montantHT,
            'montant_taxes' => $montantTaxes,
            'montant_ttc' => $montantTTC,
        ];
    }

    /**
     * Valider la facture
     */
    private function validerFacture(Facture $facture): Facture
    {
        // Mettre à jour le statut de validation
        $facture->update([
            'etat_validation_interne' => 'valide_par_hierarchie',
            'date_validation_interne' => now(),
            'validated_by' => Auth::id(),
        ]);

        return $facture;
    }

    /**
     * Créer le paiement
     */
    private function creerPaiement(Facture $facture, array $data, float $montantTTC): Paiement
    {
        // Déterminer le type de paiement selon le type de tiers
        $typePaiement = $this->determinerTypePaiement($data['type_tiers']);

        // Récupérer le journal depuis le moyen de paiement
        $moyenPaiement = \Asnec\Comptabilite\App\Models\MoyenPaiement::findOrFail($data['paiement']['moyen_paiement_id']);
        $journalId = $moyenPaiement->journal_id;

        return Paiement::create([
            'facture_id' => $facture->id,
            'tiers_id' => $facture->tiers_id,
            'entreprise_id' => $facture->entreprise_id,
            'type' => $typePaiement,
            'montant' => $montantTTC,
            'moyen_paiement_id' => $data['paiement']['moyen_paiement_id'],
            'journal_id' => $journalId,
            'date_paiement' => $data['paiement']['date_paiement'],
            'ref' => $data['paiement']['reference'] ?? null,
            'note' => $data['paiement']['notes'] ?? 'Paiement immédiat à la création',
            'etat' => 'valide',
            'created_by' => Auth::id(),
        ]);
    }

    /**
     * Déterminer le type de paiement selon le type de tiers
     */
    private function determinerTypePaiement(string $typeTiers): string
    {
        return match($typeTiers) {
            'CLIENT' => 'entrant',      // On reçoit de l'argent du client
            'FOURNISSEUR' => 'sortant', // On paie le fournisseur
            default => throw new InvalidArgumentException("Type tiers invalide: {$typeTiers}")
        };
    }

    /**
     * Vérifier la cohérence des écritures comptables
     */
    private function verifierCoherenceEcritures(
        EcritureComptable $ecritureFacture,
        EcritureComptable $ecriturePaiement
    ): void {
        // Vérifier que les deux écritures sont équilibrées
        if (!$ecritureFacture->est_equilibree) {
            throw new Exception("L'écriture comptable de la facture n'est pas équilibrée");
        }

        if (!$ecriturePaiement->est_equilibree) {
            throw new Exception("L'écriture comptable du paiement n'est pas équilibrée");
        }

        // Vérifier que le compte tiers est présent dans les deux écritures (optionnel)
        $compteTiersFacture = $ecritureFacture->lignes()
            ->whereHas('compte', function($query) {
                $query->where('numero_compte', 'LIKE', '411%')
                      ->orWhere('numero_compte', 'LIKE', '401%');
            })
            ->first();

        $compteTiersPaiement = $ecriturePaiement->lignes()
            ->whereHas('compte', function($query) {
                $query->where('numero_compte', 'LIKE', '411%')
                      ->orWhere('numero_compte', 'LIKE', '401%');
            })
            ->first();

        if ($compteTiersFacture && $compteTiersPaiement) {
            // Vérifier que c'est le même compte tiers
            if ($compteTiersFacture->compte_id !== $compteTiersPaiement->compte_id) {
                Log::warning('[FactureCreationPaiement] Les comptes tiers ne correspondent pas', [
                    'compte_facture' => $compteTiersFacture->compte_id,
                    'compte_paiement' => $compteTiersPaiement->compte_id
                ]);
            } else {
                Log::info('[FactureCreationPaiement] Cohérence vérifiée', [
                    'compte_tiers_id' => $compteTiersFacture->compte_id,
                    'compte_tiers_numero' => $compteTiersFacture->numero_compte ?? 'N/A'
                ]);
            }
        } else {
            Log::info('[FactureCreationPaiement] Vérification compte tiers ignorée (comptes non trouvés avec pattern 411%/401%)');
        }
    }

    /**
     * Générer un code unique pour la facture
     */
    private function genererCodeFacture(): string
    {
        $prefix = 'FAC';
        $year = date('Y');

        // Trouver le dernier numéro utilisé pour l'année en cours
        $lastFacture = Facture::where('code', 'LIKE', "{$prefix}-{$year}-%")
            ->orderBy('code', 'desc')
            ->first();

        if ($lastFacture && preg_match("/{$prefix}-{$year}-(\d+)/", $lastFacture->code, $matches)) {
            $numero = intval($matches[1]) + 1;
        } else {
            $numero = 1;
        }

        return sprintf("%s-%s-%06d", $prefix, $year, $numero);
    }

    /**
     * Récupérer l'ID de l'entreprise
     */
    private function getEntrepriseId(): int
    {
        // Logique pour récupérer l'entreprise active
        // À adapter selon votre contexte
        $entreprise = \Asnec\Comptabilite\App\Models\Entreprise::where('actif', true)->first();

        if (!$entreprise) {
            $entreprise = \Asnec\Comptabilite\App\Models\Entreprise::first();
        }

        if (!$entreprise) {
            throw new Exception("Aucune entreprise n'a été trouvée dans le système");
        }

        return $entreprise->id;
    }
}
