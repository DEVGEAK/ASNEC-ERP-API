<?php

namespace Asnec\Comptabilite\App\Services;

use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\ExerciceComptable;
use Asnec\Comptabilite\App\Models\JournalComptable;
use Asnec\Comptabilite\App\Models\LigneEcritureComptable;
use Asnec\Comptabilite\App\Models\PlanComptableInstance;
use Illuminate\Support\Facades\DB;

/**
 * Service Clôture d'Exercice SYSCOHADA.
 *
 * Génère les écritures de centralisation de résultat :
 *   D 7xx (soldes créditeurs) / C 6xx (soldes débiteurs) / C 131 (bénéfice) ou D 139 (perte)
 *
 * Étapes :
 *   1. apercu()   — calcule les soldes sans rien persister
 *   2. genererEcritures() — génère l'OD de clôture en DB
 *   3. cloturer() — verrouille l'exercice (délègue au controller existant)
 */
class CloturExerciceService
{
    /**
     * Calcule les soldes 6xx / 7xx sans persistance.
     * Retourne un aperçu utilisable par le frontend.
     */
    public function apercu(ExerciceComptable $exercice): array
    {
        [$soldesCharges, $soldesProduits] = $this->calculerSoldes($exercice);

        $totalCharges = collect($soldesCharges)->sum('solde');
        $totalProduits = collect($soldesProduits)->sum('solde');
        $resultat = $totalProduits - $totalCharges;

        return [
            'exercice'        => $exercice->only('id', 'libelle', 'date_debut', 'date_fin', 'statut', 'verrouille'),
            'charges'         => $soldesCharges,
            'produits'        => $soldesProduits,
            'total_charges'   => round($totalCharges, 2),
            'total_produits'  => round($totalProduits, 2),
            'resultat'        => round($resultat, 2),
            'type_resultat'   => $resultat >= 0 ? 'benefice' : 'perte',
        ];
    }

    /**
     * Génère l'écriture OD de centralisation du résultat.
     * Idempotente : lève une exception si déjà générée pour cet exercice.
     */
    public function genererEcritures(ExerciceComptable $exercice, int $userId): EcritureComptable
    {
        if ($exercice->verrouille) {
            throw new \RuntimeException("L'exercice est déjà verrouillé.");
        }

        $numeroRef = 'CLOTURE-EX-' . $exercice->id;

        $dejaGeneree = EcritureComptable::where('numero', $numeroRef)
            ->where('entreprise_id', $exercice->entreprise_id)
            ->first();

        if ($dejaGeneree) {
            throw new \RuntimeException("Les écritures de clôture ont déjà été générées pour cet exercice.");
        }

        [$soldesCharges, $soldesProduits] = $this->calculerSoldes($exercice);

        $totalCharges = collect($soldesCharges)->sum('solde');
        $totalProduits = collect($soldesProduits)->sum('solde');
        $resultat = round($totalProduits - $totalCharges, 2);

        if ($totalCharges == 0 && $totalProduits == 0) {
            throw new \RuntimeException("Aucun solde de charges ou produits trouvé pour cet exercice.");
        }

        $journal = $this->resoudreJournalOD($exercice->entreprise_id);
        $compteResultat = $this->resoudreCompteResultat($resultat, $exercice->entreprise_id);
        $dateCloture = $exercice->date_fin->toDateString();

        return DB::transaction(function () use (
            $exercice, $soldesCharges, $soldesProduits,
            $totalCharges, $totalProduits, $resultat,
            $journal, $compteResultat, $dateCloture, $numeroRef, $userId
        ) {
            $totalDebit  = round(collect($soldesProduits)->sum('solde') + ($resultat < 0 ? abs($resultat) : 0), 2);
            $totalCredit = round(collect($soldesCharges)->sum('solde')  + ($resultat >= 0 ? $resultat : 0), 2);

            $ecriture = EcritureComptable::create([
                'identifiant'    => 'EC-' . $numeroRef,
                'numero'         => $numeroRef,
                'numero_piece'   => $numeroRef,
                'entreprise_id'  => $exercice->entreprise_id,
                'journal_id'     => $journal->id,
                'type_ecriture'  => 'cloture',
                'date_comptable' => $dateCloture,
                'libelle'        => 'Centralisation résultat — Exercice ' . $exercice->libelle,
                'total_debit'    => $totalDebit,
                'total_credit'   => $totalCredit,
                'ecart'          => 0,
                'est_equilibree' => true,
                'statut'         => 'validee',
                'montant_non_lettre' => 0,
                'statut_lettrage'    => 'non_lettre',
                'created_by'     => $userId,
            ]);

            $ordre = 1;

            // Débit des produits (7xx) — on solde leurs crédits
            foreach ($soldesProduits as $ligne) {
                LigneEcritureComptable::create([
                    'ecriture_comptable_id' => $ecriture->id,
                    'compte_id'    => $ligne['compte_id'],
                    'numero_compte' => $ligne['numero_compte'],
                    'debit'        => $ligne['solde'],
                    'credit'       => 0,
                    'libelle'      => 'Solde produits — clôture exercice',
                    'date_ecriture' => $dateCloture,
                    'ordre'        => $ordre++,
                ]);
            }

            // Crédit des charges (6xx) — on solde leurs débits
            foreach ($soldesCharges as $ligne) {
                LigneEcritureComptable::create([
                    'ecriture_comptable_id' => $ecriture->id,
                    'compte_id'    => $ligne['compte_id'],
                    'numero_compte' => $ligne['numero_compte'],
                    'debit'        => 0,
                    'credit'       => $ligne['solde'],
                    'libelle'      => 'Solde charges — clôture exercice',
                    'date_ecriture' => $dateCloture,
                    'ordre'        => $ordre++,
                ]);
            }

            // Compte de résultat (131 bénéfice ou 139 perte)
            LigneEcritureComptable::create([
                'ecriture_comptable_id' => $ecriture->id,
                'compte_id'    => $compteResultat->id,
                'numero_compte' => $compteResultat->code,
                'debit'        => $resultat < 0 ? abs($resultat) : 0,
                'credit'       => $resultat >= 0 ? $resultat : 0,
                'libelle'      => $resultat >= 0 ? 'Résultat net — Bénéfice' : 'Résultat net — Perte',
                'date_ecriture' => $dateCloture,
                'ordre'        => $ordre,
            ]);

            // Mise à jour statut exercice
            $exercice->update([
                'statut'                 => 'en_cours_de_cloture',
                'cloture_par'            => $userId,
            ]);

            return $ecriture;
        });
    }

