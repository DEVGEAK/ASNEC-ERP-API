<?php

namespace Tests\Feature;

use App\Models\Personne;
use Asnec\Raa\App\Models\Patient;
use Asnec\Raa\App\Models\TypePatient;
use Asnec\Raa\App\Models\HistoriqueCreateEdit;
use Asnec\Raa\App\Models\InfosSanitairePatient\InformationSanitaire;
use Asnec\Raa\App\Services\PatientService;
use Asnec\Referentiels\App\Models\Profession;
use Asnec\Users\App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PatientServiceTest extends TestCase
{
    use RefreshDatabase;

    protected PatientService $patientService;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->patientService = new PatientService();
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
        
        // Simuler l'authentification
        $this->actingAs($user);
    }

    #[Test]
    public function it_can_create_patient_with_historique_tracking()
    {
        $personneData = [
            'nom' => 'Dupont',
            'prenom' => 'Jean',
            'sexe' => 'M',
            'date_naissance' => '1990-01-01',
        ];

        $patientData = [
            'telephone' => '0123456789',
            'profession_id' => Profession::first()->id,
        ];

        $patient = $this->patientService->createPatient(
            $personneData,
            $patientData,
            [], // assuranceData
            [], // assurancePrestationData
            [], // typePatientData
            [], // patientAssuranceData
            false // isAssure
        );

        // Vérifier que le patient a été créé
        $this->assertDatabaseHas('patients', [
            'id' => $patient->id,
            'telephone' => '0123456789',
        ]);

        // Vérifier que la personne a été créée
        $this->assertDatabaseHas('personnes', [
            'nom' => 'Dupont',
            'prenom' => 'Jean',
            'sexe' => 'M',
        ]);

        // Vérifier que le type patient standard a été créé
        $this->assertDatabaseHas('type_patients', [
            'patient_id' => $patient->id,
            'type' => 'standard',
        ]);

        // Vérifier que les informations sanitaires ont été créées
        $this->assertDatabaseHas('information_sanitaires', [
            'patient_id' => $patient->id,
        ]);

        // Vérifier que l'historique de création a été enregistré
        $this->assertDatabaseHas('historique_create_edit', [
            'patient_id' => $patient->id,
            'action' => 'CREATION',
            'created_by' => auth()->id(),
        ]);

        $historique = HistoriqueCreateEdit::where('patient_id', $patient->id)
            ->where('action', 'CREATION')
            ->first();

        $this->assertStringContainsString('nom: Dupont', $historique->contenu);
        $this->assertStringContainsString('prenom: Jean', $historique->contenu);
        $this->assertStringContainsString('sexe: M', $historique->contenu);
        $this->assertStringContainsString('nip: ' . $patient->nip, $historique->contenu);
    }

    #[Test]
    public function it_can_update_patient_with_historique_tracking()
    {
        // Créer un patient d'abord
        $patient = Patient::factory()->create();

        $personneData = [
            'nom' => 'Martin',
            'prenom' => 'Pierre',
            'sexe' => 'M',
            'date_naissance' => '1985-05-15',
        ];

        $patientData = [
            'telephone' => '0987654321',
            'profession_id' => Profession::first()->id,
        ];

        $updatedPatient = $this->patientService->updatePatient(
            $patient->id,
            $personneData,
            $patientData,
            [], // assuranceData
            [], // assurancePrestationData
            [], // typePatientData
            [], // patientAssuranceData
            false // isAssure
        );

        // Vérifier que le patient a été mis à jour
        $this->assertDatabaseHas('patients', [
            'id' => $patient->id,
            'telephone' => '0987654321',
        ]);

        // Vérifier que la personne a été mise à jour
        $this->assertDatabaseHas('personnes', [
            'id' => $patient->personne_id,
            'nom' => 'Martin',
            'prenom' => 'Pierre',
        ]);

        // Vérifier que l'historique d'édition a été enregistré
        $this->assertDatabaseHas('historique_create_edit', [
            'patient_id' => $patient->id,
            'action' => 'EDITION',
            'created_by' => auth()->id(),
        ]);

        $historique = HistoriqueCreateEdit::where('patient_id', $patient->id)
            ->where('action', 'EDITION')
            ->first();

        $this->assertStringContainsString('nom: Martin', $historique->contenu);
        $this->assertStringContainsString('prenom: Pierre', $historique->contenu);
    }

    #[Test]
    public function it_can_create_urgent_patient_with_historique()
    {
        $urgentData = [
            'sexe' => 'F',
            'date_naissance' => '1995-03-10',
            'telephone' => '0555123456',
            'urgence_date_arrivee' => now(),
            'urgence_circonstance' => 'Accident de la route',
        ];

        $patient = $this->patientService->createPatientUrgence($urgentData);

        // Vérifier que le patient urgent a été créé
        $this->assertDatabaseHas('patients', [
            'id' => $patient->id,
            'urgence' => true,
            'urgence_circonstance' => 'Accident de la route',
        ]);

        // Vérifier que la personne a été créée avec un nom générique
        $this->assertDatabaseHas('personnes', [
            'id' => $patient->personne_id,
            'sexe' => 'F',
        ]);

        $personne = Personne::find($patient->personne_id);
        $this->assertStringStartsWith('PATIENT URGENT', $personne->nom);
        $this->assertStringStartsWith('PRENOM URGENT', $personne->prenom);
    }

    #[Test]
    public function it_can_create_insured_patient_with_historique()
    {
        $personneData = [
            'nom' => 'Assure',
            'prenom' => 'Marie',
            'sexe' => 'F',
            'date_naissance' => '1992-08-20',
        ];

        $patientData = [
            'telephone' => '0147258369',
            'profession_id' => Profession::first()->id,
        ];

        $typePatientData = [
            'type' => 'assure',
            'date_debut' => now(),
        ];

        $assuranceData = [
            'name' => 'Assurance Santé Plus',
            'numero_assurance' => 'ASP123456',
        ];

        $assurancePrestationData = [
            [
                'prestation_id' => 1,
                'taux_couverture' => 80,
            ]
        ];

        $patientAssuranceData = [];

        $patient = $this->patientService->createPatient(
            $personneData,
            $patientData,
            $assuranceData,
            $assurancePrestationData,
            $typePatientData,
            $patientAssuranceData,
            true // isAssure
        );

        // Vérifier que le patient assuré a été créé
        $this->assertDatabaseHas('patients', [
            'id' => $patient->id,
            'telephone' => '0147258369',
        ]);

        // Vérifier que le type patient assuré a été créé
        $this->assertDatabaseHas('type_patients', [
            'patient_id' => $patient->id,
            'type' => 'assure',
        ]);

        // Vérifier que l'historique a été enregistré
        $this->assertDatabaseHas('historique_create_edit', [
            'patient_id' => $patient->id,
            'action' => 'CREATION',
            'created_by' => auth()->id(),
        ]);
    }

    #[Test]
    public function it_can_search_patients()
    {
        // Créer quelques patients pour les tests de recherche
        $patient1 = $this->patientService->createPatient(
            ['nom' => 'Dupont', 'prenom' => 'Jean', 'sexe' => 'M', 'date_naissance' => '1990-01-01'],
            ['telephone' => '0123456789', 'profession_id' => Profession::first()->id],
            [], [], [], [], false
        );

        $patient2 = $this->patientService->createPatient(
            ['nom' => 'Martin', 'prenom' => 'Marie', 'sexe' => 'F', 'date_naissance' => '1985-05-15'],
            ['telephone' => '0987654321', 'profession_id' => Profession::first()->id],
            [], [], [], [], false
        );

        // Recherche par nom
        $results = $this->patientService->searchPatients(['nom' => 'Dupont']);
        $this->assertCount(1, $results);
        $this->assertEquals($patient1->id, $results->first()->id);

        // Recherche par téléphone
        $results = $this->patientService->searchPatients(['telephone' => '0987654321']);
        $this->assertCount(1, $results);
        $this->assertEquals($patient2->id, $results->first()->id);

        // Recherche par NIP
        $results = $this->patientService->searchPatients(['nip' => $patient1->nip]);
        $this->assertCount(1, $results);
        $this->assertEquals($patient1->id, $results->first()->id);
    }

    #[Test]
    public function it_prevents_duplicate_patient_creation()
    {
        $personneData = [
            'nom' => 'Unique',
            'prenom' => 'Patient',
            'sexe' => 'M',
            'date_naissance' => '1980-01-01',
        ];

        $patientData = [
            'telephone' => '0123456789',
            'profession_id' => Profession::first()->id,
        ];

        // Créer le premier patient
        $patient1 = $this->patientService->createPatient(
            $personneData,
            $patientData,
            [], [], [], [], false
        );

        // Essayer de créer un patient avec les mêmes informations
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Un patient similaire existe déjà.');

        $this->patientService->createPatient(
            $personneData,
            $patientData,
            [], [], [], [], false
        );
    }

    #[Test]
    public function it_can_get_todays_patients()
    {
        // Créer un patient aujourd'hui
        $today = $this->patientService->createPatient(
            ['nom' => 'Aujourd', 'prenom' => 'Hui', 'sexe' => 'M', 'date_naissance' => '1990-01-01'],
            ['telephone' => '0123456789', 'profession_id' => Profession::first()->id],
            [], [], [], [], false
        );

        // Créer un patient d'hier (simuler)
        $yesterday = Patient::factory()->create([
            'created_at' => now()->subDay(),
        ]);

        $todaysPatients = $this->patientService->showToDaysPatients();

        $this->assertCount(1, $todaysPatients);
        $this->assertEquals($today->id, $todaysPatients->first()->id);
    }

    #[Test]
    public function it_tracks_historique_for_multiple_operations()
    {
        // Créer un patient
        $patient = $this->patientService->createPatient(
            ['nom' => 'Test', 'prenom' => 'Patient', 'sexe' => 'M', 'date_naissance' => '1990-01-01'],
            ['telephone' => '0123456789', 'profession_id' => Profession::first()->id],
            [], [], [], [], false
        );

        // Mettre à jour le patient
        $this->patientService->updatePatient(
            $patient->id,
            ['nom' => 'TestUpdated', 'prenom' => 'PatientUpdated', 'sexe' => 'M', 'date_naissance' => '1990-01-01'],
            ['telephone' => '0987654321', 'profession_id' => Profession::first()->id],
            [], [], [], [], false
        );

        // Vérifier que nous avons deux entrées dans l'historique
        $historiques = HistoriqueCreateEdit::where('patient_id', $patient->id)->get();
        $this->assertCount(2, $historiques);

        $creation = $historiques->where('action', 'CREATION')->first();
        $edition = $historiques->where('action', 'EDITION')->first();

        $this->assertNotNull($creation);
        $this->assertNotNull($edition);

        $this->assertStringContainsString('nom: Test', $creation->contenu);
        $this->assertStringContainsString('nom: TestUpdated', $edition->contenu);
    }
}