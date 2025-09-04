<?php

namespace Tests\Unit;

use Asnec\Referentiels\App\Models\Prestation;
use Asnec\Referentiels\App\Models\CategoryBienService;
use Asnec\Referentiels\App\Models\CategoriePrestation;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class PrestationCodeGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_prestation_code_is_generated_automatically()
    {
        // Créer une catégorie prestation
        $categoriePrestation = CategoriePrestation::create([
            'name' => 'Test Category',
            'description' => 'Test Description'
        ]);

        // Créer une prestation
        $prestation = Prestation::create([
            'name' => 'Test Prestation',
            'type' => 'SERVICE',
            'tag' => 'PRESTATION',
            'categorie_prestation_id' => $categoriePrestation->id,
            'is_active' => true,
            'destine_vente' => false,
            'acompte_autorise' => true,
        ]);

        // Vérifier que le code a été généré
        $this->assertNotNull($prestation->code_prestation);
        $this->assertStringStartsWith('PREST', $prestation->code_prestation);
        $this->assertEquals('PREST000001', $prestation->code_prestation);
    }

    public function test_prestation_codes_are_sequential()
    {
        // Créer une catégorie prestation
        $categoriePrestation = CategoriePrestation::create([
            'name' => 'Test Category',
            'description' => 'Test Description'
        ]);

        // Créer plusieurs prestations
        $prestation1 = Prestation::create([
            'name' => 'Test Prestation 1',
            'type' => 'SERVICE',
            'tag' => 'PRESTATION',
            'categorie_prestation_id' => $categoriePrestation->id,
        ]);

        $prestation2 = Prestation::create([
            'name' => 'Test Prestation 2',
            'type' => 'ARTICLE',
            'tag' => 'ARTICLE',
            'categorie_prestation_id' => $categoriePrestation->id,
        ]);

        // Vérifier que les codes sont séquentiels
        $this->assertEquals('PREST000001', $prestation1->code_prestation);
        $this->assertEquals('PREST000002', $prestation2->code_prestation);
    }
}
