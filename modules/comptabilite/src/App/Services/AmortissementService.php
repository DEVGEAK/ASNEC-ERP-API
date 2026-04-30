<?php

namespace Asnec\Comptabilite\App\Services;

use Asnec\Comptabilite\App\Models\Amortissement;
use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\ExerciceComptable;
use Asnec\Comptabilite\App\Models\Immobilisation;
use Asnec\Comptabilite\App\Models\JournalComptable;
use Asnec\Comptabilite\App\Models\LigneEcritureComptable;
use Asnec\Comptabilite\App\Models\PlanComptableInstance;
use Illuminate\Support\Facades\DB;

/**
 * Service Amortissements SYSCOHADA.
 *
 * Plan linéaire : dotation annuelle = valeur_brute / durée
 * Écriture générée : D 681 / C 28x
 */
class AmortissementService
{
    /**
     * Calcule le plan d'amortissement théorique (sans persistance).
     */
    public function calculerPlan(Immobilisation $immobilisation): array
    {
        $valeurBrute = (float) $immobilisation->valeur_brute;
        $duree = (int) $immobilisation->duree_amortissement_ans;

        if ($duree <= 0 || $valeurBrute <= 0) {
            return [];
        }

        $dotationAnnuelle = round($valeurBrute / $duree, 2);
        $plan = [];
        $cumul = 0;
        $vnc = $valeurBrute;
        $anneeDebut = (int) $immobilisation->date_mise_en_service?->format('Y')
            ?? (int) $immobilisation->date_acquisition->format('Y');

        for ($i = 0; $i < $duree; $i++) {
            $annee = $anneeDebut + $i;
            $dotation = ($i === $duree - 1) ? round($vnc, 2) : $dotationAnnuelle;
            $vnc = round($vnc - $dotation, 2);
            $cumul = round($cumul + $dotation, 2);

            $plan[] = [
                'annee'               => $annee,
                'dotation'            => $dotation,
                'cumul_amortissements' => $cumul,
                'valeur_nette_avant'  => round($vnc + $dotation, 2),
                'valeur_nette_apres'  => max(0, $vnc),
            ];
        }

        return $plan;
    }

    /**
     * Génère l'écriture comptable de dotation aux amortissements pour une année.
     * D 681 / C 28x
     */
    public function genererEcritureAmortissement(
        Immobilisation $immobilisation,
        int $annee,
        ?int $exerciceId = null,
        ?int $journalId = null
    ): Amortissement {
        $immobilisation->load(['amortissements', 'compteAmortissement', 'compteCharge']);

        $plan = $this->calculerPlan($immobilisation);
        $lignePlan = collect($plan)->firstWhere('annee', $annee);

        if (!$lignePlan) {
            throw new \InvalidArgumentException("Aucune dotation calculée pour l'année {$annee}.");
        }

        // Vérifie si déjà généré
        $existant = $immobilisation->amortissements()->where('annee', $annee)->first();
        if ($existant) {
            throw new \RuntimeException("Une dotation d'amortissement existe déjà pour l'année {$annee}.");
        }

        $montant = $lignePlan['dotation'];
        $entrepriseId = $immobilisation->entreprise_id;

        $compte681 = $this->resoudreCompte681($immobilisation, $entrepriseId);
        $compte28x = $this->resoudreCompte28x($immobilisation, $entrepriseId);
        $journal = $this->resoudreJournalOD($entrepriseId, $journalId ?? $immobilisation->journal_id);

        $dateAmortissement = "{$annee}-12-31";
        $libelle = "Dotation amort. {$immobilisation->libelle} ({$annee})";
        $numero = 'AMO-' . $annee . '-' . $immobilisation->id;

        return DB::transaction(function () use (
            $immobilisation, $annee, $exerciceId, $montant,
            $lignePlan, $compte681, $compte28x, $journal,
            $dateAmortissement, $libelle, $numero, $entrepriseId
        ) {
            $ecriture = EcritureComptable::create([
                'identifiant'    => 'EC-' . $numero,
                'numero'         => $numero,
                'numero_piece'   => $numero,
                'entreprise_id'  => $entrepriseId,
                'journal_id'     => $journal->id,
                'type_ecriture'  => 'amortissement',
                'date_comptable' => $dateAmortissement,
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
                'compte_id'    => $compte681->id,
                'numero_compte' => $compte681->code,
                'debit'        => $montant,
                'credit'       => 0,
                'libelle'      => $libelle,
                'date_ecriture' => $dateAmortissement,
                'ordre'        => 1,
            ]);

            LigneEcritureComptable::create([
                'ecriture_comptable_id' => $ecriture->id,
                'compte_id'    => $compte28x->id,
                'numero_compte' => $compte28x->code,
                'debit'        => 0,
                'credit'       => $montant,
                'libelle'      => $libelle,
                'date_ecriture' => $dateAmortissement,
                'ordre'        => 2,
            ]);

            $amortissement = Amortissement::create([
                'immobilisation_id'    => $immobilisation->id,
                'entreprise_id'        => $entrepriseId,
                'exercice_id'          => $exerciceId,
                'annee'                => $annee,
                'date_amortissement'   => $dateAmortissement,
                'montant_amortissement' => $montant,
                'valeur_nette_avant'   => $lignePlan['valeur_nette_avant'],
                'valeur_nette_apres'   => $lignePlan['valeur_nette_apres'],
                'cumul_amortissements' => $lignePlan['cumul_amortissements'],
                'ecriture_comptable_id' => $ecriture->id,
                'statut'               => 'valide',
            ]);

            // MAJ valeur résiduelle sur l'immobilisation
            $immobilisation->update(['valeur_residuelle' => $lignePlan['valeur_nette_apres']]);

            return $amortissement;
        });
    }

    // -------------------------------------------------------------------------

    private function resoudreCompte681(Immobilisation $immo, int $entrepriseId): PlanComptableInstance
    {
        if ($immo->compte_charge_id) {
            return PlanComptableInstance::findOrFail($immo->compte_charge_id);
        }
        return $this->resoudreCompte(['681', '6811', '68100'], $entrepriseId);
    }

    private function resoudreCompte28x(Immobilisation $immo, int $entrepriseId): PlanComptableInstance
    {
        if ($immo->compte_amortissement_id) {
            return PlanComptableInstance::findOrFail($immo->compte_amortissement_id);
        }
        $codesParCategorie = [
            'materiel_informatique' => ['2861', '286'],
            'materiel_bureau'       => ['2861', '286'],
            'mobilier'              => ['2861', '286'],
            'vehicule'              => ['2871', '287'],
            'batiment'              => ['2841', '284'],
            'immobilisation_incorporelle' => ['281'],
            'terrain'               => ['2841', '284'],
        ];
        $codes = $codesParCategorie[$immo->categorie] ?? ['288', '28'];
        $codes[] = '28';
        return $this->resoudreCompte($codes, $entrepriseId);
    }

    private function resoudreJournalOD(int $entrepriseId, ?int $journalId): JournalComptable
    {
        if ($journalId) {
            return JournalComptable::findOrFail($journalId);
        }
        $j = JournalComptable::where('entreprise_id', $entrepriseId)->where('code', 'OD')->first()
            ?? JournalComptable::where('entreprise_id', $entrepriseId)->where('type_journal', 'od')->first();
        if (!$j) {
            throw new \RuntimeException("Journal OD introuvable pour l'entreprise {$entrepriseId}.");
        }
        return $j;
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
        throw new \RuntimeException("Aucun compte amortissement (" . implode('/', $codes) . ") trouvé dans le plan comptable.");
    }
}
