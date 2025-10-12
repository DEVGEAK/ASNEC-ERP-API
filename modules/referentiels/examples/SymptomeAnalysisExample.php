<?php

/**
 * Exemples d'utilisation du service d'analyse des symptômes
 * 
 * Ce fichier contient des exemples pratiques pour utiliser le service
 * d'analyse des symptômes dans différents contextes.
 */

namespace Asnec\Referentiels\Examples;

use Asnec\Referentiels\App\Services\SymptomeAnalysisService;
use Illuminate\Support\Facades\Log;

class SymptomeAnalysisExample
{
    protected SymptomeAnalysisService $symptomeAnalysisService;

    public function __construct(SymptomeAnalysisService $symptomeAnalysisService)
    {
        $this->symptomeAnalysisService = $symptomeAnalysisService;
    }

    /**
     * Exemple 1 : Analyse simple de symptômes
     */
    public function exempleAnalyseSimple()
    {
        echo "=== EXEMPLE 1 : Analyse simple ===\n";

        // Patient avec fièvre, céphalées et frissons
        $symptomesIds = [1, 2, 3];

        try {
            $resultats = $this->symptomeAnalysisService->analyserSymptomes($symptomesIds);

            echo "Nombre de pathologies trouvées : " . $resultats->count() . "\n\n";

            foreach ($resultats as $index => $resultat) {
                echo "Pathologie #" . ($index + 1) . " : " . $resultat['pathologie']['nom'] . "\n";
                echo "Score : " . $resultat['score'] . " / " . $resultat['score_seuil'] . "\n";
                echo "Présomption : " . $resultat['type_presomption'] . "\n";
                echo "Correspondance : " . $resultat['pourcentage_correspondance'] . "%\n\n";
            }
        } catch (\Exception $e) {
            echo "Erreur : " . $e->getMessage() . "\n";
        }
    }

    /**
     * Exemple 2 : Affichage détaillé avec protocole
     */
    public function exempleAvecProtocole()
    {
        echo "=== EXEMPLE 2 : Analyse avec protocole détaillé ===\n";

        $symptomesIds = [1, 2, 3, 5];

        try {
            $resultats = $this->symptomeAnalysisService->analyserSymptomes($symptomesIds);

            if ($resultats->isEmpty()) {
                echo "Aucune pathologie ne correspond aux symptômes saisis.\n";
                return;
            }

            // Prendre la pathologie la plus probable
            $meilleurResultat = $resultats->first();

            echo "PATHOLOGIE PRINCIPALE : " . $meilleurResultat['pathologie']['nom'] . "\n";
            echo "Score : " . $meilleurResultat['score'] . "\n";
            echo "Présomption : " . $meilleurResultat['type_presomption'] . "\n\n";

            // Afficher les symptômes correspondants
            echo "SYMPTÔMES CORRESPONDANTS :\n";
            foreach ($meilleurResultat['symptomes_correspondants'] as $symptome) {
                echo "  - " . $symptome['nom'] . " (poids: " . $symptome['poids'] . ")\n";
                if ($symptome['commentaire']) {
                    echo "    → " . $symptome['commentaire'] . "\n";
                }
            }
            echo "\n";

            // Afficher le protocole
            if ($meilleurResultat['protocole']) {
                $protocole = $meilleurResultat['protocole'];

                echo "PROTOCOLE DE TRAITEMENT :\n\n";

                // Médicaments
                if (!empty($protocole['medicaments'])) {
                    echo "MÉDICAMENTS :\n";
                    foreach ($protocole['medicaments'] as $medicament) {
                        echo "  - " . $medicament['prestation_nom'] . "\n";
                        echo "    Posologie : " . ($medicament['posologie'] ?? 'Non spécifiée') . "\n";
                        echo "    Durée : " . ($medicament['duree_jours'] ?? 'N/A') . " jours\n";
                        echo "    Voie : " . $medicament['voie_administration'] . "\n";
                        if ($medicament['condition_prescription']) {
                            echo "    Condition : " . $medicament['condition_prescription'] . "\n";
                        }
                        echo "\n";
                    }
                }

                // Examens
                if (!empty($protocole['examens'])) {
                    echo "EXAMENS À PRESCRIRE :\n";
                    foreach ($protocole['examens'] as $examen) {
                        echo "  - " . $examen['prestation_nom'] . " [" . $examen['niveau_priorite'] . "]\n";
                        if ($examen['indication']) {
                            echo "    Indication : " . $examen['indication'] . "\n";
                        }
                        echo "\n";
                    }
                }

                // Soins
                if (!empty($protocole['soins'])) {
                    echo "SOINS À RÉALISER :\n";
                    foreach ($protocole['soins'] as $soin) {
                        echo "  - " . $soin['prestation_nom'] . "\n";
                        if ($soin['instruction_specifique']) {
                            echo "    Instructions : " . $soin['instruction_specifique'] . "\n";
                        }
                        if ($soin['frequence_par_jour']) {
                            echo "    Fréquence : " . $soin['frequence_par_jour'] . " fois/jour\n";
                        }
                        if ($soin['duree_jours']) {
                            echo "    Durée : " . $soin['duree_jours'] . " jours\n";
                        }
                        echo "\n";
                    }
                }

                // Médicaments alternatifs
                if (!empty($protocole['medicaments_alternatifs'])) {
                    echo "ALTERNATIVES MÉDICAMENTEUSES :\n";
                    foreach ($protocole['medicaments_alternatifs'] as $alternatif) {
                        echo "  - " . $alternatif['prestation_nom'] . "\n";
                    }
                    echo "\n";
                }
            }
        } catch (\Exception $e) {
            echo "Erreur : " . $e->getMessage() . "\n";
        }
    }

