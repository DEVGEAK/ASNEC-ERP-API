<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Asnec\Crm\App\Models\Lead;
use App\Services\MistralAIService;

echo "=== Test du chat IA pour les Leads ===\n\n";

try {
    // Test 1: Récupération des leads
    echo "Test 1: Récupération des leads...\n";
    $leads = Lead::with([
        'sourceLead',
        'secteurActivite',
        'agents.personne',
        'contacts',
        'historiques' => function($query) {
            $query->orderBy('created_at', 'desc')->limit(10);
        },
        'relances' => function($query) {
            $query->orderBy('date_prevue', 'desc')->limit(10);
        },
        'relances.objetRelance'
    ])
    ->limit(5) // Limiter à 5 pour le test
    ->get()
    ->toArray();

    echo "✓ " . count($leads) . " leads récupérés avec succès\n\n";

    if (count($leads) === 0) {
        echo "⚠ Aucun lead trouvé dans la base de données\n";
        exit(0);
    }

    // Test 2: Formatage du contexte
    echo "Test 2: Formatage du contexte des leads...\n";
    $mistralService = new MistralAIService();
    $context = $mistralService->formatLeadsContext($leads);

    echo "✓ Contexte formaté: " . strlen($context) . " caractères\n\n";

    // Afficher un aperçu du contexte
    echo "Aperçu du contexte (premiers 500 caractères):\n";
    echo substr($context, 0, 500) . "...\n\n";

    // Test 3: Vérification du prompt système
    echo "Test 3: Vérification du prompt système...\n";
    $systemPrompt = $mistralService->getLeadsSystemPrompt();
    echo "✓ Prompt système: " . strlen($systemPrompt) . " caractères\n\n";

    echo "=== Tous les tests ont réussi! ===\n";

} catch (Exception $e) {
    echo "✗ Erreur: " . $e->getMessage() . "\n";
    echo "Trace:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}
