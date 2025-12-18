<?php

namespace Asnec\Etablissement\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Etablissement\App\Models\Bulletin;
use Asnec\Etablissement\App\Models\BulletinNote;
use Asnec\Etablissement\App\Models\Classe;
use Asnec\Etablissement\App\Models\Eleve;
use Asnec\Etablissement\App\Models\Inscription;
use Asnec\Etablissement\App\Services\BulletinService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class BulletinController extends ApiResponse
{
    protected BulletinService $bulletinService;

    public function __construct(BulletinService $bulletinService)
    {
        $this->bulletinService = $bulletinService;
    }

    /**
     * Preview du bulletin (calcul temps réel sans sauvegarde)
     */
    public function preview(int $eleveId, int $periodeId): \Illuminate\Http\JsonResponse
    {
        try {
            $bulletin = $this->bulletinService->generateBulletin($eleveId, $periodeId);
            return $this->sendSuccessResponse("Preview du bulletin généré", $bulletin);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Preview des bulletins d'une classe (calculs temps réel)
     */
    public function previewClasse(int $classeId, int $periodeId): \Illuminate\Http\JsonResponse
    {
        try {
            $classe = Classe::with('inscriptions.eleve')->findOrFail($classeId);

            $bulletins = [];
            $erreurs = [];

            foreach ($classe->inscriptions as $inscription) {
                if ($inscription->eleve) {
                    try {
                        $bulletin = $this->bulletinService->generateBulletin(
                            $inscription->eleve_id,
                            $periodeId,
                            $inscription->annee_scolaire_id
                        );
                        $bulletins[] = $bulletin;
                    } catch (Exception $e) {
                        // Logger l'erreur pour debug
                        $eleveNom = $inscription->eleve->nom ?? 'Inconnu';
                        $elevePrenom = $inscription->eleve->prenom ?? '';
                        $erreurs[] = [
                            'eleve' => "$eleveNom $elevePrenom",
                            'erreur' => $e->getMessage()
                        ];
                        \Log::error("Erreur preview bulletin pour élève {$inscription->eleve_id}: " . $e->getMessage());
                        continue;
                    }
                }
            }

            // Trier par moyenne décroissante
            usort($bulletins, function ($a, $b) {
                return ($b['moyenne_generale'] ?? 0) <=> ($a['moyenne_generale'] ?? 0);
            });

            return $this->sendSuccessResponse("Preview des bulletins de la classe", [
                'classe' => [
                    'id' => $classe->id,
                    'libelle' => $classe->libelle,
                ],
                'bulletins' => $bulletins,
                'total' => count($bulletins),
                'erreurs' => $erreurs,
                'total_inscriptions' => $classe->inscriptions->count(),
            ]);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Générer et sauvegarder un bulletin officiel
     */
    public function generer(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $request->validate([
                'eleve_id' => 'required|exists:eleves,id',
                'periode_id' => 'required|exists:periodes,id',
                'annee_scolaire_id' => 'nullable|exists:annees_scolaires,id',
                'appreciation' => 'nullable|string',
            ]);

            // Vérifier si un bulletin existe déjà
            $existant = Bulletin::where('eleve_id', $request->eleve_id)
                ->where('periode_id', $request->periode_id)
                ->first();

            if ($existant) {
                return $this->sendErrorResponse("Un bulletin existe déjà pour cet élève et cette période", null, 409);
            }

            // Générer les données du bulletin
            $data = $this->bulletinService->generateBulletin(
                $request->eleve_id,
                $request->periode_id,
                $request->annee_scolaire_id
            );

            // Sauvegarder le bulletin
            DB::transaction(function () use ($data, $request, &$bulletin) {
                $bulletin = Bulletin::create([
                    'eleve_id' => $data['eleve']['id'],
                    'periode_id' => $data['periode']['id'],
                    'classe_id' => $data['classe']['id'],
                    'annee_scolaire_id' => $data['annee_scolaire']['id'],

                    // Snapshot élève
                    'eleve_nom' => $data['eleve']['nom'],
                    'eleve_prenom' => $data['eleve']['prenom'],
                    'eleve_code' => $data['eleve']['code'],
                    'eleve_date_naissance' => $data['eleve']['date_naissance'],
                    'eleve_lieu_naissance' => $data['eleve']['lieu_naissance'],

                    // Résultats
                    'moyenne_generale' => $data['moyenne_generale'],
                    'total_points' => array_sum(array_column($data['moyennes_par_matiere'], 'points')),
                    'total_coefficients' => array_sum(array_column($data['moyennes_par_matiere'], 'coefficient')),
                    'rang' => $data['rang'],
                    'effectif_classe' => $data['effectif'],

                    // Administratif
                    'appreciation' => $request->appreciation,
                    'date_emission' => now(),
                    'status' => 'brouillon',
                ]);

                // Sauvegarder les notes du bulletin
                foreach ($data['moyennes_par_matiere'] as $matiere) {
                    BulletinNote::create([
                        'bulletin_id' => $bulletin->id,
                        'matiere_id' => $matiere['matiere_id'],
                        'matiere_libelle' => $matiere['matiere_libelle'],
                        'coefficient' => $matiere['coefficient'],
                        'moyenne_matiere' => $matiere['moyenne'],
                        'moyenne_classe' => $matiere['moyenne_classe'],
                        'points' => $matiere['points'],
                        'nombre_devoirs' => $matiere['nombre_devoirs'],
                        'nombre_compositions' => $matiere['nombre_compositions'],
                        'moyenne_devoirs' => $matiere['moyenne_devoirs'] ?? null,
                        'moyenne_composition' => $matiere['moyenne_composition'] ?? null,
                    ]);
                }
            });

            return $this->sendSuccessResponse("Bulletin généré et sauvegardé", $bulletin->load('notes'));
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Générer les bulletins d'une classe complète
     */
    public function genererClasse(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $request->validate([
                'classe_id' => 'required|exists:classes,id',
                'periode_id' => 'required|exists:periodes,id',
                'annee_scolaire_id' => 'nullable|exists:annees_scolaires,id',
            ]);

            $classe = Classe::with('inscriptions.eleve')->findOrFail($request->classe_id);

            $bulletinsGeneres = [];
            $erreurs = [];

            DB::transaction(function () use ($classe, $request, &$bulletinsGeneres, &$erreurs) {
                foreach ($classe->inscriptions as $inscription) {
                    if (!$inscription->eleve) continue;

                    try {
                        // Vérifier si déjà existant
                        $existant = Bulletin::where('eleve_id', $inscription->eleve_id)
                            ->where('periode_id', $request->periode_id)
                            ->first();

                        if ($existant) {
                            $erreurs[] = "Bulletin déjà existant pour {$inscription->eleve->nom} {$inscription->eleve->prenom}";
                            continue;
                        }

                        // Générer les données
                        $data = $this->bulletinService->generateBulletin(
                            $inscription->eleve_id,
                            $request->periode_id,
                            $request->annee_scolaire_id ?? $inscription->annee_scolaire_id
                        );

                        // Créer le bulletin
                        $bulletin = Bulletin::create([
                            'eleve_id' => $data['eleve']['id'],
                            'periode_id' => $data['periode']['id'],
                            'classe_id' => $data['classe']['id'],
                            'annee_scolaire_id' => $data['annee_scolaire']['id'],
                            'eleve_nom' => $data['eleve']['nom'],
                            'eleve_prenom' => $data['eleve']['prenom'],
                            'eleve_code' => $data['eleve']['code'],
                            'eleve_date_naissance' => $data['eleve']['date_naissance'],
                            'eleve_lieu_naissance' => $data['eleve']['lieu_naissance'],
                            'moyenne_generale' => $data['moyenne_generale'],
                            'total_points' => array_sum(array_column($data['moyennes_par_matiere'], 'points')),
                            'total_coefficients' => array_sum(array_column($data['moyennes_par_matiere'], 'coefficient')),
                            'rang' => $data['rang'],
                            'effectif_classe' => $data['effectif'],
                            'date_emission' => now(),
                            'status' => 'brouillon',
                        ]);

                        // Sauvegarder les notes
                        foreach ($data['moyennes_par_matiere'] as $matiere) {
                            BulletinNote::create([
                                'bulletin_id' => $bulletin->id,
                                'matiere_id' => $matiere['matiere_id'],
                                'matiere_libelle' => $matiere['matiere_libelle'],
                                'coefficient' => $matiere['coefficient'],
                                'moyenne_matiere' => $matiere['moyenne'],
                                'moyenne_classe' => $matiere['moyenne_classe'],
                                'points' => $matiere['points'],
                                'nombre_devoirs' => $matiere['nombre_devoirs'],
                                'nombre_compositions' => $matiere['nombre_compositions'],
                                'moyenne_devoirs' => $matiere['moyenne_devoirs'] ?? null,
                                'moyenne_composition' => $matiere['moyenne_composition'] ?? null,
                            ]);
                        }

                        $bulletinsGeneres[] = $bulletin;
                    } catch (Exception $e) {
                        $erreurs[] = "Erreur pour {$inscription->eleve->nom}: {$e->getMessage()}";
                    }
                }
            });

            return $this->sendSuccessResponse("Bulletins générés", [
                'bulletins' => $bulletinsGeneres,
                'total_generes' => count($bulletinsGeneres),
                'erreurs' => $erreurs
            ]);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Liste des bulletins avec filtres
     */
    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $query = Bulletin::with(['eleve', 'periode', 'classe', 'anneeScolaire', 'notes']);

            // Filtres
            if ($request->has('classe_id')) {
                $query->where('classe_id', $request->classe_id);
            }
            if ($request->has('periode_id')) {
                $query->where('periode_id', $request->periode_id);
            }
            if ($request->has('status')) {
                $query->where('status', $request->status);
            }

            $bulletins = $query->orderBy('created_at', 'desc')->get();

            return $this->sendSuccessResponse("Liste des bulletins", $bulletins);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Afficher un bulletin
     */
    public function show(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $bulletin = Bulletin::with(['notes', 'eleve', 'periode', 'classe', 'anneeScolaire'])
                ->findOrFail($id);

            return $this->sendSuccessResponse("Bulletin trouvé", $bulletin);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Mettre à jour l'appréciation
     */
    public function updateAppreciation(Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $request->validate([
                'appreciation' => 'required|string',
            ]);

            $bulletin = Bulletin::findOrFail($id);

            if ($bulletin->status === 'distribue') {
                return $this->sendErrorResponse("Impossible de modifier un bulletin distribué", null, 403);
            }

            $bulletin->update([
                'appreciation' => $request->appreciation
            ]);

            return $this->sendSuccessResponse("Appréciation mise à jour", $bulletin);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Valider un bulletin
     */
    public function valider(Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $bulletin = Bulletin::findOrFail($id);

            $bulletin->update([
                'status' => 'valide',
                'date_validation' => now(),
                'valide_par' => Auth::id(),
            ]);

            return $this->sendSuccessResponse("Bulletin validé", $bulletin);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Supprimer un bulletin
     */
    public function destroy(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $bulletin = Bulletin::findOrFail($id);

            if ($bulletin->status === 'distribue') {
                return $this->sendErrorResponse("Impossible de supprimer un bulletin distribué", null, 403);
            }

            $bulletin->delete();

            return $this->sendSuccessResponse("Bulletin supprimé", null);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
