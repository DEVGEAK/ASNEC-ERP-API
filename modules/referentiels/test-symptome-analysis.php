#!/usr/bin/env php
<?php

/**
 * Script de test rapide pour l'API d'analyse des symptômes
 * 
 * Usage: php test-symptome-analysis.php
 * 
 * Ce script teste :
 * 1. Le binding du service dans le container
 * 2. L'exécution du service avec des données de test
 * 3. La structure de la réponse
 */

// Charger Laravel
require __DIR__ . '/../../vendor/autoload.php';
$app = require_once __DIR__ . '/../../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Asnec\Referentiels\App\Services\SymptomeAnalysisService;
use Asnec\Referentiels\App\Interfaces\SymptomeAnalysisInterface;
use Illuminate\Support\Facades\DB;

echo "\n";
echo "╔════════════════════════════════════════════════════════════════╗\n";
echo "║    TEST DU SERVICE D'ANALYSE DES SYMPTÔMES                     ║\n";
echo "╚════════════════════════════════════════════════════════════════╝\n";
echo "\n";

// Fonction helper pour afficher les résultats
function printTest($name, $success, $message = '') {
    $status = $success ? "✅ PASS" : "❌ FAIL";
    echo str_pad($name, 50, '.') . " " . $status;
    if ($message) {
        echo "\n   → " . $message;
    }
    echo "\n";
}

// Test 1 : Vérifier le binding du service
echo "TEST 1: Binding du service dans le container\n";
echo str_repeat("-", 64) . "\n";

try {
    $service = app(SymptomeAnalysisInterface::class);
    $isCorrectClass = $service instanceof SymptomeAnalysisService;
    printTest("Service binding", $isCorrectClass, 
        $isCorrectClass ? "Service correctement lié" : "Service non lié correctement");
} catch (\Exception $e) {
    printTest("Service binding", false, "Erreur: " . $e->getMessage());
    exit(1);
}

echo "\n";

// Test 2 : Vérifier la présence des tables nécessaires
echo "TEST 2: Présence des tables dans la base de données\n";
echo str_repeat("-", 64) . "\n";

$tables = [
    'assistant_consultations',
    'proposition_hypotheses',
    'proposition_hypothese_symptome',
    'pathologies',
    'symptomes',
    'protocoles',
];

$allTablesExist = true;
foreach ($tables as $table) {
    try {
        $exists = DB::getSchemaBuilder()->hasTable($table);
        printTest("Table: $table", $exists);
        if (!$exists) $allTablesExist = false;
    } catch (\Exception $e) {
        printTest("Table: $table", false, $e->getMessage());
        $allTablesExist = false;
    }
}

if (!$allTablesExist) {
    echo "\n⚠️  ATTENTION: Certaines tables sont manquantes. Exécutez les migrations.\n";
    echo "   php artisan migrate\n\n";
}

echo "\n";

// Test 3 : Vérifier la présence de données de test
echo "TEST 3: Présence de données dans les tables\n";
echo str_repeat("-", 64) . "\n";

try {
    $countSymptomes = DB::table('symptomes')->count();
    printTest("Symptômes dans la DB", $countSymptomes > 0, "$countSymptomes symptômes");
    
    $countPathologies = DB::table('pathologies')->count();
    printTest("Pathologies dans la DB", $countPathologies > 0, "$countPathologies pathologies");
    
    $countPropositions = DB::table('proposition_hypotheses')->where('actif', true)->count();
    printTest("Propositions actives", $countPropositions > 0, "$countPropositions propositions");
    
    if ($countPropositions > 0) {
        $countLiaisons = DB::table('proposition_hypothese_symptome')->count();
        printTest("Liaisons symptômes-pathologies", $countLiaisons > 0, "$countLiaisons liaisons");
    }
    
    if ($countSymptomes === 0 || $countPathologies === 0 || $countPropositions === 0) {
        echo "\n⚠️  ATTENTION: Pas assez de données pour tester l'analyse.\n";
        echo "   Créez au moins une proposition d'hypothèse avec des symptômes.\n\n";
    }
} catch (\Exception $e) {
    printTest("Vérification des données", false, $e->getMessage());
}

