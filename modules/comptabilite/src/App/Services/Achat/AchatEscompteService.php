<?php

namespace Asnec\Comptabilite\App\Services\Achat;

use Asnec\Comptabilite\App\Interfaces\Achat\IAchatEscompteService;
use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\LigneEcritureComptable;
use Asnec\Comptabilite\App\Models\Paiement;
use Asnec\Comptabilite\App\Models\PlanComptableInstance;
use Asnec\Comptabilite\App\Services\CompteJournalService;
use Asnec\Comptabilite\App\Services\CompteTiersService;
use Asnec\Comptabilite\App\Services\Facture\FactureEcritureComptableService;
use Asnec\Settings\App\Models\Entreprise;
use Illuminate\Support\Facades\Auth;

/**
 * Service Flux — Achat avec escompte obtenu.
 *
 * SYSCOHADA : l'escompte de règlement obtenu est enregistré au compte 773
 * (Escomptes obtenus — produit financier).
 *
 * Deux opérations distinctes :
 *
 * 1. Écriture de facture (journal AC) — identique à la facture achat standard :
 *    D 60x  HT         Charges / Achats
 *    D 4452 TVA        TVA récupérable
 *    C 4011 TTC        Fournisseur
 *
 * 2. Écriture de paiement avec escompte obtenu (journal trésorerie) :
 *    D 4011 TTC        Solde fournisseur
 *    C 521  TTC−esc.   Banque (net versé)
 *    C 773  esc.       Escompte obtenu (produit financier)
 */
class AchatEscompteService implements IAchatEscompteService
{
    public function __construct(
        protected FactureEcritureComptableService $factureEcritureService,
        protected CompteJournalService $compteJournalService,
        protected CompteTiersService $compteTiersService
    ) {}

    /**
     * Génère l'écriture de la facture fournisseur (identique au flux achat standard).
     *
     * L'escompte obtenu est enregistré séparément au moment du paiement via
     * genererEcriturePaiementAvecEscompteObtenu().
     */
    public function genererEcritureFacture(Facture $facture): EcritureComptable
    {
        $facture->loadMissing('tiers');

        if (!$facture->tiers || $facture->tiers->type !== 'FOURNISSEUR') {
            throw new \InvalidArgumentException('La facture doit être associée à un fournisseur.');
        }

        return $this->factureEcritureService->genererEcritureComptable($facture);
    }

