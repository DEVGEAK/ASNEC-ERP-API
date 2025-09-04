<?php

namespace Tests\Feature;

use Asnec\Referentiels\App\Services\ArticleService;
use Asnec\Referentiels\App\Services\ServiceService;
use Asnec\Referentiels\App\Models\CategoryBienService;
use Asnec\Referentiels\App\Models\CategoriePrestation;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ArticleAndServiceCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_article_creation_generates_prestation_code()
    {
        // Créer les données nécessaires
        $categoriePrestation = CategoriePrestation::create([
            'name' => 'Test Category',
            'description' => 'Test Description'
        ]);

        $categoryBienService = CategoryBienService::create([
            'name' => 'Test Category',
            'description' => 'Test Description',
            'categorie_prestation_id' => $categoriePrestation->id,
            'type' => 'BIEN'
        ]);

        $articleService = new ArticleService();
        
        $articleData = [
            'designation' => 'Test Article',
            'description' => 'Test Description',
            'categories_bien_service_id' => $categoryBienService->id,
            'destine_vente' => true,
            'perissable' => false,
            'stock_minimum' => 10,
            'is_active' => true,
        ];

        $article = $articleService->createArticle($articleData);

        // Vérifier que l'article a été créé avec une prestation
        $this->assertNotNull($article->prestation);
        $this->assertNotNull($article->prestation->code_prestation);
        $this->assertStringStartsWith('PREST', $article->prestation->code_prestation);
        $this->assertEquals('ARTICLE', $article->prestation->type);
        $this->assertEquals('ARTICLE', $article->prestation->tag);
    }

    public function test_service_creation_generates_prestation_code()
    {
        // Créer les données nécessaires
        $categoriePrestation = CategoriePrestation::create([
            'name' => 'Test Category',
            'description' => 'Test Description'
        ]);

        $categoryBienService = CategoryBienService::create([
            'name' => 'Test Category',
            'description' => 'Test Description',
            'categorie_prestation_id' => $categoriePrestation->id,
            'type' => 'SERVICE'
        ]);

        $serviceService = new ServiceService();
        
        $serviceData = [
            'designation' => 'Test Service',
            'description' => 'Test Description',
            'categories_bien_service_id' => $categoryBienService->id,
            'destine_vente' => false,
            'is_free' => true,
            'is_active' => true,
        ];

        $service = $serviceService->createService($serviceData);

        // Vérifier que le service a été créé avec une prestation
        $this->assertNotNull($service->prestation);
        $this->assertNotNull($service->prestation->code_prestation);
        $this->assertStringStartsWith('PREST', $service->prestation->code_prestation);
        $this->assertEquals('SERVICE', $service->prestation->type);
        $this->assertEquals('PRESTATION', $service->prestation->tag);
    }
}