echo "\n";

// Test 4 : Test du service avec des données réelles
echo "TEST 4: Exécution du service d'analyse\n";
echo str_repeat("-", 64) . "\n";

try {
    // Récupérer quelques IDs de symptômes existants
    $symptomesIds = DB::table('symptomes')->limit(3)->pluck('id')->toArray();
    
    if (empty($symptomesIds)) {
        printTest("Exécution du service", false, "Aucun symptôme disponible pour le test");
    } else {
        echo "Symptômes testés: [" . implode(', ', $symptomesIds) . "]\n\n";
        
        $service = app(SymptomeAnalysisService::class);
        $resultats = $service->analyserSymptomes($symptomesIds);
        
        printTest("Service exécuté sans erreur", true, "Analyse terminée");
        printTest("Type de retour", $resultats instanceof \Illuminate\Support\Collection, 
            "Type: " . get_class($resultats));
        printTest("Nombre de résultats", true, 
            $resultats->count() . " pathologie(s) trouvée(s)");
        
        if ($resultats->count() > 0) {
            echo "\n📊 DÉTAILS DES RÉSULTATS:\n";
            echo str_repeat("-", 64) . "\n";
            
            foreach ($resultats as $index => $resultat) {
                echo "\n" . ($index + 1) . ". " . $resultat['pathologie']['nom'] . "\n";
                echo "   Score: " . number_format($resultat['score'], 2) . " / " . $resultat['score_seuil'] . "\n";
                echo "   Présomption: " . $resultat['type_presomption'] . "\n";
                echo "   Correspondance: " . $resultat['pourcentage_correspondance'] . "%\n";
                echo "   Symptômes correspondants: " . count($resultat['symptomes_correspondants']) . "\n";
                echo "   Protocole disponible: " . ($resultat['protocole'] ? "✅ Oui" : "❌ Non") . "\n";
                
                if ($resultat['protocole']) {
                    $proto = $resultat['protocole'];
                    echo "   - Médicaments: " . count($proto['medicaments']) . "\n";
                    echo "   - Examens: " . count($proto['examens']) . "\n";
                    echo "   - Soins: " . count($proto['soins']) . "\n";
                }
            }
        } else {
            echo "\nℹ️  Aucune pathologie ne correspond aux symptômes testés.\n";
            echo "   Cela peut être normal si :\n";
            echo "   - Les propositions d'hypothèses n'ont pas ces symptômes\n";
            echo "   - Le score seuil n'est pas atteint\n";
            echo "   - Un symptôme obligatoire manque\n";
        }
    }
} catch (\Exception $e) {
    printTest("Exécution du service", false, "Erreur: " . $e->getMessage());
    echo "\n📋 Stack trace:\n";
    echo $e->getTraceAsString() . "\n";
}

echo "\n";

// Test 5 : Test de la structure de la réponse
echo "TEST 5: Validation de la structure de la réponse\n";
echo str_repeat("-", 64) . "\n";

try {
    $symptomesIds = DB::table('symptomes')->limit(2)->pluck('id')->toArray();
    
    if (!empty($symptomesIds)) {
        $service = app(SymptomeAnalysisService::class);
        $resultats = $service->analyserSymptomes($symptomesIds);
        
        if ($resultats->count() > 0) {
            $premier = $resultats->first();
            
            $champsRequis = [
                'proposition_hypothese_id',
                'pathologie',
                'score',
                'score_seuil',
                'type_presomption',
                'pourcentage_correspondance',
                'symptomes_correspondants',
                'symptomes_manquants',
                'presence_obligatoire_respectee',
                'protocole',
                'statistiques',
            ];
            
            $structureValide = true;
            foreach ($champsRequis as $champ) {
                $existe = array_key_exists($champ, $premier);
                if (!$existe) {
                    $structureValide = false;
                }
                printTest("Champ: $champ", $existe);
            }
            
            printTest("Structure complète", $structureValide);
        } else {
            echo "⚠️  Pas de résultats pour valider la structure\n";
        }
    }
} catch (\Exception $e) {
    printTest("Validation structure", false, $e->getMessage());
}

