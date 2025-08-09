<?php

namespace Tests\Feature;

use App\Models\Personne;
use Asnec\Raa\App\Models\Patient;
use Asnec\Raa\App\Models\TypePatient;
use Asnec\Raa\App\Models\InfosSanitairePatient\InformationSanitaire;
use Asnec\Referentiels\App\Models\Profession;
use Asnec\Users\App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PatientFactoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Créer des données de base nécessaires
        $this->createPrerequisites();
    }

    private function createPrerequisites(): void
    {
        // Créer un utilisateur avec agent et personne
        $user = \Modules\Users\Database\factories\UserFactory::new()->create();
        
        // Créer quelques professions
        Profession::create(['name' => 'Médecin', 'slug' => 'medecin']);
        Profession::create(['name' => 'Infirmier', 'slug' => 'infirmier']);
        Profession::create(['name' => 'Pharmacien', 'slug' => 'pharmacien']);
    }

    #[Test]
    public function it_can_create_a_single_patient()
    {
        $patient = Patient::factory()->create();

        $this->assertDatabaseHas('patients', [
            'id' => $patient->id,
            'nip' => $patient->nip,
        ]);

        $this->assertDatabaseHas('personnes', [
            'id' => $patient->personne_id,
        ]);

        $this->assertNotNull($patient->nip);
        $this->assertNotNull($patient->personne);
        $this->assertNotNull($patient->personne->nom);
        $this->assertNotNull($patient->personne->prenom);
    }

    #[Test]
    public function it_can_create_multiple_patients()
    {
        $patients = Patient::factory(5)->create();

        $this->assertCount(5, $patients);
        $this->assertDatabaseCount('patients', 5);
        $this->assertDatabaseCount('personnes', 5);
    }

    #[Test]
    public function it_can_create_urgent_patient()
    {
        $patient = Patient::factory()->urgence()->create();

        $this->assertTrue($patient->urgence);
        $this->assertNotNull($patient->urgence_circonstance);
        $this->assertNotNull($patient->urgence_date_arrivee);
    }

    #[Test]
    public function it_can_create_patient_with_specific_education_level()
    {
        $patient = Patient::factory()->universitaire()->create();

        $this->assertEquals('Universitaire', $patient->niveau_etudes);
    }

    #[Test]
    public function it_can_create_patient_with_specific_religion()
    {
        $patient = Patient::factory()->chretien()->create();

        $this->assertEquals('Christianisme', $patient->religion);
    }

    #[Test]
    public function it_can_create_patient_with_email()
    {
        $patient = Patient::factory()->avecEmail()->create();

        $this->assertNotNull($patient->email);
        $this->assertStringContainsString('@', $patient->email);
    }

    #[Test]
    public function it_can_create_patient_with_second_phone()
    {
        $patient = Patient::factory()->avecTelephone2()->create();

        $this->assertNotNull($patient->telephone2);
        $this->assertStringStartsWith('0', $patient->telephone2);
    }

    #[Test]
    public function it_can_create_personne_with_specific_age()
    {
        $personne = Personne::factory()->majeur()->create();
        
        $age = now()->diffInYears($personne->date_naissance);
        $this->assertGreaterThanOrEqual(18, $age);
    }

    #[Test]
    public function it_can_create_personne_minor()
    {
        $personne = Personne::factory()->mineur()->create();
        
        $age = now()->diffInYears($personne->date_naissance);
        $this->assertLessThan(18, $age);
    }

    #[Test]
    public function it_generates_unique_nips()
    {
        $patients = Patient::factory(10)->create();
        
        $nips = $patients->pluck('nip')->toArray();
        $uniqueNips = array_unique($nips);
        
        $this->assertCount(10, $uniqueNips);
    }

    #[Test]
    public function it_creates_associated_data_when_using_seeder()
    {
        // Simuler la création via le seeder
        $patient = Patient::factory()->create();
        
        // Créer le type patient
        TypePatient::create([
            'type' => 'standard',
            'date_debut' => now(),
            'patient_id' => $patient->id,
            'created_by' => User::first()->id,
        ]);
        
        // Créer les informations sanitaires
        InformationSanitaire::create([
            'patient_id' => $patient->id,
        ]);

        $this->assertDatabaseHas('type_patients', [
            'patient_id' => $patient->id,
            'type' => 'standard',
        ]);

        $this->assertDatabaseHas('information_sanitaires', [
            'patient_id' => $patient->id,
        ]);
    }

    #[Test]
    public function it_assigns_profession_to_patient()
    {
        $patient = Patient::factory()->create();

        $this->assertNotNull($patient->profession_id);
        $this->assertDatabaseHas('professions', [
            'id' => $patient->profession_id,
        ]);
    }

    #[Test]
    public function it_assigns_created_by_user()
    {
        $patient = Patient::factory()->create();

        $this->assertNotNull($patient->created_by);
        $this->assertDatabaseHas('users', [
            'id' => $patient->created_by,
        ]);
    }

    #[Test]
    public function it_generates_realistic_data()
    {
        $patient = Patient::factory()->create();

        // Vérifier que les données sont réalistes
        $this->assertStringStartsWith('0', $patient->telephone);
        $this->assertEquals(10, strlen($patient->telephone));
        
        if ($patient->email) {
            $this->assertStringContainsString('@', $patient->email);
        }
        
        $this->assertContains($patient->religion, [
            'Christianisme', 'Islam', 'Religions traditionnelles africaines',
            'Hindouisme', 'Bouddhisme', 'Judaïsme', 'Athéisme', 'Autre'
        ]);
        
        $this->assertContains($patient->niveau_etudes, [
            'Primaire', 'Secondaire', 'Universitaire', 'Néant'
        ]);
    }
} 