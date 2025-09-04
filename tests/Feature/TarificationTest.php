<?php

namespace Tests\Feature;

use Asnec\Referentiels\App\Models\Tarification;
use Asnec\Referentiels\App\Models\VersionTarification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TarificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_version_tarification()
    {
        $data = [
            'version' => '2024.1',
            'date_debut' => '2024-01-01',
            'date_fin' => '2024-12-31'
        ];

        $versionTarification = VersionTarification::create($data);

        $this->assertDatabaseHas('version_tarifications', $data);
        $this->assertEquals('2024.1', $versionTarification->version);
    }

    public function test_can_create_tarification_with_version()
    {
        $versionTarification = VersionTarification::factory()->create();
        
        $data = [
            'version_tarification_id' => $versionTarification->id,
            'price' => 5000.00
        ];

        $tarification = Tarification::create($data);

        $this->assertDatabaseHas('tarifications', $data);
        $this->assertEquals(5000.00, $tarification->price);
        $this->assertEquals($versionTarification->id, $tarification->version_tarification_id);
    }

    public function test_tarification_has_version_tarification_relationship()
    {
        $versionTarification = VersionTarification::factory()->create();
        $tarification = Tarification::factory()->create([
            'version_tarification_id' => $versionTarification->id
        ]);

        $this->assertInstanceOf(VersionTarification::class, $tarification->version_tarification);
        $this->assertEquals($versionTarification->id, $tarification->version_tarification->id);
    }

    public function test_version_tarification_has_tarifications_relationship()
    {
        $versionTarification = VersionTarification::factory()->create();
        $tarification = Tarification::factory()->create([
            'version_tarification_id' => $versionTarification->id
        ]);

        $this->assertTrue($versionTarification->tarifications->contains($tarification));
    }
}
