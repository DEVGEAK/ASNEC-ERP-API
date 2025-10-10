<?php

namespace Asnec\Consultations\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Illuminate\Http\Request;
use Asnec\Referentiels\App\Models\PropositionHypothese;
use Asnec\Referentiels\App\Models\Protocole;
use Exception;

class AssistantConsultationController extends ApiResponse
{
    /**
     * Suggérer des hypothèses diagnostiques basées sur les symptômes sélectionnés
     */
    public function suggestHypotheses(Request $request)
    {
        try {
            $request->validate([
                'symptome_ids' => 'required|array',
                'symptome_ids.*' => 'exists:symptomes,id'
            ]);

            $symptomeIds = $request->input('symptome_ids');

            // Récupérer les propositions d'hypothèses avec score de correspondance
            $hypotheses = PropositionHypothese::with([
                'pathologie:id,name,description,gravite',
                'symptomes' => function($query) use ($symptomeIds) {
                    $query->whereIn('symptome_id', $symptomeIds);
                }
            ])
            ->whereHas('symptomes', function($query) use ($symptomeIds) {
                $query->whereIn('symptome_id', $symptomeIds);
            })
            ->get()
            ->map(function($hypothese) use ($symptomeIds) {
                $symptonesMatches = $hypothese->symptomes;
                $totalSymptomes = $hypothese->symptomes()->count();

                // Calculer le score de correspondance
                $score = 0;
                $nbObligatoiresPresents = 0;
                $nbObligatoiresTotal = $hypothese->symptomes()->where('presence_obligatoire', true)->count();

                foreach ($symptonesMatches as $symptome) {
                    $score += $symptome->pivot->poids ?? 1;
                    if ($symptome->pivot->presence_obligatoire) {
                        $nbObligatoiresPresents++;
                    }
                }

                // Pénaliser si symptômes obligatoires manquants
                $pourcentageObligatoires = $nbObligatoiresTotal > 0
                    ? ($nbObligatoiresPresents / $nbObligatoiresTotal) * 100
                    : 100;

                // Score final = score brut * pourcentage obligatoires / 100
                $scoreFinal = ($score * $pourcentageObligatoires) / 100;

                return [
                    'id' => $hypothese->id,
                    'pathologie_id' => $hypothese->pathologie_id,
                    'pathologie' => $hypothese->pathologie,
                    'score' => round($scoreFinal, 2),
                    'score_brut' => round($score, 2),
                    'pourcentage_obligatoires' => round($pourcentageObligatoires, 2),
                    'nb_symptomes_matches' => count($symptonesMatches),
                    'nb_symptomes_total' => $totalSymptomes,
                    'symptomes_matches' => $symptonesMatches->map(function($s) {
                        return [
                            'id' => $s->id,
                            'name' => $s->name,
                            'poids' => $s->pivot->poids,
                            'obligatoire' => $s->pivot->presence_obligatoire
                        ];
                    }),
                    'type_presomption' => $hypothese->type_presomption,
                    'confiance' => $this->calculateConfidence($pourcentageObligatoires, count($symptonesMatches), $totalSymptomes)
                ];
            })
            ->sortByDesc('score')
            ->values();

            // Filtrage intelligent : maximum 5 hypothèses de qualité
            // Priorité : TRES_ELEVEE > ELEVEE > MOYENNE > FAIBLE
            $withoutFaible = $hypotheses->filter(function($h) {
                return $h['confiance'] !== 'FAIBLE';
            });

            if ($withoutFaible->count() >= 5) {
                // Si on a au moins 5 hypothèses de qualité, prendre les 5 meilleures
                $hypotheses = $withoutFaible->take(5);
            } elseif ($withoutFaible->count() > 0) {
                // Sinon prendre toutes les hypothèses non-FAIBLE disponibles
                $hypotheses = $withoutFaible;
            } else {
                // Si toutes sont FAIBLE, prendre les 5 meilleures quand même
                $hypotheses = $hypotheses->take(5);
            }

            return $this->sendSuccessResponse("Hypothèses suggérées", $hypotheses);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Suggérer des protocoles basés sur une pathologie
     */
    public function suggestProtocoles(Request $request)
    {
        try {
            $request->validate([
                'pathologie_id' => 'required|exists:pathologies,id'
            ]);

            $pathologieId = $request->input('pathologie_id');

            $protocoles = Protocole::with([
                'source:id,nom,code',
                'version:id,nom,code',
                'pathologie:id,name',
                'prescriptions.prestation:id,name,type,tag',
                'medicamentsAlternatifs:id,name'
            ])
            ->where('pathologie_id', $pathologieId)
            ->where('actif', true)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function($protocole) {
                return [
                    'id' => $protocole->id,
                    'nom' => $protocole->nom,
                    'source' => $protocole->source,
                    'version' => $protocole->version,
                    'pathologie' => $protocole->pathologie,
                    'nb_prescriptions' => $protocole->prescriptions->count(),
                    'prescriptions' => $protocole->prescriptions->map(function($p) {
                        return [
                            'prestation_id' => $p->prestation_id,
                            'prestation' => $p->prestation,
                            'posologie' => $p->posologie,
                            'duree_jours' => $p->duree_jours,
                            'voie_administration' => $p->voie_administration,
                            'condition_prescription' => $p->condition_prescription
                        ];
                    }),
                    'medicaments_alternatifs' => $protocole->medicamentsAlternatifs
                ];
            });

            return $this->sendSuccessResponse("Protocoles suggérés", $protocoles);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Calculer l'IMC et fournir une interprétation
     */
    public function calculateIMC(Request $request)
    {
        try {
            $request->validate([
                'poids' => 'required|numeric|min:1',
                'taille' => 'required|numeric|min:1',
                'age' => 'nullable|integer|min:0',
                'sexe' => 'nullable|in:M,F'
            ]);

            $poids = $request->input('poids'); // en kg
            $taille = $request->input('taille'); // en cm
            $age = $request->input('age');
            $sexe = $request->input('sexe');

            // Convertir taille en mètres
            $tailleM = $taille / 100;

            // Calculer IMC
            $imc = $poids / ($tailleM * $tailleM);

            // Interpréter l'IMC
            $interpretation = $this->interpretIMC($imc, $age);

            // Calculer poids idéal (formule de Lorentz)
            $poidsIdeal = $this->calculatePoidsIdeal($taille, $sexe);

            // Calculer métabolisme de base (formule de Harris-Benedict)
            $metabolismeBase = $this->calculateMetabolismeBase($poids, $taille, $age, $sexe);

            return $this->sendSuccessResponse("Calcul IMC effectué", [
                'imc' => round($imc, 2),
                'categorie' => $interpretation['categorie'],
                'interpretation' => $interpretation['message'],
                'couleur' => $interpretation['couleur'],
                'risque_sante' => $interpretation['risque'],
                'poids_ideal' => round($poidsIdeal, 1),
                'difference_poids' => round($poids - $poidsIdeal, 1),
                'metabolisme_base' => round($metabolismeBase, 0),
                'recommandations' => $interpretation['recommandations']
            ]);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Interpréter l'IMC
     */
    private function interpretIMC(float $imc, ?int $age): array
    {
        if ($imc < 16) {
            return [
                'categorie' => 'Dénutrition sévère',
                'message' => 'IMC très faible - Consultation nutritionnelle urgente recommandée',
                'couleur' => 'red',
                'risque' => 'Très élevé',
                'recommandations' => [
                    'Consultation nutritionniste urgente',
                    'Bilan sanguin complet',
                    'Suivi médical rapproché'
                ]
            ];
        } elseif ($imc < 18.5) {
            return [
                'categorie' => 'Maigreur',
                'message' => 'IMC en dessous de la normale - Surveillance recommandée',
                'couleur' => 'orange',
                'risque' => 'Élevé',
                'recommandations' => [
                    'Augmenter l\'apport calorique',
                    'Consultation nutritionniste',
                    'Activité physique modérée'
                ]
            ];
        } elseif ($imc < 25) {
            return [
                'categorie' => 'Corpulence normale',
                'message' => 'IMC dans la normale - Maintenir les bonnes habitudes',
                'couleur' => 'green',
                'risque' => 'Faible',
                'recommandations' => [
                    'Maintenir une alimentation équilibrée',
                    'Activité physique régulière (30min/jour)',
                    'Hydratation suffisante'
                ]
            ];
        } elseif ($imc < 30) {
            return [
                'categorie' => 'Surpoids',
                'message' => 'IMC légèrement élevé - Adoption de mesures préventives recommandée',
                'couleur' => 'yellow',
                'risque' => 'Modéré',
                'recommandations' => [
                    'Réduire les apports caloriques',
                    'Augmenter l\'activité physique',
                    'Consultation diététique si besoin'
                ]
            ];
        } elseif ($imc < 35) {
            return [
                'categorie' => 'Obésité modérée',
                'message' => 'IMC élevé - Prise en charge médicale recommandée',
                'couleur' => 'orange',
                'risque' => 'Élevé',
                'recommandations' => [
                    'Consultation médicale obligatoire',
                    'Programme de perte de poids supervisé',
                    'Bilan métabolique complet'
                ]
            ];
        } else {
            return [
                'categorie' => 'Obésité sévère',
                'message' => 'IMC très élevé - Prise en charge médicale urgente nécessaire',
                'couleur' => 'red',
                'risque' => 'Très élevé',
                'recommandations' => [
                    'Consultation spécialisée urgente',
                    'Bilan complet (cardiovasculaire, métabolique)',
                    'Programme thérapeutique multidisciplinaire'
                ]
            ];
        }
    }

    /**
     * Calculer le poids idéal (formule de Lorentz)
     */
    private function calculatePoidsIdeal(float $taille, ?string $sexe): float
    {
        if ($sexe === 'M') {
            return $taille - 100 - (($taille - 150) / 4);
        } elseif ($sexe === 'F') {
            return $taille - 100 - (($taille - 150) / 2.5);
        } else {
            // Moyenne si sexe non spécifié
            return $taille - 100 - (($taille - 150) / 3.25);
        }
    }

    /**
     * Calculer le métabolisme de base (formule de Harris-Benedict révisée)
     */
    private function calculateMetabolismeBase(float $poids, float $taille, ?int $age, ?string $sexe): float
    {
        $age = $age ?? 30; // Âge par défaut

        if ($sexe === 'M') {
            return 13.707 * $poids + 492.3 * ($taille / 100) - 6.673 * $age + 77.607;
        } elseif ($sexe === 'F') {
            return 9.740 * $poids + 172.9 * ($taille / 100) - 4.737 * $age + 667.051;
        } else {
            // Moyenne
            return 11.7235 * $poids + 332.6 * ($taille / 100) - 5.705 * $age + 372.329;
        }
    }

    /**
     * Calculer le niveau de confiance de l'hypothèse
     */
    private function calculateConfidence(float $pourcentageObligatoires, int $nbMatches, int $totalSymptomes): string
    {
        if ($pourcentageObligatoires === 100 && $nbMatches >= $totalSymptomes * 0.8) {
            return 'TRES_ELEVEE';
        } elseif ($pourcentageObligatoires >= 80 && $nbMatches >= $totalSymptomes * 0.6) {
            return 'ELEVEE';
        } elseif ($pourcentageObligatoires >= 60 && $nbMatches >= $totalSymptomes * 0.4) {
            return 'MOYENNE';
        } else {
            return 'FAIBLE';
        }
    }
}
