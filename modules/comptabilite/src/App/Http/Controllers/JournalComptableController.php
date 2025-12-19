<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Asnec\Comptabilite\App\Models\JournalComptable;
use Asnec\Comptabilite\App\Http\Requests\StoreJournalComptableRequest;
use Asnec\Comptabilite\App\Http\Requests\UpdateJournalComptableRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JournalComptableController extends Controller
{
    /**
     * Liste tous les journaux comptables
     */
    public function index(Request $request): JsonResponse
    {
        $query = JournalComptable::with([
            'entreprise',
            'exercice',
            'compteContrepartie',
            'compteTresorerie',
            'creePar',
            'modifiePar',
            'cloturePar'
        ]);

        // Filtrer par entreprise
        if ($request->has('entreprise_id')) {
            $query->where('entreprise_id', $request->entreprise_id);
        }

        // Filtrer par type
        if ($request->has('type_journal')) {
            $query->where('type_journal', $request->type_journal);
        }

        // Filtrer par actif
        if ($request->has('actif')) {
            $query->where('actif', $request->actif);
        }

        // Recherche
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                  ->orWhere('libelle', 'like', "%{$search}%")
                  ->orWhere('identifiant', 'like', "%{$search}%");
            });
        }

        $journaux = $query->orderBy('ordre_affichage')->orderBy('code')->get();

        return response()->json([
            'status' => true,
            'data' => $journaux
        ]);
    }

    /**
     * Créer un nouveau journal comptable
     */
    public function store(StoreJournalComptableRequest $request): JsonResponse
    {
        try {
            DB::beginTransaction();

            // Générer l'identifiant unique
            $identifiant = $this->genererIdentifiant();

            $data = $request->validated();
            $data['identifiant'] = $identifiant;
            $data['cree_par'] = auth()->id();
            $data['date_creation'] = now();

            $journal = JournalComptable::create($data);

            DB::commit();

            return response()->json([
                'status' => true,
                'msg' => 'Journal comptable créé avec succès',
                'data' => $journal->load(['entreprise', 'exercice', 'compteContrepartie', 'compteTresorerie'])
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la création du journal comptable',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Afficher un journal comptable
     */
    public function show(int $id): JsonResponse
    {
        $journal = JournalComptable::with([
            'entreprise',
            'exercice',
            'compteContrepartie',
            'compteTresorerie',
            'creePar',
            'modifiePar',
            'cloturePar'
        ])->find($id);

        if (!$journal) {
            return response()->json([
                'status' => false,
                'msg' => 'Journal comptable introuvable'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => $journal
        ]);
    }

    /**
     * Mettre à jour un journal comptable
     */
    public function update(UpdateJournalComptableRequest $request, int $id): JsonResponse
    {
        try {
            $journal = JournalComptable::find($id);

            if (!$journal) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Journal comptable introuvable'
                ], 404);
            }

            // Vérifier si le journal est clôturé
            if ($journal->cloture && !$request->has('cloture')) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Impossible de modifier un journal clôturé'
                ], 403);
            }

            DB::beginTransaction();

            $data = $request->validated();
            $data['modifie_par'] = auth()->id();
            $data['date_modification'] = now();

            $journal->update($data);

            DB::commit();

            return response()->json([
                'status' => true,
                'msg' => 'Journal comptable mis à jour avec succès',
                'data' => $journal->load(['entreprise', 'exercice', 'compteContrepartie', 'compteTresorerie'])
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la mise à jour du journal comptable',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Supprimer un journal comptable
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $journal = JournalComptable::find($id);

            if (!$journal) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Journal comptable introuvable'
                ], 404);
            }

            // Vérifier si le journal est clôturé
            if ($journal->cloture) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Impossible de supprimer un journal clôturé'
                ], 403);
            }

            $journal->delete();

            return response()->json([
                'status' => true,
                'msg' => 'Journal comptable supprimé avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la suppression du journal comptable',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Clôturer un journal comptable
     */
    public function cloturer(int $id): JsonResponse
    {
        try {
            $journal = JournalComptable::find($id);

            if (!$journal) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Journal comptable introuvable'
                ], 404);
            }

            DB::beginTransaction();

            $journal->update([
                'cloture' => true,
                'date_cloture' => now(),
                'cloture_par' => auth()->id(),
            ]);

            DB::commit();

            return response()->json([
                'status' => true,
                'msg' => 'Journal comptable clôturé avec succès',
                'data' => $journal->fresh()
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la clôture du journal comptable',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Rouvrir un journal comptable
     */
    public function rouvrir(int $id): JsonResponse
    {
        try {
            $journal = JournalComptable::find($id);

            if (!$journal) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Journal comptable introuvable'
                ], 404);
            }

            DB::beginTransaction();

            $journal->update([
                'cloture' => false,
                'date_cloture' => null,
                'cloture_par' => null,
            ]);

            DB::commit();

            return response()->json([
                'status' => true,
                'msg' => 'Journal comptable rouvert avec succès',
                'data' => $journal->fresh()
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la réouverture du journal comptable',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Toggle actif
     */
    public function toggleActif(int $id): JsonResponse
    {
        try {
            $journal = JournalComptable::find($id);

            if (!$journal) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Journal comptable introuvable'
                ], 404);
            }

            $journal->actif = !$journal->actif;
            $journal->save();

            return response()->json([
                'status' => true,
                'msg' => 'Statut du journal mis à jour',
                'data' => $journal
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la mise à jour du statut',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Générer un identifiant unique
     */
    private function genererIdentifiant(): string
    {
        do {
            $identifiant = 'JRN' . str_pad(rand(1, 999999), 6, '0', STR_PAD_LEFT);
        } while (JournalComptable::where('identifiant', $identifiant)->exists());

        return $identifiant;
    }
}