    // -------------------------------------------------------------------------

    /**
     * Calcule les soldes nets de chaque compte 6xx et 7xx sur la période de l'exercice.
     * Retourne [soldesCharges[], soldesProduits[]]
     */
    private function calculerSoldes(ExerciceComptable $exercice): array
    {
        $lignes = LigneEcritureComptable::join(
                'ecritures_comptables',
                'lignes_ecritures_comptables.ecriture_comptable_id',
                '=',
                'ecritures_comptables.id'
            )
            ->where('ecritures_comptables.entreprise_id', $exercice->entreprise_id)
            ->where('ecritures_comptables.date_comptable', '>=', $exercice->date_debut)
            ->where('ecritures_comptables.date_comptable', '<=', $exercice->date_fin)
            ->where('ecritures_comptables.statut', 'validee')
            ->whereNull('lignes_ecritures_comptables.deleted_at')
            ->whereRaw("lignes_ecritures_comptables.numero_compte REGEXP '^[67]'")
            ->selectRaw('
                lignes_ecritures_comptables.compte_id,
                lignes_ecritures_comptables.numero_compte,
                SUM(lignes_ecritures_comptables.debit) as total_debit,
                SUM(lignes_ecritures_comptables.credit) as total_credit
            ')
            ->groupBy('lignes_ecritures_comptables.compte_id', 'lignes_ecritures_comptables.numero_compte')
            ->get();

        $soldesCharges  = [];
        $soldesProduits = [];

        foreach ($lignes as $ligne) {
            $code = $ligne->numero_compte ?? '';
            $soldeNet = round((float)$ligne->total_debit - (float)$ligne->total_credit, 2);

            if (str_starts_with($code, '6') && $soldeNet > 0) {
                // Charge : solde débiteur positif
                $soldesCharges[] = [
                    'compte_id'     => $ligne->compte_id,
                    'numero_compte' => $code,
                    'solde'         => $soldeNet,
                    'total_debit'   => (float)$ligne->total_debit,
                    'total_credit'  => (float)$ligne->total_credit,
                ];
            } elseif (str_starts_with($code, '7') && $soldeNet < 0) {
                // Produit : solde créditeur (valeur absolue)
                $soldesProduits[] = [
                    'compte_id'     => $ligne->compte_id,
                    'numero_compte' => $code,
                    'solde'         => abs($soldeNet),
                    'total_debit'   => (float)$ligne->total_debit,
                    'total_credit'  => (float)$ligne->total_credit,
                ];
            }
        }

        return [$soldesCharges, $soldesProduits];
    }

    private function resoudreJournalOD(int $entrepriseId): JournalComptable
    {
        $j = JournalComptable::where('entreprise_id', $entrepriseId)->where('code', 'OD')->first()
            ?? JournalComptable::where('entreprise_id', $entrepriseId)->where('type_journal', 'od')->first();

        if (!$j) {
            throw new \RuntimeException("Journal OD introuvable pour l'entreprise.");
        }
        return $j;
    }

    private function resoudreCompteResultat(float $resultat, int $entrepriseId): PlanComptableInstance
    {
        // Bénéfice → 131 ; Perte → 139 (ou 132)
        $codesBenefice = ['131', '1310'];
        $codesPerte    = ['139', '1390', '132', '1320'];
        $codes = $resultat >= 0 ? $codesBenefice : $codesPerte;

        foreach ($codes as $code) {
            $c = PlanComptableInstance::where('code', $code)->where('entreprise_id', $entrepriseId)->first();
            if ($c) return $c;
        }
        foreach ($codes as $code) {
            $c = PlanComptableInstance::where('code', $code)->first();
            if ($c) return $c;
        }

        // Fallback générique 13x
        $c = PlanComptableInstance::where('code', 'like', '13%')
            ->where('entreprise_id', $entrepriseId)
            ->first()
            ?? PlanComptableInstance::where('code', 'like', '13%')->first();

        if (!$c) {
            throw new \RuntimeException("Compte de résultat (131/139) introuvable dans le plan comptable.");
        }
        return $c;
    }
}