    /**
     * Génère l'écriture de paiement avec escompte obtenu (773) — SYSCOHADA.
     *
     * Écriture dans le journal de trésorerie :
     *   D 4011  montant_ttc           Solde fournisseur soldé
     *   C 521   montant_ttc − esc.    Net versé en banque
     *   C 773   montantEscompte       Escompte obtenu (produit financier)
     *
     * @param Facture $facture Facture fournisseur à payer
     * @param Paiement $paiement Paiement effectué (contient journal_id et montant net)
     * @param float $montantEscompte Montant de l'escompte obtenu
     */
    public function genererEcriturePaiementAvecEscompteObtenu(
        Facture $facture,
        Paiement $paiement,
        float $montantEscompte
    ): EcritureComptable {
        $facture->loadMissing(['tiers.entreprise']);

        if (!$facture->tiers || $facture->tiers->type !== 'FOURNISSEUR') {
            throw new \InvalidArgumentException('La facture doit être associée à un fournisseur.');
        }

        if ($montantEscompte <= 0) {
            throw new \InvalidArgumentException('Le montant de l\'escompte doit être positif.');
        }

        $tiers = $facture->tiers;
        $entreprise = ($tiers->entreprise_id && $tiers->entreprise)
            ? $tiers->entreprise
            : (Entreprise::where('actif', true)->first() ?? Entreprise::first());

        if (!$entreprise) {
            throw new \RuntimeException('Entreprise introuvable.');
        }

        $journal = \Asnec\Comptabilite\App\Models\JournalComptable::findOrFail($paiement->journal_id);

        // Compte fournisseur (4011)
        $compteFournisseurId = $this->compteTiersService->resoudreCompteFournisseur($tiers, $entreprise);
        $compteFournisseur = PlanComptableInstance::findOrFail($compteFournisseurId);

        // Compte trésorerie (521 / 57 / 55x selon le journal)
        $compteTresorerieId = $this->compteJournalService->resoudreCompteTresorerie($journal);
        $compteTresorerie = PlanComptableInstance::findOrFail($compteTresorerieId);

        // Compte 773 — Escomptes obtenus (SYSCOHADA), scopé par entreprise avec fallback global
        $compte773 = $this->rechercherCompte(['773', '7730'], $entreprise->id);

        if (!$compte773) {
            throw new \RuntimeException(
                'Compte 773 (Escomptes obtenus) introuvable dans le plan comptable. ' .
                'Veuillez créer le compte 773 pour enregistrer les escomptes obtenus (SYSCOHADA).'
            );
        }

        $montantTTC   = abs((float) $facture->montant_ttc);
        $netVerse     = $montantTTC - $montantEscompte;
        $dateComptable = $paiement->date_paiement ?? now()->format('Y-m-d');
        $userId = Auth::id();

        $ecriture = EcritureComptable::create([
            'identifiant'         => 'AC-ESC-' . uniqid(),
            'numero'              => 'AC-ESC-' . $paiement->id,
            'numero_piece'        => $paiement->ref ?? 'AC-ESC-' . $paiement->id,
            'date_comptable'      => $dateComptable,
            'date_piece'          => $dateComptable,
            'libelle'             => 'Paiement avec escompte obtenu - ' . $facture->numero_facture,
            'journal_id'          => $journal->id,
            'entreprise_id'       => $entreprise->id,
            'facture_id'          => $facture->id,
            'paiement_id'         => $paiement->id,
            'tiers_id'            => $facture->tiers_id,
            'type_ecriture'       => 'paiement',
            'type_piece'          => 'paiement_fournisseur',
            'piece_justificative' => $paiement->ref ?? $facture->numero_facture,
            'statut'              => 'validee',
            'cree_par'            => $userId,
        ]);

        // D 4011 — Solde fournisseur
        LigneEcritureComptable::create([
            'ecriture_comptable_id' => $ecriture->id,
            'compte_id'             => $compteFournisseur->id,
            'numero_compte'         => $compteFournisseur->code ?? '4011',
            'debit'                 => $montantTTC,
            'credit'                => 0,
            'libelle'               => 'Règlement fournisseur - ' . $facture->numero_facture,
            'date_ecriture'         => $dateComptable,
            'ordre'                 => 1,
            'created_by'            => $userId,
        ]);

        // C 521 — Net versé en banque (TTC - escompte)
        LigneEcritureComptable::create([
            'ecriture_comptable_id' => $ecriture->id,
            'compte_id'             => $compteTresorerie->id,
            'numero_compte'         => $compteTresorerie->code ?? '521',
            'debit'                 => 0,
            'credit'                => $netVerse,
            'libelle'               => 'Paiement net fournisseur',
            'date_ecriture'         => $dateComptable,
            'ordre'                 => 2,
            'created_by'            => $userId,
        ]);

        // C 773 — Escompte obtenu (produit financier)
        LigneEcritureComptable::create([
            'ecriture_comptable_id' => $ecriture->id,
            'compte_id'             => $compte773->id,
            'numero_compte'         => $compte773->code ?? '773',
            'debit'                 => 0,
            'credit'                => $montantEscompte,
            'libelle'               => 'Escompte obtenu - ' . $facture->numero_facture,
            'date_ecriture'         => $dateComptable,
            'ordre'                 => 3,
            'created_by'            => $userId,
        ]);

        $ecriture->refresh();
        $ecriture->verifierEquilibre();
        $ecriture->save();

        return $ecriture;
    }

    /**
     * Recherche un compte par codes possibles, scopé par entreprise puis fallback global.
     * Même logique que AvoirService::getCompteOrFallback().
     */
    private function rechercherCompte(array $codes, int $entrepriseId): ?PlanComptableInstance
    {
        foreach ($codes as $code) {
            $compte = PlanComptableInstance::where('code', $code)
                ->where('entreprise_id', $entrepriseId)
                ->first();
            if ($compte) {
                return $compte;
            }
        }
        // Fallback : plan comptable partagé (sans filtre entreprise)
        foreach ($codes as $code) {
            $compte = PlanComptableInstance::where('code', $code)->first();
            if ($compte) {
                return $compte;
            }
        }
        return null;
    }
}
