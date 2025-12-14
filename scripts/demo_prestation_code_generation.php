<?php

/**
 * Script de démonstration pour la création d'articles et services avec génération automatique de codes prestations
 * 
 * Ce script montre comment les codes prestations sont automatiquement générés lors de la création
 * d'articles et de services dans le système ASNEC.
 */

require_once __DIR__ . '/../../vendor/autoload.php';

use Asnec\Comptabilite\App\Services\ArticleService;
use Asnec\Referentiels\App\Services\ServiceService;
use Asnec\Referentiels\App\Models\CategoryBienService;
use Asnec\Referentiels\App\Models\CategoriePrestation;

// Initialiser Laravel
$app = require_once __DIR__ . '/../../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== Démonstration de la génération automatique des codes prestations ===\n\n";

try {
    // 1. Créer une catégorie prestation
    echo "1. Création d'une catégorie prestation...\n";
    $categoriePrestation = CategoriePrestation::create([
        'name' => 'Médicaments',
        'description' => 'Catégorie pour les médicaments'
    ]);
    echo "   ✓ Catégorie prestation créée avec l'ID: {$categoriePrestation->id}\n\n";

    // 2. Créer une catégorie bien/service pour les articles
    echo "2. Création d'une catégorie bien/service pour les articles...\n";
    $categoryBienServiceArticle = CategoryBienService::create([
        'name' => 'Médicaments',
        'description' => 'Catégorie pour les médicaments',
        'categorie_prestation_id' => $categoriePrestation->id,
        'type' => 'BIEN'
    ]);
    echo "   ✓ Catégorie bien/service créée avec l'ID: {$categoryBienServiceArticle->id}\n\n";

    // 3. Créer une catégorie bien/service pour les services
    echo "3. Création d'une catégorie bien/service pour les services...\n";
    $categoryBienServiceService = CategoryBienService::create([
        'name' => 'Consultations',
        'description' => 'Catégorie pour les consultations médicales',
        'categorie_prestation_id' => $categoriePrestation->id,
        'type' => 'SERVICE'
    ]);
    echo "   ✓ Catégorie bien/service créée avec l'ID: {$categoryBienServiceService->id}\n\n";

    // 4. Créer un article
    echo "4. Création d'un article...\n";
    $articleService = new ArticleService();
    $articleData = [
        'designation' => 'Paracétamol 500mg',
        'description' => 'Antidouleur et antipyrétique',
        'designation_commerciale' => 'Doliprane',
        'categories_bien_service_id' => $categoryBienServiceArticle->id,
        'destine_vente' => true,
        'perissable' => false,
        'stock_minimum' => 50,
        'is_active' => true,
        'tag' => 'MEDICAMENT'
    ];

    $article = $articleService->createArticle($articleData);
    echo "   ✓ Article créé avec l'ID: {$article->id}\n";
    echo "   ✓ Code article système: {$article->code_article_sys}\n";
    echo "   ✓ Prestation créée avec l'ID: {$article->prestation->id}\n";
    echo "   ✓ Code prestation généré: {$article->prestation->code_prestation}\n";
    echo "   ✓ Type prestation: {$article->prestation->type}\n";
    echo "   ✓ Tag prestation: {$article->prestation->tag}\n\n";

    // 5. Créer un service
    echo "5. Création d'un service...\n";
    $serviceService = new ServiceService();
    $serviceData = [
        'designation' => 'Consultation générale',
        'description' => 'Consultation médicale générale',
        'designation_commerciale' => 'Consultation Dr. Général',
        'categories_bien_service_id' => $categoryBienServiceService->id,
        'destine_vente' => true,
        'is_free' => false,
        'is_active' => true,
        'tag' => 'CONSULTATION'
    ];

    $service = $serviceService->createService($serviceData);
    echo "   ✓ Service créé avec l'ID: {$service->id}\n";
    echo "   ✓ Code service système: {$service->code_service_sys}\n";
    echo "   ✓ Prestation créée avec l'ID: {$service->prestation->id}\n";
    echo "   ✓ Code prestation généré: {$service->prestation->code_prestation}\n";
    echo "   ✓ Type prestation: {$service->prestation->type}\n";
    echo "   ✓ Tag prestation: {$service->prestation->tag}\n\n";

    // 6. Afficher un résumé
    echo "=== Résumé ===\n";
    echo "Article créé:\n";
    echo "  - ID: {$article->id}\n";
    echo "  - Désignation: {$article->designation}\n";
    echo "  - Code article: {$article->code_article_sys}\n";
    echo "  - Code prestation: {$article->prestation->code_prestation}\n\n";

    echo "Service créé:\n";
    echo "  - ID: {$service->id}\n";
    echo "  - Désignation: {$service->designation}\n";
    echo "  - Code service: {$service->code_service_sys}\n";
    echo "  - Code prestation: {$service->prestation->code_prestation}\n\n";

    echo "✓ Tous les codes prestations ont été générés automatiquement !\n";

} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    echo "Fichier: " . $e->getFile() . "\n";
    echo "Ligne: " . $e->getLine() . "\n";
}