echo "\n";

// Test 6 : Test de performance
echo "TEST 6: Test de performance\n";
echo str_repeat("-", 64) . "\n";

try {
    $symptomesIds = DB::table('symptomes')->limit(5)->pluck('id')->toArray();
    
    if (!empty($symptomesIds)) {
        $service = app(SymptomeAnalysisService::class);
        
        $start = microtime(true);
        $resultats = $service->analyserSymptomes($symptomesIds);
        $end = microtime(true);
        
        $duration = round(($end - $start) * 1000, 2); // en ms
        
        printTest("Temps d'exécution", $duration < 1000, "$duration ms");
        
        if ($duration > 1000) {
            echo "   ⚠️  Le temps d'exécution est élevé. Considérez :\n";
            echo "   - Vérifier les index de la base de données\n";
            echo "   - Ajouter du cache\n";
            echo "   - Optimiser les relations Eloquent\n";
        } else if ($duration < 100) {
            echo "   ⚡ Excellent ! Temps d'exécution très rapide.\n";
        }
    }
} catch (\Exception $e) {
    printTest("Test de performance", false, $e->getMessage());
}

echo "\n";

// Résumé final
echo "╔════════════════════════════════════════════════════════════════╗\n";
echo "║                       RÉSUMÉ DES TESTS                         ║\n";
echo "╚════════════════════════════════════════════════════════════════╝\n";
echo "\n";

try {
    $countPropositions = DB::table('proposition_hypotheses')->where('actif', true)->count();
    $countSymptomes = DB::table('symptomes')->count();
    $countLiaisons = DB::table('proposition_hypothese_symptome')->count();
    
    echo "📊 Statistiques de la base:\n";
    echo "   - Propositions actives: $countPropositions\n";
    echo "   - Symptômes: $countSymptomes\n";
    echo "   - Liaisons: $countLiaisons\n";
    echo "\n";
    
    if ($countPropositions > 0 && $countLiaisons > 0) {
        echo "✅ Le système est prêt à être utilisé !\n";
        echo "\n";
        echo "🚀 Testez l'API avec :\n";
        echo "   curl -X POST http://localhost/api/v1/symptomes/analyser \\\n";
        echo "     -H \"Content-Type: application/json\" \\\n";
        echo "     -H \"Authorization: Bearer YOUR_TOKEN\" \\\n";
        echo "     -d '{\"symptomes_ids\": [1, 2, 3]}'\n";
    } else {
        echo "⚠️  Configuration incomplète:\n";
        if ($countPropositions === 0) {
            echo "   - Créez des propositions d'hypothèses\n";
        }
        if ($countLiaisons === 0) {
            echo "   - Liez des symptômes aux propositions\n";
        }
        echo "\n";
        echo "📖 Consultez: modules/referentiels/SYMPTOME-ANALYSIS-API.md\n";
    }
} catch (\Exception $e) {
    echo "❌ Erreur lors du résumé: " . $e->getMessage() . "\n";
}

echo "\n";
echo "📚 Documentation disponible:\n";
echo "   - SYMPTOME-ANALYSIS-README.md (guide rapide)\n";
echo "   - SYMPTOME-ANALYSIS-API.md (documentation complète)\n";
echo "   - examples/SymptomeAnalysisExample.php (exemples de code)\n";
echo "   - SYMPTOME-ANALYSIS-TEST-PAYLOADS.json (payloads de test)\n";
echo "\n";

exit(0);

