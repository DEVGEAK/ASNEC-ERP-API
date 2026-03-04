<?php

namespace Asnec\Comptabilite\App\Services\Achat;

use Asnec\Comptabilite\App\Interfaces\Achat\IAchatAcompteFournisseurService;
use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\LigneEcritureComptable;
use Asnec\Comptabilite\App\Models\Paiement;
use Asnec\Comptabilite\App\Models\PlanComptableInstance;
use Asnec\Comptabilite\App\Services\CompteJournalService;
use Asnec\Comptabilite\App\Services\Facture\FactureEcritureComptableService;

class AchatAcompteFournisseurService implements IAchatAcompteFournisseurService
{
    public function __construct(
        protected FactureEcritureComptableService $factureEcritureService,
        protected CompteJournalService $compteJournalService
    ) {
    }

    public function genererEcritureDecaissementAcompte(Paiement $acompte, array $data): EcritureComptable
    {
        $acompte->loadMissing('tiers');
        if (!$acompte->tiers || $acompte->tiers->type !== 'FOURNISSEUR') {
            throw new \InvalidArgumentException('L\'acompte doit concerner un fournisseur.');
        }
        $journal = \Asnec\Comptabilite\App\Models\JournalComptable::findOrFail($acompte->journal_id ?? $data['journal_id'] ?? null);
        $compteBanqueId = $this->compteJournalService->resoudreCompteTresorerie($journal);
        $compte409Id = $this->getCompteParCode('409');
        $montant = (float) ($data['montant'] ?? $acompte->montant ?? 0);
        $datePiece = $data['date_paiement'] ?? $acompte->date_paiement ?? now();
        $entrepriseId = $data['entreprise_id'] ?? $acompte->entreprise_id ?? null;
        if (!$entrepriseId) {
            $entrepriseId = $acompte->tiers->entreprise_id ?? \Asnec\Comptabilite\App\Models\Entreprise::where('actif', true)->first()?->id ?? \Asnec\Comptabilite\App\Models\Entreprise::first()?->id;
        }

        $ecriture = EcritureComptable::create([
            'identifiant' => 'EC-ACC-FOUR-' . uniqid(),
            'numero' => 'ACC-FOUR-' . $acompte->id,
            'numero_piece' => $acompte->ref ?? 'ACC-FOUR-' . $acompte->id,
            'entreprise_id' => $entrepriseId,
            'journal_id' => $journal->id,
            'tiers_id' => $acompte->tiers_id,
            'paiement_id' => $acompte->id,
            'type_ecriture' => 'paiement',
            'date_comptable' => $datePiece,
            'libelle' => 'Acompte versé - Fournisseur ' . ($acompte->tiers->raison_sociale ?? ''),
            'total_debit' => $montant,
            'total_credit' => $montant,
            'ecart' => 0,
            'est_equilibree' => true,
            'statut' => 'validee',
            'montant_non_lettre' => $montant,
            'statut_lettrage' => 'non_lettre',
        ]);

        LigneEcritureComptable::create([
            'ecriture_comptable_id' => $ecriture->id,
            'compte_id' => $compte409Id,
            'numero_compte' => $this->getNumeroCompte($compte409Id),
            'debit' => $montant,
            'credit' => 0,
            'libelle' => 'Acompte fournisseur versé',
            'date_ecriture' => $datePiece,
            'ordre' => 1,
        ]);

        LigneEcritureComptable::create([
            'ecriture_comptable_id' => $ecriture->id,
            'compte_id' => $compteBanqueId,
            'numero_compte' => $this->getNumeroCompte($compteBanqueId),
            'debit' => 0,
            'credit' => $montant,
            'libelle' => 'Acompte fournisseur versé',
            'date_ecriture' => $datePiece,
            'ordre' => 2,
        ]);

        return $ecriture;
    }

    public function genererEcritureFactureFinale(Facture $facture): EcritureComptable
    {
        $facture->loadMissing('tiers');
        if (!$facture->tiers || $facture->tiers->type !== 'FOURNISSEUR') {
            throw new \InvalidArgumentException('La facture doit être associée à un fournisseur.');
        }
        return $this->factureEcritureService->genererEcritureComptable($facture);
    }

    private function getCompteParCode(string $code): int
    {
        $compte = PlanComptableInstance::where('code', $code)->first()
            ?? PlanComptableInstance::where('code', 'like', $code . '%')->first();
        if (!$compte) {
            throw new \Exception("Compte {$code} introuvable.");
        }
        return $compte->id;
    }

    private function getNumeroCompte(int $compteId): string
    {
        $compte = PlanComptableInstance::find($compteId);
        return $compte?->code ?? '';
    }
}
