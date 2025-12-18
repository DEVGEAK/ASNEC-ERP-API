<?php

namespace Asnec\Etablissement\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Etablissement\App\Interfaces\BulletinInterface;
use Asnec\Etablissement\App\Models\Note;
use Asnec\Etablissement\App\Models\Evaluation;
use Asnec\Etablissement\App\Models\Eleve;
use Asnec\Etablissement\App\Models\Classe;
use Asnec\Etablissement\App\Models\NiveauMatiere;
use Asnec\Etablissement\App\Models\AnneeScolaire;
use Asnec\Etablissement\App\Models\Inscription;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BulletinService implements BulletinInterface
{
    use AuthUserTrait;
    /**
     * Générer les données complètes d'un bulletin
     */
    public function generateBulletin(int $eleveId, int $periodeId, ?int $anneeScolaireId = null): array
    {
        try {
            // Récupérer l'année scolaire active si non fournie
            if (!$anneeScolaireId) {
                $anneeActive = AnneeScolaire::where('status', true)->first();
                if (!$anneeActive) {
                    throw new \Exception("Aucune année scolaire active trouvée");
                }
                $anneeScolaireId = $anneeActive->id;
            }

            // Récupérer l'élève avec ses informations
            $eleve = Eleve::findOrFail($eleveId);

            // Récupérer l'inscription de l'élève pour cette année scolaire
            $inscription = Inscription::where('eleve_id', $eleveId)
                ->where('annee_scolaire_id', $anneeScolaireId)
                ->first();

            if (!$inscription) {
                throw new \Exception("Aucune inscription active trouvée pour cet élève");
            }

            $classe = Classe::with(['niveau', 'department'])->findOrFail($inscription->classe_id);
            $niveauId = $classe->niveau_id;

            // Calculer les moyennes par matière
            $moyennesByMatiere = $this->calculateMoyennesByMatiere($eleveId, $periodeId, $anneeScolaireId);

            // Calculer la moyenne générale
            $moyenneGenerale = $this->calculateMoyenneGenerale($eleveId, $periodeId, $anneeScolaireId);

            // Calculer le rang
            $rangData = $this->calculateRang($eleveId, $periodeId, $anneeScolaireId);

            // Récupérer la période
            $periode = \Asnec\Etablissement\App\Models\Periode::findOrFail($periodeId);
            $anneeScolaire = AnneeScolaire::findOrFail($anneeScolaireId);

            return [
                'eleve' => [
                    'id' => $eleve->id,
                    'nom' => $eleve->nom,
                    'prenom' => $eleve->prenom,
                    'code' => $eleve->code ?? $eleve->code_eleve,
                    'date_naissance' => $eleve->date_naissance,
                    'lieu_naissance' => $eleve->lieu_naissance ?? null,
                ],
                'classe' => [
                    'id' => $classe->id,
                    'libelle' => $classe->libelle,
                    'niveau' => $classe->niveau ? $classe->niveau->libelle : null,
                ],
                'periode' => [
                    'id' => $periode->id,
                    'libelle' => $periode->libelle,
                ],
                'annee_scolaire' => [
                    'id' => $anneeScolaire->id,
                    'libelle' => $anneeScolaire->libelle,
                ],
                'moyennes_par_matiere' => $moyennesByMatiere,
                'moyenne_generale' => round($moyenneGenerale, 2),
                'rang' => $rangData['rang'],
                'effectif' => $rangData['effectif'],
                'date_emission' => now()->format('Y-m-d'),
            ];
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }

    /**
     * Calculer les moyennes par matière
     */
    public function calculateMoyennesByMatiere(int $eleveId, int $periodeId, ?int $anneeScolaireId = null): array
    {
        try {
            // Récupérer l'année scolaire active si non fournie
            if (!$anneeScolaireId) {
                $departmentId = $this->getDepartmentId();
                $anneeActive = AnneeScolaire::where('department_id', $departmentId)
                    ->where('status', true)
                    ->first();
                if (!$anneeActive) {
                    throw new \Exception("Aucune année scolaire active trouvée");
                }
                $anneeScolaireId = $anneeActive->id;
            }

            // Récupérer l'inscription pour obtenir la classe et le niveau
            $inscription = Inscription::where('eleve_id', $eleveId)
                ->where('annee_scolaire_id', $anneeScolaireId)
                ->first();

            if (!$inscription) {
                return [];
            }

            $classe = Classe::findOrFail($inscription->classe_id);
            $niveauId = $classe->niveau_id;

            // Récupérer toutes les notes de l'élève pour cette période
            $notes = Note::with(['evaluation.matiere', 'evaluation.classe'])
                ->whereHas('evaluation', function ($query) use ($periodeId, $anneeScolaireId, $inscription) {
                    $query->where('periode_id', $periodeId)
                        ->where('annee_scolaire_id', $anneeScolaireId)
                        ->where('classe_id', $inscription->classe_id)
                        ->where('actif', true);
                })
                ->where('eleve_id', $eleveId)
                ->whereNull('deleted_at')
                ->get();

            // Grouper les notes par matière et séparer devoirs/compositions
            $notesByMatiere = [];
            foreach ($notes as $note) {
                if (!$note->evaluation || !$note->evaluation->matiere) {
                    continue;
                }

                $matiereId = $note->evaluation->matiere_id;
                $matiereLibelle = $note->evaluation->matiere->libelle;
                $typeEvaluation = $note->evaluation->type; // 'devoir' ou 'composition'

                if (!isset($notesByMatiere[$matiereId])) {
                    $notesByMatiere[$matiereId] = [
                        'matiere_id' => $matiereId,
                        'matiere_libelle' => $matiereLibelle,
                        'devoirs' => [],
                        'compositions' => [],
                    ];
                }

                // Normaliser la note sur 20
                if ($note->note !== null && !$note->absence) {
                    $noteNormalisee = ($note->note / $note->evaluation->note_sur) * 20;
                    
                    $noteData = [
                        'note' => $note->note,
                        'note_sur' => $note->evaluation->note_sur,
                        'note_normalisee' => $noteNormalisee,
                        'type' => $typeEvaluation,
                        'libelle' => $note->evaluation->libelle,
                        'date' => $note->evaluation->date_evaluation,
                        'absence' => $note->absence,
                        'justifiee' => $note->justifiee,
                    ];

                    // Séparer devoirs et compositions
                    if ($typeEvaluation === 'devoir') {
                        // Pour les devoirs : exclure les absences justifiées du calcul
                        // Mais on garde la note pour l'affichage
                        if (!$note->justifiee) {
                            $notesByMatiere[$matiereId]['devoirs'][] = $noteData;
                        }
                    } else if ($typeEvaluation === 'composition') {
                        // Pour les compositions : toutes les notes valides sont incluses
                        $notesByMatiere[$matiereId]['compositions'][] = $noteData;
                    }
                }
            }

            // Récupérer les coefficients des matières pour ce niveau
            $coefficients = NiveauMatiere::where('niveau_id', $niveauId)
                ->get()
                ->keyBy('matiere_id');

            // Calculer la moyenne par matière selon la formule : (moyenne_devoirs + 2×composition) ÷ 3
            $moyennes = [];
            foreach ($notesByMatiere as $matiereId => $data) {
                // Coefficient de la matière
                $coefficient = $coefficients->get($matiereId);
                $coef = $coefficient ? (float)$coefficient->coefficient : 1;

                // Calculer la somme des notes des devoirs
                $sommeDevoirs = 0;
                $nombreDevoirs = count($data['devoirs']);
                $moyenneDevoirs = 0;
                if ($nombreDevoirs > 0) {
                    $sommeDevoirs = array_sum(array_column($data['devoirs'], 'note_normalisee'));
                    $moyenneDevoirs = $sommeDevoirs / $nombreDevoirs;
                }

                // Récupérer la note de composition (une seule composition attendue)
                $noteComposition = null;
                $moyenneComposition = 0;
                $nombreCompositions = count($data['compositions']);
                if ($nombreCompositions > 0) {
                    // Prendre la première composition (ou moyenne si plusieurs)
                    $noteComposition = array_sum(array_column($data['compositions'], 'note_normalisee')) / $nombreCompositions;
                    $moyenneComposition = $noteComposition;
                }

                // Calculer la moyenne de la matière selon la formule STRICTE
                // Formule: (somme(notes_devoirs) + note_composition) / (nombre_devoirs + 1)
                $moyenneMatiere = 0;

                if ($noteComposition !== null && $nombreDevoirs > 0) {
                    // Cas standard : devoirs + composition
                    $moyenneMatiere = ($sommeDevoirs + $noteComposition) / ($nombreDevoirs + 1);
                } else if ($noteComposition !== null) {
                    // Seulement composition
                    $moyenneMatiere = $noteComposition;
                } else if ($nombreDevoirs > 0) {
                    // Seulement devoirs
                    $moyenneMatiere = $sommeDevoirs / $nombreDevoirs;
                } else {
                    continue; // Pas de notes valides pour cette matière
                }

                // Calculer les points (moyenne × coefficient)
                $points = $moyenneMatiere * $coef;

                // Calculer la moyenne de la classe pour cette matière
                $moyenneClasse = $this->calculateMoyenneClasseByMatiere($inscription->classe_id, $matiereId, $periodeId, $anneeScolaireId);

                $moyennes[] = [
                    'matiere_id' => $matiereId,
                    'matiere_libelle' => $data['matiere_libelle'],
                    'moyenne' => round($moyenneMatiere, 2),
                    'coefficient' => $coef,
                    'points' => round($points, 2),
                    'moyenne_classe' => round($moyenneClasse, 2),
                    'moyenne_devoirs' => round($moyenneDevoirs, 2),
                    'moyenne_composition' => round($moyenneComposition, 2),
                    'nombre_devoirs' => $nombreDevoirs,
                    'nombre_compositions' => $nombreCompositions,
                    'devoirs' => $data['devoirs'],
                    'compositions' => $data['compositions'],
                ];
            }

            return $moyennes;
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }

    /**
     * Calculer la moyenne générale
     */
    public function calculateMoyenneGenerale(int $eleveId, int $periodeId, ?int $anneeScolaireId = null): float
    {
        $moyennesByMatiere = $this->calculateMoyennesByMatiere($eleveId, $periodeId, $anneeScolaireId);

        if (empty($moyennesByMatiere)) {
            return 0;
        }

        $totalPoints = 0;
        $totalCoefficients = 0;

        foreach ($moyennesByMatiere as $moyenne) {
            $points = $moyenne['moyenne'] * $moyenne['coefficient'];
            $totalPoints += $points;
            $totalCoefficients += $moyenne['coefficient'];
        }

        return $totalCoefficients > 0 ? $totalPoints / $totalCoefficients : 0;
    }

    /**
     * Calculer le rang de l'élève dans sa classe
     */
    public function calculateRang(int $eleveId, int $periodeId, ?int $anneeScolaireId = null): array
    {
        try {
            // Récupérer l'année scolaire active si non fournie
            if (!$anneeScolaireId) {
                $departmentId = $this->getDepartmentId();
                $anneeActive = AnneeScolaire::where('department_id', $departmentId)
                    ->where('status', true)
                    ->first();
                if (!$anneeActive) {
                    throw new \Exception("Aucune année scolaire active trouvée");
                }
                $anneeScolaireId = $anneeActive->id;
            }

            // Récupérer l'inscription pour obtenir la classe
            $inscription = Inscription::where('eleve_id', $eleveId)
                ->where('annee_scolaire_id', $anneeScolaireId)
                ->first();

            if (!$inscription) {
                return ['rang' => 0, 'effectif' => 0];
            }

            // Récupérer tous les élèves de la classe
            $elevesClasse = Inscription::where('classe_id', $inscription->classe_id)
                ->where('annee_scolaire_id', $anneeScolaireId)
                ->pluck('eleve_id')
                ->toArray();

            $effectif = count($elevesClasse);

            if ($effectif === 0) {
                return ['rang' => 0, 'effectif' => 0];
            }

            // Calculer la moyenne générale de chaque élève
            $moyennesEleves = [];
            foreach ($elevesClasse as $eleveIdClasse) {
                $moyenne = $this->calculateMoyenneGenerale($eleveIdClasse, $periodeId, $anneeScolaireId);
                $moyennesEleves[] = [
                    'eleve_id' => $eleveIdClasse,
                    'moyenne' => $moyenne,
                ];
            }

            // Trier par moyenne décroissante
            usort($moyennesEleves, function ($a, $b) {
                return $b['moyenne'] <=> $a['moyenne'];
            });

            // Trouver le rang de l'élève
            $rang = 1;
            foreach ($moyennesEleves as $index => $eleve) {
                if ($eleve['eleve_id'] === $eleveId) {
                    $rang = $index + 1;
                    break;
                }
            }

            return [
                'rang' => $rang,
                'effectif' => $effectif,
            ];
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            return ['rang' => 0, 'effectif' => 0];
        }
    }

    /**
     * Calculer la moyenne de la classe pour une matière donnée
     * Utilise la même logique : (moyenne_devoirs + 2×composition) ÷ 3
     */
    private function calculateMoyenneClasseByMatiere(int $classeId, int $matiereId, int $periodeId, int $anneeScolaireId): float
    {
        try {
            // Récupérer tous les élèves de la classe
            $elevesClasse = Inscription::where('classe_id', $classeId)
                ->where('annee_scolaire_id', $anneeScolaireId)
                ->pluck('eleve_id')
                ->toArray();

            if (empty($elevesClasse)) {
                return 0;
            }

            // Calculer la moyenne de chaque élève pour cette matière
            $moyennesEleves = [];
            foreach ($elevesClasse as $eleveId) {
                // Récupérer toutes les notes de cet élève pour cette matière et période
                $notes = Note::with('evaluation')
                    ->whereHas('evaluation', function ($query) use ($periodeId, $anneeScolaireId, $classeId, $matiereId) {
                        $query->where('periode_id', $periodeId)
                            ->where('annee_scolaire_id', $anneeScolaireId)
                            ->where('classe_id', $classeId)
                            ->where('matiere_id', $matiereId)
                            ->where('actif', true);
                    })
                    ->where('eleve_id', $eleveId)
                    ->whereNull('deleted_at')
                    ->whereNotNull('note')
                    ->get();

                if ($notes->isEmpty()) {
                    continue;
                }

                // Séparer devoirs et compositions
                $devoirs = [];
                $compositions = [];

                foreach ($notes as $note) {
                    if (!$note->evaluation || $note->absence) {
                        continue;
                    }

                    $noteNormalisee = ($note->note / $note->evaluation->note_sur) * 20;
                    $typeEvaluation = $note->evaluation->type;

                    if ($typeEvaluation === 'devoir') {
                        // Exclure les absences justifiées pour les devoirs
                        if (!$note->justifiee) {
                            $devoirs[] = $noteNormalisee;
                        }
                    } else if ($typeEvaluation === 'composition') {
                        $compositions[] = $noteNormalisee;
                    }
                }

                // Calculer la moyenne de la matière pour cet élève selon la formule STRICTE
                // Formule: (somme(notes_devoirs) + note_composition) / (nombre_devoirs + 1)
                $sommeDevoirs = !empty($devoirs) ? array_sum($devoirs) : 0;
                $nombreDevoirs = count($devoirs);
                $noteComposition = !empty($compositions) ? array_sum($compositions) / count($compositions) : null;

                $moyenneMatiere = 0;
                if ($noteComposition !== null && $nombreDevoirs > 0) {
                    // Cas standard : devoirs + composition
                    $moyenneMatiere = ($sommeDevoirs + $noteComposition) / ($nombreDevoirs + 1);
                } else if ($noteComposition !== null) {
                    // Seulement composition
                    $moyenneMatiere = $noteComposition;
                } else if ($nombreDevoirs > 0) {
                    // Seulement devoirs
                    $moyenneMatiere = $sommeDevoirs / $nombreDevoirs;
                }

                if ($moyenneMatiere > 0) {
                    $moyennesEleves[] = $moyenneMatiere;
                }
            }

            // Calculer la moyenne de la classe
            if (empty($moyennesEleves)) {
                return 0;
            }

            return array_sum($moyennesEleves) / count($moyennesEleves);
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            return 0;
        }
    }
}