    /**
     * Exemple 3 : Comparaison de plusieurs pathologies
     */
    public function exempleComparaison()
    {
        echo "=== EXEMPLE 3 : Comparaison de pathologies ===\n";

        $symptomesIds = [1, 2, 3, 5, 8, 10];

        try {
            $resultats = $this->symptomeAnalysisService->analyserSymptomes($symptomesIds);

            echo "Nombre de symptômes analysés : " . count($symptomesIds) . "\n";
            echo "Pathologies trouvées : " . $resultats->count() . "\n\n";

            // Créer un tableau comparatif
            echo str_pad("PATHOLOGIE", 30) . " | ";
            echo str_pad("SCORE", 8) . " | ";
            echo str_pad("CORRESPOND.", 12) . " | ";
            echo str_pad("PRÉSOMPTION", 12) . "\n";
            echo str_repeat("-", 75) . "\n";

            foreach ($resultats as $resultat) {
                echo str_pad($resultat['pathologie']['nom'], 30) . " | ";
                echo str_pad(number_format($resultat['score'], 2), 8) . " | ";
                echo str_pad($resultat['pourcentage_correspondance'] . "%", 12) . " | ";
                echo str_pad($resultat['type_presomption'], 12) . "\n";
            }
        } catch (\Exception $e) {
            echo "Erreur : " . $e->getMessage() . "\n";
        }
    }

