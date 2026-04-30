<?php

namespace Asnec\Comptabilite\App\Services;

use Asnec\Comptabilite\App\Models\ReleveBancaire;
use Asnec\Comptabilite\App\Models\ReleveBancaireEcriture;
use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\CompteBancaire;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class RapprochementBancaireService
{
    /**
     * Créer un nouveau relevé bancaire
     */
    public function creer(array $data): array
    {
        // Vérifier qu'il n'existe pas déjà un relevé pour cette période et ce compte
        $existant = ReleveBancaire::where('compte_bancaire_id', $data['compte_bancaire_id'])
            ->where(function ($q) use ($data) {
                $q->whereBetween('date_debut', [$data['date_debut'], $data['date_fin']])
                  ->orWhereBetween('date_fin', [$data['date_debut'], $data['date_fin']])
                  ->orWhere(function ($q2) use ($data) {
                      $q2->where('date_debut', '<=', $data['date_debut'])
                         ->where('date_fin', '>=', $data['date_fin']);
                  });
            })
            ->where('statut', 'valide')
            ->first();

        if ($existant) {
            return [
                'success' => false,
                'message' => "Un rapprochement validé couvre déjà cette période (n°{$existant->id}).",
            ];
        }

        $releve = ReleveBancaire::create([
            'entreprise_id'     => $data['entreprise_id'],
            'compte_bancaire_id'=> $data['compte_bancaire_id'],
            'date_debut'        => $data['date_debut'],
            'date_fin'          => $data['date_fin'],
            'solde_ouverture'   => $data['solde_ouverture'] ?? 0,
            'solde_fermeture'   => $data['solde_fermeture'] ?? 0,
            'notes'             => $data['notes'] ?? null,
            'statut'            => 'brouillon',
            'created_by'        => Auth::id(),
            'updated_by'        => Auth::id(),
        ]);

        return ['success' => true, 'releve' => $releve->load('compteBancaire.banque')];
    }

    /**
     * Récupérer un relevé avec ses statistiques calculées
     */
    public function show(int $releveId): array
    {
        $releve = ReleveBancaire::with(['compteBancaire.banque', 'compteBancaire.compteComptable'])->find($releveId);
        if (!$releve) {
            return ['success' => false, 'message' => 'Relevé introuvable'];
        }

        $stats = $this->calculerSoldes($releve);

        return [
            'success' => true,
            'releve'  => $releve,
            'stats'   => $stats,
        ];
    }

    /**
     * Récupérer les écritures du journal bancaire pour la période du relevé
     * avec indication de si elles sont déjà pointées
     */
    public function getEcritures(int $releveId, array $filters = []): array
    {
        $releve = ReleveBancaire::with(['compteBancaire.compteComptable'])->find($releveId);
        if (!$releve) {
            return ['success' => false, 'message' => 'Relevé introuvable'];
        }

        $compteBancaire = $releve->compteBancaire;
        if (!$compteBancaire->journal_id) {
            return ['success' => false, 'message' => 'Aucun journal associé à ce compte bancaire'];
        }

        $compteComptableId = $compteBancaire->compte_comptable_id;

        // IDs des écritures déjà pointées pour ce relevé
        $pointeeIds = ReleveBancaireEcriture::where('releve_bancaire_id', $releveId)
            ->pluck('ecriture_comptable_id')
            ->toArray();

        $query = EcritureComptable::with([
                'lignes' => fn($q) => $q->where('compte_id', $compteComptableId),
                'journal',
            ])
            ->where('journal_id', $compteBancaire->journal_id)
            ->where('entreprise_id', $releve->entreprise_id)
            ->where('statut', 'validee')
            ->whereBetween('date_comptable', [$releve->date_debut, $releve->date_fin]);

        // Filtre optionnel : pointées / non pointées / toutes
        if (!empty($filters['pointage'])) {
            if ($filters['pointage'] === 'pointe') {
                $query->whereIn('id', $pointeeIds);
            } elseif ($filters['pointage'] === 'non_pointe') {
                $query->whereNotIn('id', $pointeeIds);
            }
        }

        $ecritures = $query->orderBy('date_comptable', 'asc')->get();

        // Ajouter le flag est_pointe + montant sur compte bancaire
        $ecritures = $ecritures->map(function ($e) use ($pointeeIds, $compteComptableId) {
            $ligne = $e->lignes->first();
            $e->est_pointe      = in_array($e->id, $pointeeIds);
            $e->montant_debit   = $ligne ? (float)$ligne->debit  : 0;
            $e->montant_credit  = $ligne ? (float)$ligne->credit : 0;
            return $e;
        });

        return ['success' => true, 'ecritures' => $ecritures, 'nb_pointees' => count($pointeeIds)];
    }

    /**
     * Pointer une écriture (l'associer au relevé)
     */
    public function pointer(int $releveId, int $ecritureId): array
    {
        $releve = ReleveBancaire::find($releveId);
        if (!$releve) return ['success' => false, 'message' => 'Relevé introuvable'];
        if ($releve->statut === 'valide') return ['success' => false, 'message' => 'Le relevé est déjà validé'];

        // Vérifier que l'écriture existe et appartient au bon journal
        $ecriture = EcritureComptable::find($ecritureId);
        if (!$ecriture) return ['success' => false, 'message' => 'Écriture introuvable'];
        if ((int)$ecriture->journal_id !== (int)$releve->compteBancaire->journal_id) {
            return ['success' => false, 'message' => 'Cette écriture n\'appartient pas au journal de ce compte bancaire'];
        }

        // Vérifier si déjà pointée sur un autre relevé validé
        $autrePointage = ReleveBancaireEcriture::where('ecriture_comptable_id', $ecritureId)
            ->where('releve_bancaire_id', '!=', $releveId)
            ->whereHas('releve', fn($q) => $q->where('statut', 'valide'))
            ->first();

        if ($autrePointage) {
            return ['success' => false, 'message' => 'Cette écriture est déjà pointée dans un relevé validé'];
        }

        ReleveBancaireEcriture::firstOrCreate(
            ['releve_bancaire_id' => $releveId, 'ecriture_comptable_id' => $ecritureId],
            ['date_pointage' => now(), 'pointe_par' => Auth::id()]
        );

        return ['success' => true, 'stats' => $this->calculerSoldes($releve)];
    }

    /**
     * Dépointer une écriture
     */
    public function deposerPointage(int $releveId, int $ecritureId): array
    {
        $releve = ReleveBancaire::find($releveId);
        if (!$releve) return ['success' => false, 'message' => 'Relevé introuvable'];
        if ($releve->statut === 'valide') return ['success' => false, 'message' => 'Le relevé est validé, impossible de dépointer'];

        ReleveBancaireEcriture::where('releve_bancaire_id', $releveId)
            ->where('ecriture_comptable_id', $ecritureId)
            ->delete();

        return ['success' => true, 'stats' => $this->calculerSoldes($releve)];
    }

    /**
     * Valider le relevé (fige le rapprochement)
     */
    public function valider(int $releveId): array
    {
        $releve = ReleveBancaire::find($releveId);
        if (!$releve) return ['success' => false, 'message' => 'Relevé introuvable'];
        if ($releve->statut === 'valide') return ['success' => false, 'message' => 'Déjà validé'];

        $stats = $this->calculerSoldes($releve);
        if (abs($stats['ecart']) > 0.01) {
            return [
                'success' => false,
                'message' => "L'écart doit être nul avant de valider. Écart actuel : " . number_format($stats['ecart'], 2) . " FCFA",
                'stats'   => $stats,
            ];
        }

        $releve->update([
            'statut'          => 'valide',
            'valide_par'      => Auth::id(),
            'date_validation' => now(),
            'updated_by'      => Auth::id(),
        ]);

        // Mettre à jour la date de dernier rapprochement sur le compte bancaire
        $releve->compteBancaire->update(['dernier_rapprochement' => $releve->date_fin]);

        return ['success' => true, 'message' => 'Rapprochement validé avec succès', 'stats' => $stats];
    }

    /**
     * Dévalider (remettre en brouillon)
     */
    public function devalider(int $releveId): array
    {
        $releve = ReleveBancaire::find($releveId);
        if (!$releve) return ['success' => false, 'message' => 'Relevé introuvable'];
        if ($releve->statut !== 'valide') return ['success' => false, 'message' => 'Le relevé n\'est pas validé'];

        $releve->update([
            'statut'          => 'brouillon',
            'valide_par'      => null,
            'date_validation' => null,
            'updated_by'      => Auth::id(),
        ]);

        return ['success' => true, 'message' => 'Relevé remis en brouillon'];
    }

    /**
     * Calculer les soldes et statistiques du relevé
     */
    public function calculerSoldes(ReleveBancaire $releve): array
    {
        $compteComptableId = $releve->compteBancaire->compte_comptable_id;
        $pointeeIds = ReleveBancaireEcriture::where('releve_bancaire_id', $releve->id)
            ->pluck('ecriture_comptable_id');

        $nbPointees = $pointeeIds->count();

        $sommes = DB::table('lignes_ecritures_comptables')
            ->whereIn('ecriture_comptable_id', $pointeeIds)
            ->where('compte_id', $compteComptableId)
            ->selectRaw('COALESCE(SUM(debit), 0) as total_debit, COALESCE(SUM(credit), 0) as total_credit')
            ->first();

        $soldePointe    = (float)$releve->solde_ouverture + (float)$sommes->total_debit - (float)$sommes->total_credit;
        $ecart          = (float)$releve->solde_fermeture - $soldePointe;

        // Total des écritures du journal dans la période (non pointées)
        $nbTotal = EcritureComptable::where('journal_id', $releve->compteBancaire->journal_id)
            ->where('entreprise_id', $releve->entreprise_id)
            ->where('statut', 'validee')
            ->whereBetween('date_comptable', [$releve->date_debut, $releve->date_fin])
            ->count();

        return [
            'nb_ecritures_total'      => $nbTotal,
            'nb_ecritures_pointees'   => $nbPointees,
            'nb_ecritures_non_pointees' => $nbTotal - $nbPointees,
            'total_debit_pointe'      => (float)$sommes->total_debit,
            'total_credit_pointe'     => (float)$sommes->total_credit,
            'solde_pointe'            => round($soldePointe, 2),
            'ecart'                   => round($ecart, 2),
            'est_equilibre'           => abs($ecart) <= 0.01,
        ];
    }

    /**
     * Liste des relevés pour une entreprise
     */
    public function index(int $entrepriseId, array $filters = []): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $query = ReleveBancaire::with(['compteBancaire.banque'])
            ->where('entreprise_id', $entrepriseId)
            ->orderBy('date_fin', 'desc');

        if (!empty($filters['compte_bancaire_id'])) {
            $query->where('compte_bancaire_id', $filters['compte_bancaire_id']);
        }
        if (!empty($filters['statut'])) {
            $query->where('statut', $filters['statut']);
        }

        $perPage = $filters['per_page'] ?? 20;
        return $query->paginate($perPage);
    }
}
