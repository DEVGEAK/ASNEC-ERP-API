<?php

namespace Tests\Feature;

use Asnec\Raa\App\Models\PrestationTarification;
use Asnec\Referentiels\App\Models\Prestation;
use Asnec\Referentiels\App\Models\Tarification;
use Asnec\Referentiels\App\Models\VersionTarification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TarificationIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_tarification_workflow()
    {
        // 1. Créer une version de tarification
        $versionTarification = VersionTarification::create([
            'version' => '2024.1',
            'date_debut' => '2024-01-01',
            'date_fin' => '2024-12-31'
        ]);

        $this->assertDatabaseHas('version_tarifications', [
            'version' => '2024.1'
        ]);

        // 2. Créer une tarification avec la version
        $tarification = Tarification::create([
            'version_tarification_id' => $versionTarification->id,
            'price' => 5000.00
        ]);

        $this->assertDatabaseHas('tarifications', [
            'version_tarification_id' => $versionTarification->id,
            'price' => 5000.00
        ]);

        // 3. Créer une prestation
        $prestation = Prestation::factory()->create();

        // 4. Créer une prestation tarification
        $prestationTarification = PrestationTarification::create([
            'prestation_id' => $prestation->id,
            'tarification_id' => $tarification->id,
            'status' => 'active',
            'type_tarif' => 'standard'
        ]);

        $this->assertDatabaseHas('prestation_tarification', [
            'prestation_id' => $prestation->id,
            'tarification_id' => $tarification->id,
            'status' => 'active',
            'type_tarif' => 'standard'
        ]);

        // 5. Vérifier les relations
        $this->assertEquals($versionTarification->id, $tarification->version_tarification->id);
        $this->assertEquals($prestation->id, $prestationTarification->prestation->id);
        $this->assertEquals($tarification->id, $prestationTarification->tarification->id);
        $this->assertTrue($versionTarification->tarifications->contains($tarification));
    }

    public function test_tarification_with_multiple_prestations()
    {
        // Créer une version et une tarification
        $versionTarification = VersionTarification::factory()->create();
        $tarification = Tarification::factory()->create([
            'version_tarification_id' => $versionTarification->id
        ]);

        // Créer plusieurs prestations
        $prestations = Prestation::factory()->count(3)->create();

        // Associer chaque prestation à la tarification
        foreach ($prestations as $prestation) {
            PrestationTarification::create([
                'prestation_id' => $prestation->id,
                'tarification_id' => $tarification->id,
                'status' => 'active',
                'type_tarif' => 'standard'
            ]);
        }

        // Vérifier que toutes les associations ont été créées
        $prestationTarifications = PrestationTarification::where('tarification_id', $tarification->id)->get();
        $this->assertEquals(3, $prestationTarifications->count());

        // Vérifier que chaque prestation est bien associée
        foreach ($prestations as $prestation) {
            $this->assertDatabaseHas('prestation_tarification', [
                'prestation_id' => $prestation->id,
                'tarification_id' => $tarification->id
            ]);
        }
    }

    public function test_version_tarification_cascade_delete()
    {
        // Créer une version avec des tarifications
        $versionTarification = VersionTarification::factory()->create();
        $tarifications = Tarification::factory()->count(2)->create([
            'version_tarification_id' => $versionTarification->id
        ]);

        // Créer des prestation tarifications
        $prestation = Prestation::factory()->create();
        foreach ($tarifications as $tarification) {
            PrestationTarification::create([
                'prestation_id' => $prestation->id,
                'tarification_id' => $tarification->id,
                'status' => 'active',
                'type_tarif' => 'standard'
            ]);
        }

        // Supprimer la version de tarification
        $versionTarification->delete();

        // Vérifier que les tarifications ont été supprimées (cascade)
        $this->assertDatabaseMissing('tarifications', [
            'version_tarification_id' => $versionTarification->id
        ]);

        // Vérifier que les prestation tarifications ont été supprimées (cascade)
        foreach ($tarifications as $tarification) {
            $this->assertDatabaseMissing('prestation_tarification', [
                'tarification_id' => $tarification->id
            ]);
        }
    }
}
