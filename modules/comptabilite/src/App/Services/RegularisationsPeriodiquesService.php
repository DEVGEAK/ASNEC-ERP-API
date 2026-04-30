<?php

namespace Asnec\Comptabilite\App\Services;

use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\JournalComptable;
use Asnec\Comptabilite\App\Models\LigneEcritureComptable;
use Asnec\Comptabilite\App\Models\PlanComptableInstance;

/**
 * Service Régularisations Périodiques SYSCOHADA.
 *
 * Génère les écritures OD de fin de période :
 *  - CCA  (476) : Charges Constatées d'Avance     → D 476 / C 6xx
 *  - PCA  (477) : Produits Constatés d'Avance      → D 7xx / C 477
 *  - CAP  (408) : Charges À Payer                  → D 6xx / C 408
 *  - PAR (4181) : Produits À Recevoir              → D 4181 / C 7xx
 */
class RegularisationsPeriodiquesService
{
    /**
     * D 476 / C compteCharge
     */
    public function genererEcritureCCA(array $data): EcritureComptable
    {
        $compte476 = $this->resoudreCompte(['476', '4760'], $data['entreprise_id']);
        $compteCharge = PlanComptableInstance::findOrFail($data['compte_charge_id']);

        return $this->creerEcritureOD(
            $data,
            'CCA',
            'Charge constatée d\'avance',
            $compte476->id,   // débit
            $compteCharge->id // crédit
        );
    }

    /**
     * D compteProduit / C 477
     */
    public function genererEcriturePCA(array $data): EcritureComptable
    {
        $compte477 = $this->resoudreCompte(['477', '4770'], $data['entreprise_id']);
        $compteProduit = PlanComptableInstance::findOrFail($data['compte_produit_id']);

        return $this->creerEcritureOD(
            $data,
            'PCA',
            'Produit constaté d\'avance',
            $compteProduit->id, // débit
            $compte477->id      // crédit
        );
    }

    /**
     * D compteCharge / C 408
     */
    public function genererEcritureChargeAPayer(array $data): EcritureComptable
    {
        $compte408 = $this->resoudreCompte(['408', '4080', '4281'], $data['entreprise_id']);
        $compteCharge = PlanComptableInstance::findOrFail($data['compte_charge_id']);

        return $this->creerEcritureOD(
            $data,
            'CAP',
            'Charge à payer',
            $compteCharge->id, // débit
            $compte408->id     // crédit
        );
    }

    /**
     * D 4181 / C compteProduit
     */
    public function genererEcritureProduitARecevoir(array $data): EcritureComptable
    {
        $compte4181 = $this->resoudreCompte(['4181', '418'], $data['entreprise_id']);
        $compteProduit = PlanComptableInstance::findOrFail($data['compte_produit_id']);

        return $this->creerEcritureOD(
            $data,
            'PAR',
            'Produit à recevoir',
            $compte4181->id,   // débit
            $compteProduit->id // crédit
        );
    }

    // -------------------------------------------------------------------------

    private function creerEcritureOD(
        array $data,
        string $prefix,
        string $libelleDefaut,
        int $compteDebitId,
        int $compteCreditId
    ): EcritureComptable {
        $montant = (float) $data['montant'];
        $libelle = $data['libelle'] ?? $libelleDefaut;
        $date = $data['date'] ?? now()->toDateString();
        $journal = $this->resoudreJournalOD($data['entreprise_id'], $data['journal_id'] ?? null);

        $numero = $prefix . '-' . strtoupper(uniqid());

        $ecriture = EcritureComptable::create([
            'identifiant'    => 'EC-' . $numero,
            'numero'         => $numero,
            'numero_piece'   => $data['numero_piece'] ?? $numero,
            'entreprise_id'  => $data['entreprise_id'],
            'journal_id'     => $journal->id,
            'type_ecriture'  => 'regularisation',
            'date_comptable' => $date,
            'libelle'        => $libelle,
            'total_debit'    => $montant,
            'total_credit'   => $montant,
            'ecart'          => 0,
            'est_equilibree' => true,
            'statut'         => 'validee',
            'montant_non_lettre' => $montant,
            'statut_lettrage'    => 'non_lettre',
        ]);

        LigneEcritureComptable::create([
            'ecriture_comptable_id' => $ecriture->id,
            'compte_id'    => $compteDebitId,
            'numero_compte' => $this->getNumeroCompte($compteDebitId),
            'debit'        => $montant,
            'credit'       => 0,
            'libelle'      => $libelle,
            'date_ecriture' => $date,
            'ordre'        => 1,
        ]);

        LigneEcritureComptable::create([
            'ecriture_comptable_id' => $ecriture->id,
            'compte_id'    => $compteCreditId,
            'numero_compte' => $this->getNumeroCompte($compteCreditId),
            'debit'        => 0,
            'credit'       => $montant,
            'libelle'      => $libelle,
            'date_ecriture' => $date,
            'ordre'        => 2,
        ]);

        return $ecriture;
    }

    private function resoudreJournalOD(int $entrepriseId, ?int $journalId): JournalComptable
    {
        if ($journalId) {
            return JournalComptable::findOrFail($journalId);
        }
        $journal = JournalComptable::where('entreprise_id', $entrepriseId)
            ->where('code', 'OD')
            ->first();
        if (!$journal) {
            $journal = JournalComptable::where('entreprise_id', $entrepriseId)
                ->where('type_journal', 'od')
                ->first();
        }
        if (!$journal) {
            throw new \RuntimeException("Journal OD introuvable pour l'entreprise {$entrepriseId}.");
        }
        return $journal;
    }

    private function resoudreCompte(array $codes, int $entrepriseId): PlanComptableInstance
    {
        foreach ($codes as $code) {
            $c = PlanComptableInstance::where('code', $code)->where('entreprise_id', $entrepriseId)->first();
            if ($c) return $c;
        }
        foreach ($codes as $code) {
            $c = PlanComptableInstance::where('code', $code)->first();
            if ($c) return $c;
        }
        throw new \RuntimeException("Compte(s) " . implode('/', $codes) . " introuvable(s) dans le plan comptable.");
    }

    private function getNumeroCompte(int $compteId): string
    {
        $c = PlanComptableInstance::find($compteId);
        return $c?->code ?? '';
    }
}
