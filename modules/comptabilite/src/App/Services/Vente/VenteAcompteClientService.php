<?php

namespace Asnec\Comptabilite\App\Services\Vente;

use Asnec\Comptabilite\App\Interfaces\Vente\IVenteAcompteClientService;
use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\LigneEcritureComptable;
use Asnec\Comptabilite\App\Models\Paiement;
use Asnec\Comptabilite\App\Models\PlanComptableInstance;
use Asnec\Comptabilite\App\Services\CompteJournalService;
use Asnec\Comptabilite\App\Services\CompteTiersService;
use Asnec\Comptabilite\App\Services\Facture\FactureEcritureComptableService;

/**
 * Service Flux 3 — Vente avec acompte client.
 *
 * Génère les écritures : encaissement acompte, TVA acompte, facture finale, imputation.
 */
class VenteAcompteClientService implements IVenteAcompteClientService
{
    public function __construct(
        protected FactureEcritureComptableService $factureEcritureService,
        protected CompteJournalService $compteJournalService,
        protected CompteTiersService $compteTiersService
    ) {
    }

    public function genererEcritureEncaissementAcompte(Paiement $acompte, array $data): EcritureComptable
    {
        $journal = \Asnec\Comptabilite\App\Models\JournalComptable::findOrFail($acompte->journal_id ?? $data['journal_id'] ?? null);
        $compteBanqueId = $this->compteJournalService->resoudreCompteTresorerie($journal);
        $compte419Id = $this->getCompteParCode('419');
        $tiers = $acompte->tiers;
        $montant = (float) ($data['montant'] ?? $acompte->montant ?? 0);

        $ecriture = EcritureComptable::create([
            'identifiant' => 'EC-ACC-CLI-' . uniqid(),
            'numero' => 'ACC-CLI-' . $acompte->id,
            'numero_piece' => $acompte->ref ?? 'ACC-CLI-' . $acompte->id,
            'entreprise_id' => $data['entreprise_id'],
            'journal_id' => $data['journal_id'] ?? $journal->id,
            'tiers_id' => $data['tiers_id'] ?? $acompte->tiers_id,
            'paiement_id' => $acompte->id,
            'type_ecriture' => 'paiement',
            'date_comptable' => $data['date_paiement'] ?? now(),
            'libelle' => "Acompte reçu - Client " . ($tiers->raison_sociale ?? ''),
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
            'compte_id' => $compteBanqueId,
            'numero_compte' => $this->getNumeroCompte($compteBanqueId),
            'debit' => $montant,
            'credit' => 0,
            'libelle' => 'Acompte client reçu',
            'date_ecriture' => $data['date_paiement'] ?? now(),
            'ordre' => 1,
        ]);

        LigneEcritureComptable::create([
            'ecriture_comptable_id' => $ecriture->id,
            'compte_id' => $compte419Id,
            'numero_compte' => $this->getNumeroCompte($compte419Id),
            'debit' => 0,
            'credit' => $montant,
            'libelle' => 'Acompte client reçu',
            'date_ecriture' => $data['date_paiement'] ?? now(),
            'ordre' => 2,
        ]);

        return $ecriture;
    }

    public function genererEcritureFactureAcompteTva(Paiement $acompte, float $montantTva): EcritureComptable
    {
        throw new \RuntimeException('Flux 3 (Facture acompte TVA) : à implémenter avec compte 4191 (D) + 44571 (C).');
    }

    public function genererEcritureFactureFinale(Facture $facture): EcritureComptable
    {
        $facture->loadMissing('tiers');
        if (!$facture->tiers || !in_array($facture->tiers->type, ['CLIENT', 'PROSPECT'])) {
            throw new \InvalidArgumentException('La facture doit être associée à un client.');
        }
        return $this->factureEcritureService->genererEcritureComptable($facture);
    }

    public function genererEcritureImputationAcompteEtSolde(
        Paiement $acompte,
        Facture $facture,
        float $montantImputation,
        ?Paiement $paiementSolde = null
    ): EcritureComptable {
        throw new \RuntimeException('Flux 3 (Imputation acompte + solde) : utiliser AcompteService::imputerAcompte pour l\'instant.');
    }

    private function getCompteParCode(string $code): int
    {
        $compte = PlanComptableInstance::where('code', $code)->first();
        if (!$compte) {
            $compte = PlanComptableInstance::where('code', 'like', $code . '%')->first();
        }
        if (!$compte) {
            throw new \Exception("Compte {$code} introuvable dans le plan comptable.");
        }
        return $compte->id;
    }

    private function getNumeroCompte(int $compteId): string
    {
        $compte = PlanComptableInstance::find($compteId);
        return $compte ? ($compte->code ?? '') : '';
    }
}
