<?php

namespace Tests\Unit;

use App\Models\Personne;
use Asnec\Raa\App\Models\Patient;
use Asnec\Raa\App\Models\HistoriqueCreateEdit;
use Asnec\Raa\App\Services\PatientService;
use Asnec\Referentiels\App\Models\Profession;
use Asnec\Users\App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PatientServiceHistoriqueTest extends TestCase
{
    use RefreshDatabase;

    protected PatientService $patientService;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->patientService = new PatientService();
        
        // Créer un utilisateur et une profession
        $user = \Modules\Users\Database\factories\UserFactory::new()->create();
        Profession::create(['name' => 'Médecin', 'slug' => 'medecin']);
        
        $this->actingAs($user);
    }

    #[Test]
    public function it_creates_historique_entry_when_creating_patient()
    {
        // Créer un patient via le service
        $patient = $this->patientService->createPatient(
            [
                'nom' => 'Test',
                'prenom' => 'Patient',
                'sexe' => 'M',
                'date_naissance' => '1990-01-01',
            ],
            [
                'telephone' => '0123456789',
                'profession_id' => Profession::first()->id,
            ],
            [], [], [], [], false
        );

        // Vérifier que l'historique a été créé
        $this->assertDatabaseHas('historique_create_edit', [
            'patient_id' => $patient->id,
            'action' => 'CREATION',
            'created_by' => auth()->id(),
        ]);

        // Vérifier le contenu de l'historique
        $historique = HistoriqueCreateEdit::where('patient_id', $patient->id)
            ->where('action', 'CREATION')
            ->first();

        $this->assertNotNull($historique);
        $this->assertStringContainsString('nom: Test', $historique->contenu);
        $this->assertStringContainsString('prenom: Patient', $historique->contenu);
        $this->assertStringContainsString('sexe: M', $historique->contenu);
        $this->assertStringContainsString('nip: ' . $patient->nip, $historique->contenu);
    }

    #[Test]
    public function it_creates_historique_entry_when_updating_patient()
    {
        // Créer un patient
        $patient = Patient::factory()->create();

        // Mettre à jour le patient
        $updatedPatient = $this->patientService->updatePatient(
            $patient->id,
            [
                'nom' => 'Updated',
                'prenom' => 'Patient',
                'sexe' => 'F',
                'date_naissance' => '1995-05-15',
            ],
            [
                'telephone' => '0987654321',
                'profession_id' => Profession::first()->id,
            ],
            [], [], [], [], false
        );

        // Vérifier que l'historique d'édition a été créé
        $this->assertDatabaseHas('historique_create_edit', [
            'patient_id' => $patient->id,
            'action' => 'EDITION',
            'created_by' => auth()->id(),
        ]);

        // Vérifier le contenu de l'historique
        $historique = HistoriqueCreateEdit::where('patient_id', $patient->id)
            ->where('action', 'EDITION')
            ->first();

        $this->assertNotNull($historique);
        $this->assertStringContainsString('nom: Updated', $historique->contenu);
        $this->assertStringContainsString('prenom: Patient', $historique->contenu);
    }

    #[Test]
    public function it_tracks_multiple_operations_in_historique()
    {
        // Créer un patient
        $patient = $this->patientService->createPatient(
            [
                'nom' => 'Multi',
                'prenom' => 'Test',
                'sexe' => 'M',
                'date_naissance' => '1990-01-01',
            ],
            [
                'telephone' => '0123456789',
                'profession_id' => Profession::first()->id,
            ],
            [], [], [], [], false
        );

        // Première mise à jour
        $this->patientService->updatePatient(
            $patient->id,
            [
                'nom' => 'Multi Updated',
                'prenom' => 'Test',
                'sexe' => 'M',
                'date_naissance' => '1990-01-01',
            ],
            [
                'telephone' => '0123456789',
                'profession_id' => Profession::first()->id,
            ],
            [], [], [], [], false
        );

        // Deuxième mise à jour
        $this->patientService->updatePatient(
            $patient->id,
            [
                'nom' => 'Multi Final',
                'prenom' => 'Test',
                'sexe' => 'M',
                'date_naissance' => '1990-01-01',
            ],
            [
                'telephone' => '0123456789',
                'profession_id' => Profession::first()->id,
            ],
            [], [], [], [], false
        );

        // Vérifier que nous avons 3 entrées dans l'historique
        $historiques = HistoriqueCreateEdit::where('patient_id', $patient->id)->get();
        $this->assertCount(3, $historiques);

        // Vérifier les types d'actions
        $this->assertEquals(1, $historiques->where('action', 'CREATION')->count());
        $this->assertEquals(2, $historiques->where('action', 'EDITION')->count());
    }

    #[Test]
    public function historique_contains_correct_patient_information()
    {
        $patient = $this->patientService->createPatient(
            [
                'nom' => 'Historique',
                'prenom' => 'Test',
                'sexe' => 'F',
                'date_naissance' => '1988-12-25',
            ],
            [
                'telephone' => '0555123456',
                'profession_id' => Profession::first()->id,
            ],
            [], [], [], [], false
        );

        $historique = HistoriqueCreateEdit::where('patient_id', $patient->id)
            ->where('action', 'CREATION')
            ->first();

        // Vérifier que toutes les informations importantes sont présentes
        $expectedContenu = sprintf(
            'nom: %s, prenom: %s, sexe: %s, date_naissance: %s, nip: %s',
            'Historique',
            'Test',
            'F',
            '1988-12-25',
            $patient->nip
        );

        $this->assertEquals($expectedContenu, $historique->contenu);
    }

    #[Test]
    public function historique_records_correct_user()
    {
        $patient = $this->patientService->createPatient(
            [
                'nom' => 'User',
                'prenom' => 'Test',
                'sexe' => 'M',
                'date_naissance' => '1990-01-01',
            ],
            [
                'telephone' => '0123456789',
                'profession_id' => Profession::first()->id,
            ],
            [], [], [], [], false
        );

        $historique = HistoriqueCreateEdit::where('patient_id', $patient->id)
            ->where('action', 'CREATION')
            ->first();

        $this->assertEquals(auth()->id(), $historique->created_by);
        $this->assertNotNull($historique->created_by);
    }
}