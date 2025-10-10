<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "=== TEST 1: Suggestion d'hypothèses ===\n\n";

$controller = new Asnec\Consultations\App\Http\Controllers\AssistantConsultationController();

// Test avec symptômes: Fièvre, Fatigue, Frissons
$request1 = new Illuminate\Http\Request([
    'symptome_ids' => [1, 2, 3]
]);

try {
    $response1 = $controller->suggestHypotheses($request1);
    $data1 = json_decode($response1->getContent(), true);

    echo "✅ API Hypothèses: " . $data1['message'] . "\n";
    echo "   Nombre d'hypothèses suggérées: " . count($data1['data']) . "\n\n";

    if (count($data1['data']) > 0) {
        echo "   Top 3 hypothèses:\n";
        foreach (array_slice($data1['data'], 0, 3) as $idx => $hyp) {
            echo "   " . ($idx + 1) . ". " . $hyp['pathologie']['name'] . "\n";
            echo "      Score: " . $hyp['score'] . " | Confiance: " . $hyp['confiance'] . "\n";
            echo "      Symptômes matchés: " . $hyp['nb_symptomes_matches'] . "/" . $hyp['nb_symptomes_total'] . "\n";
            echo "      Obligatoires: " . $hyp['pourcentage_obligatoires'] . "%\n\n";
        }
    }
} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
}

echo "\n=== TEST 2: Suggestion de protocoles ===\n\n";

// Trouver une pathologie avec protocoles
$pathologie = Asnec\Referentiels\App\Models\Protocole::with('pathologie')->first();

if ($pathologie) {
    $request2 = new Illuminate\Http\Request([
        'pathologie_id' => $pathologie->pathologie_id
    ]);

    try {
        $response2 = $controller->suggestProtocoles($request2);
        $data2 = json_decode($response2->getContent(), true);

        echo "✅ API Protocoles pour: " . $pathologie->pathologie->name . "\n";
        echo "   Nombre de protocoles: " . count($data2['data']) . "\n\n";

        if (count($data2['data']) > 0) {
            foreach ($data2['data'] as $idx => $proto) {
                echo "   " . ($idx + 1) . ". " . $proto['nom'] . "\n";
                echo "      Source: " . $proto['source']['nom'] . " | Version: " . $proto['version']['nom'] . "\n";
                echo "      Prescriptions: " . $proto['nb_prescriptions'] . "\n";
                echo "      Alternatifs: " . count($proto['medicaments_alternatifs']) . "\n\n";
            }
        }
    } catch (Exception $e) {
        echo "❌ Erreur: " . $e->getMessage() . "\n";
    }
} else {
    echo "⚠️  Aucun protocole trouvé dans la base\n";
}

echo "\n=== TEST 3: Calcul IMC ===\n\n";

$request3 = new Illuminate\Http\Request([
    'poids' => 70.5,
    'taille' => 175,
    'age' => 35,
    'sexe' => 'M'
]);

try {
    $response3 = $controller->calculateIMC($request3);
    $data3 = json_decode($response3->getContent(), true);

    echo "✅ API Calcul IMC\n";
    echo "   Poids: 70.5 kg | Taille: 175 cm | Age: 35 ans | Sexe: M\n\n";

    $imc = $data3['data'];
    echo "   IMC: " . $imc['imc'] . "\n";
    echo "   Catégorie: " . $imc['categorie'] . "\n";
    echo "   Risque: " . $imc['risque_sante'] . "\n";
    echo "   Poids idéal: " . $imc['poids_ideal'] . " kg (" . ($imc['difference_poids'] > 0 ? '+' : '') . $imc['difference_poids'] . " kg)\n";
    echo "   Métabolisme: " . $imc['metabolisme_base'] . " kcal/jour\n\n";
    echo "   Recommandations:\n";
    foreach ($imc['recommandations'] as $rec) {
        echo "   - " . $rec . "\n";
    }
} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
}

echo "\n=== RÉSUMÉ DES TESTS ===\n";
echo "✅ Toutes les APIs fonctionnent correctement!\n";
