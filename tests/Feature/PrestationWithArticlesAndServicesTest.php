<?php

namespace Tests\Feature;

use Tests\TestCase;
use Asnec\Referentiels\App\Models\Prestation;
use Asnec\Referentiels\App\Models\Article;
use Asnec\Referentiels\App\Models\Service;
use Asnec\Referentiels\App\Models\CategoryBienService;
use Asnec\Referentiels\App\Models\CategoriePrestation;
use Illuminate\Foundation\Testing\RefreshDatabase;

class PrestationWithArticlesAndServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_all_prestations_with_articles_and_services()
    {
        // Créer une catégorie de prestation
        $categoriePrestation = CategoriePrestation::factory()->create();
        
        // Créer une catégorie bien/service
        $categoryBienService = CategoryBienService::factory()->create([
            'categorie_prestation_id' => $categoriePrestation->id
        ]);

        // Créer une prestation avec un article (type ARTICLE)
        $prestationArticle = Prestation::factory()->create([
            'categorie_prestation_id' => $categoriePrestation->id,
            'type' => 'ARTICLE'
        ]);

        // Créer un article associé à la prestation
        $article = Article::factory()->create([
            'prestation_id' => $prestationArticle->id,
            'categories_bien_service_id' => $categoryBienService->id
        ]);

        // Créer une prestation avec un service (type SERVICE)
        $prestationService = Prestation::factory()->create([
            'categorie_prestation_id' => $categoriePrestation->id,
            'type' => 'SERVICE'
        ]);

        // Créer un service associé à la prestation
        $service = Service::factory()->create([
            'prestation_id' => $prestationService->id,
            'categories_bien_service_id' => $categoryBienService->id
        ]);

        // Appeler l'endpoint
        $response = $this->get('/api/referentiels/prestations/with-articles-services');

        // Vérifier la réponse
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'message',
            'data' => [
                '*' => [
                    'id',
                    'code_prestation',
                    'name',
                    'type',
                    'article' => [
                        'id',
                        'code_article_sys',
                        'designation',
                        'category_bien_service'
                    ],
                    'service' => [
                        'id',
                        'code_service_sys',
                        'designation',
                        'category_bien_service'
                    ]
                ]
            ]
        ]);

        // Vérifier que les données sont correctes
        $data = $response->json('data');
        $this->assertCount(2, $data);
        
        // Vérifier la prestation avec article
        $prestationWithArticle = collect($data)->firstWhere('id', $prestationArticle->id);
        $this->assertNotNull($prestationWithArticle);
        $this->assertNotNull($prestationWithArticle['article']);
        $this->assertNull($prestationWithArticle['service']);
        
        // Vérifier la prestation avec service
        $prestationWithService = collect($data)->firstWhere('id', $prestationService->id);
        $this->assertNotNull($prestationWithService);
        $this->assertNotNull($prestationWithService['service']);
        $this->assertNull($prestationWithService['article']);
    }
}