    /**
     * Exemple 4 : Gestion des symptômes obligatoires
     */
    public function exempleSymptomesObligatoires()
    {
        echo "=== EXEMPLE 4 : Impact des symptômes obligatoires ===\n";

        // Symptômes sans le symptôme obligatoire principal
        $symptomesIds = [2, 3]; // Manque le symptôme ID 1 (fièvre) qui est obligatoire

        try {
            $resultats = $this->symptomeAnalysisService->analyserSymptomes($symptomesIds);

            if ($resultats->isEmpty()) {
                echo "Aucune pathologie trouvée car un symptôme obligatoire est absent.\n";
            } else {
                echo "Pathologies trouvées malgré l'absence de certains symptômes :\n";
                foreach ($resultats as $resultat) {
                    echo "  - " . $resultat['pathologie']['nom'] . "\n";
                    
                    if (!empty($resultat['symptomes_manquants'])) {
                        echo "    Symptômes manquants :\n";
                        foreach ($resultat['symptomes_manquants'] as $manquant) {
                            $obligatoire = $manquant['obligatoire'] ? " (OBLIGATOIRE)" : "";
                            echo "      • " . $manquant['nom'] . $obligatoire . "\n";
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            echo "Erreur : " . $e->getMessage() . "\n";
        }
    }

    /**
     * Exemple 5 : Utilisation en contexte de consultation
     */
    public function exempleContexteConsultation()
    {
        echo "=== EXEMPLE 5 : Utilisation en consultation ===\n";

        // Simulation d'une consultation
        $patientId = 123;
        $symptomesSaisis = [
            'fievre' => true,
            'temperature' => 39.5,
            'cephalees' => true,
            'frissons' => true,
            'vomissements' => false,
        ];

        // Mapper les symptômes aux IDs (à adapter selon votre système)
        $symptomesIds = [];
        if ($symptomesSaisis['fievre']) $symptomesIds[] = 1;
        if ($symptomesSaisis['cephalees']) $symptomesIds[] = 2;
        if ($symptomesSaisis['frissons']) $symptomesIds[] = 3;
        if ($symptomesSaisis['vomissements']) $symptomesIds[] = 5;

        echo "Patient ID : " . $patientId . "\n";
        echo "Température : " . $symptomesSaisis['temperature'] . "°C\n";
        echo "Symptômes détectés : " . count($symptomesIds) . "\n\n";

        try {
            $resultats = $this->symptomeAnalysisService->analyserSymptomes($symptomesIds);

            if ($resultats->isEmpty()) {
                echo "❌ Aucun protocole automatique disponible.\n";
                echo "→ Consultation manuelle recommandée.\n";
                return;
            }

            echo "✅ " . $resultats->count() . " pathologie(s) probable(s) identifiée(s) :\n\n";

            foreach ($resultats as $index => $resultat) {
                $niveau = $this->getNiveauPresomption($resultat['score'], $resultat['score_seuil']);
                
                echo ($index + 1) . ". " . $resultat['pathologie']['nom'];
                echo " - " . $niveau . "\n";
                
                // Recommandation selon le score
                if ($resultat['score'] >= $resultat['score_seuil'] * 2) {
                    echo "   ⚠️  FORTE PROBABILITÉ - Protocole recommandé\n";
                } elseif ($resultat['score'] >= $resultat['score_seuil'] * 1.5) {
                    echo "   ℹ️  PROBABILITÉ MOYENNE - Examen complémentaire conseillé\n";
                } else {
                    echo "   ⚡ PROBABILITÉ FAIBLE - À confirmer\n";
                }
                
                // Afficher le premier examen urgent si disponible
                if (!empty($resultat['protocole']['examens'])) {
                    $examensUrgents = array_filter($resultat['protocole']['examens'], function($ex) {
                        return in_array($ex['niveau_priorite'], ['URGENT', 'TRES_URGENT']);
                    });
                    
                    if (!empty($examensUrgents)) {
                        $premierExamen = array_shift($examensUrgents);
                        echo "   🔬 Examen urgent : " . $premierExamen['prestation_nom'] . "\n";
                    }
                }
                echo "\n";
            }

            // Logger pour audit
            Log::info('Analyse symptômes en consultation', [
                'patient_id' => $patientId,
                'symptomes_count' => count($symptomesIds),
                'pathologies_trouvees' => $resultats->count(),
                'meilleur_score' => $resultats->first()['score'] ?? 0,
            ]);

        } catch (\Exception $e) {
            echo "❌ Erreur lors de l'analyse : " . $e->getMessage() . "\n";
            Log::error('Erreur analyse symptômes', [
                'patient_id' => $patientId,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Exemple 6 : Export des résultats pour affichage frontend
     */
    public function exempleExportJson()
    {
        echo "=== EXEMPLE 6 : Export JSON pour frontend ===\n";

        $symptomesIds = [1, 2, 3];

        try {
            $resultats = $this->symptomeAnalysisService->analyserSymptomes($symptomesIds);

            // Formatter pour le frontend
            $export = [
                'success' => true,
                'timestamp' => now()->toIso8601String(),
                'input' => [
                    'symptomes_ids' => $symptomesIds,
                    'nombre_symptomes' => count($symptomesIds),
                ],
                'resultats' => $resultats->map(function($resultat) {
                    return [
                        'pathologie' => $resultat['pathologie'],
                        'score' => $resultat['score'],
                        'niveau_confiance' => $this->calculerNiveauConfiance($resultat),
                        'recommandation' => $this->genererRecommandation($resultat),
                        'protocole_disponible' => !is_null($resultat['protocole']),
                        'actions_immediates' => $this->extraireActionsImmediates($resultat),
                    ];
                })->toArray(),
            ];

            echo json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        } catch (\Exception $e) {
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ], JSON_PRETTY_PRINT);
        }
    }

    /**
     * Helpers
     */

    private function getNiveauPresomption($score, $seuil): string
    {
        $ratio = $score / $seuil;
        
        if ($ratio >= 3) return "TRÈS ÉLEVÉE";
        if ($ratio >= 2) return "ÉLEVÉE";
        if ($ratio >= 1.5) return "MOYENNE";
        return "FAIBLE";
    }

    private function calculerNiveauConfiance($resultat): int
    {
        $pourcentage = $resultat['pourcentage_correspondance'];
        $ratioScore = ($resultat['score'] / $resultat['score_seuil']) * 100;
        
        return (int) min(100, ($pourcentage + $ratioScore) / 2);
    }

    private function genererRecommandation($resultat): string
    {
        if (!$resultat['presence_obligatoire_respectee']) {
            return "Diagnostic improbable - symptômes clés absents";
        }
        
        if ($resultat['score'] >= $resultat['score_seuil'] * 2) {
            return "Diagnostic fortement probable - protocole recommandé";
        }
        
        if ($resultat['score'] >= $resultat['score_seuil'] * 1.5) {
            return "Diagnostic probable - examens complémentaires conseillés";
        }
        
        return "Diagnostic possible - à confirmer par examen clinique";
    }

    private function extraireActionsImmediates($resultat): array
    {
        $actions = [];
        
        if ($resultat['protocole']) {
            // Examens urgents
            if (!empty($resultat['protocole']['examens'])) {
                foreach ($resultat['protocole']['examens'] as $examen) {
                    if (in_array($examen['niveau_priorite'], ['URGENT', 'TRES_URGENT'])) {
                        $actions[] = [
                            'type' => 'examen',
                            'priorite' => $examen['niveau_priorite'],
                            'libelle' => $examen['prestation_nom'],
                        ];
                    }
                }
            }
            
            // Médicaments avec conditions urgentes
            if (!empty($resultat['protocole']['medicaments'])) {
                foreach ($resultat['protocole']['medicaments'] as $medicament) {
                    if (stripos($medicament['condition_prescription'] ?? '', 'urgent') !== false) {
                        $actions[] = [
                            'type' => 'medicament',
                            'priorite' => 'URGENT',
                            'libelle' => $medicament['prestation_nom'],
                        ];
                    }
                }
            }
        }
        
        return $actions;
    }
}

/**
 * Point d'entrée pour exécuter les exemples
 */
if (php_sapi_name() === 'cli') {
    // Initialiser Laravel
    require_once __DIR__ . '/../../../vendor/autoload.php';
    $app = require_once __DIR__ . '/../../../bootstrap/app.php';
    $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

    // Exécuter les exemples
    $service = app(\Asnec\Referentiels\App\Services\SymptomeAnalysisService::class);
    $examples = new SymptomeAnalysisExample($service);

    echo "\n╔════════════════════════════════════════════════════════════╗\n";
    echo "║  EXEMPLES D'UTILISATION - SERVICE D'ANALYSE DES SYMPTÔMES ║\n";
    echo "╚════════════════════════════════════════════════════════════╝\n\n";

    $examples->exempleAnalyseSimple();
    echo str_repeat("=", 60) . "\n\n";

    $examples->exempleAvecProtocole();
    echo str_repeat("=", 60) . "\n\n";

    $examples->exempleComparaison();
    echo str_repeat("=", 60) . "\n\n";

    $examples->exempleSymptomesObligatoires();
    echo str_repeat("=", 60) . "\n\n";

    $examples->exempleContexteConsultation();
    echo str_repeat("=", 60) . "\n\n";

    $examples->exempleExportJson();
    echo "\n";
}

