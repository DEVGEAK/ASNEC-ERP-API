<?php

namespace Tests\Feature;

use Asnec\Raa\App\Models\PrestationTarification;
use Asnec\Referentiels\App\Models\Prestation;
use Asnec\Referentiels\App\Models\Tarification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrestationTarificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_prestation_tarification()
    {
        $prestation = Prestation::factory()->create();
        $tarification = Tarification::factory()->create();
        
        $data = [
            'prestation_id' => $prestation->id,
            'tarification_id' => $tarification->id,
            'status' => 'active',
            'type_tarif' => 'standard'
        ];

        $prestationTarification = PrestationTarification::create($data);

        $this->assertDatabaseHas('prestation_tarification', $data);
        $this->assertEquals('active', $prestationTarification->status);
        $this->assertEquals('standard', $prestationTarification->type_tarif);
    }

    public function test_prestation_tarification_has_prestation_relationship()
    {
        $prestation = Prestation::factory()->create();
        $tarification = Tarification::factory()->create();
        
        $prestationTarification = PrestationTarification::factory()->create([
            'prestation_id' => $prestation->id,
            'tarification_id' => $tarification->id
        ]);

        $this->assertInstanceOf(Prestation::class, $prestationTarification->prestation);
        $this->assertEquals($prestation->id, $prestationTarification->prestation->id);
    }

    public function test_prestation_tarification_has_tarification_relationship()
    {
        $prestation = Prestation::factory()->create();
        $tarification = Tarification::factory()->create();
        
        $prestationTarification = PrestationTarification::factory()->create([
            'prestation_id' => $prestation->id,
            'tarification_id' => $tarification->id
        ]);

        $this->assertInstanceOf(Tarification::class, $prestationTarification->tarification);
        $this->assertEquals($tarification->id, $prestationTarification->tarification->id);
    }

    public function test_can_get_prestation_tarifications_by_prestation()
    {
        $prestation = Prestation::factory()->create();
        $tarifications = Tarification::factory()->count(3)->create();
        
        foreach ($tarifications as $tarification) {
            PrestationTarification::factory()->create([
                'prestation_id' => $prestation->id,
                'tarification_id' => $tarification->id
            ]);
        }

        $prestationTarifications = PrestationTarification::where('prestation_id', $prestation->id)->get();
        
        $this->assertEquals(3, $prestationTarifications->count());
        $this->assertTrue($prestationTarifications->every(function ($pt) use ($prestation) {
            return $pt->prestation_id === $prestation->id;
        }));
    }

    public function test_can_get_prestation_tarifications_by_tarification()
    {
        $tarification = Tarification::factory()->create();
        $prestations = Prestation::factory()->count(3)->create();
        
        foreach ($prestations as $prestation) {
            PrestationTarification::factory()->create([
                'prestation_id' => $prestation->id,
                'tarification_id' => $tarification->id
            ]);
        }

        $prestationTarifications = PrestationTarification::where('tarification_id', $tarification->id)->get();
        
        $this->assertEquals(3, $prestationTarifications->count());
        $this->assertTrue($prestationTarifications->every(function ($pt) use ($tarification) {
            return $pt->tarification_id === $tarification->id;
        }));
    }

    public function test_can_get_active_prestation_tarifications()
    {
        // Créer des prestation tarifications avec différents statuts
        PrestationTarification::factory()->count(3)->create(['status' => 'active']);
        PrestationTarification::factory()->count(2)->create(['status' => 'expirée']);
        PrestationTarification::factory()->count(1)->create(['status' => 'prochaine']);

        $activePrestationTarifications = PrestationTarification::where('status', 'active')->get();
        
        $this->assertEquals(3, $activePrestationTarifications->count());
        $this->assertTrue($activePrestationTarifications->every(function ($pt) {
            return $pt->status === 'active';
        }));
    }
}
