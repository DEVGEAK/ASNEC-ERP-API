<?php

/**
 * Exemple d'utilisation du PatientService avec historique_create_edit
 * 
 * Ce fichier montre comment utiliser le PatientService pour créer des patients
 * et comment l'historique des créations/éditions est automatiquement tracé.
 */

namespace Examples;

use Asnec\Raa\App\Services\PatientService;
use Asnec\Raa\App\Models\HistoriqueCreateEdit;

class PatientServiceUsageExample
{
    private PatientService $patientService;

    public function __construct()
    {
        $this->patientService = new PatientService();
    }

    /**
     * Exemple 1: Créer un patient standard avec historique automatique
     */
    public function createStandardPatient()
    {
        $personneData = [
            'nom' => 'Doe',
            'prenom' => 'John',
            'sexe' => 'M',
            'date_naissance' => '1990-01-15',
        ];

        $patientData = [
            'telephone' => '0123456789',
            'profession_id' => 1, // ID d'une profession existante
            'email' => 'john.doe@example.com',
            'adresse' => '123 Rue de la Santé',
            'religion' => 'Christianisme',
            'niveau_etudes' => 'Universitaire',
        ];

        // Créer le patient (isAssure = false pour un patient standard)
        $patient = $this->patientService->createPatient(
            $personneData,
            $patientData,
            [], // assuranceData (vide pour patient standard)
            [], // assurancePrestationData (vide pour patient standard)
            [], // typePatientData (vide pour patient standard)
            [], // patientAssuranceData (vide pour patient standard)
            false // isAssure = false
        );

        // L'historique est automatiquement créé
        echo "Patient créé avec NIP: " . $patient->nip . "\n";
        echo "Historique de création enregistré automatiquement\n";
        
        return $patient;
    }

    /**
     * Exemple 2: Créer un patient assuré avec historique automatique
     */
    public function createInsuredPatient()
    {
        $personneData = [
            'nom' => 'Martin',
            'prenom' => 'Marie',
            'sexe' => 'F',
            'date_naissance' => '1985-03-22',
        ];

        $patientData = [
            'telephone' => '0987654321',
            'profession_id' => 2,
            'email' => 'marie.martin@example.com',
        ];

        $typePatientData = [
            'type' => 'assure',
            'date_debut' => now(),
        ];

        $assuranceData = [
            'name' => 'Assurance Santé Plus',
            'numero_assurance' => 'ASP123456',
            'taux' => 80.0,
        ];

        $assurancePrestationData = [
            [
                'prestation_id' => 1,
                'taux_couverture' => 80,
            ],
            [
                'prestation_id' => 2,
                'taux_couverture' => 90,
            ]
        ];

        // Créer le patient assuré
        $patient = $this->patientService->createPatient(
            $personneData,
            $patientData,
            $assuranceData,
            $assurancePrestationData,
            $typePatientData,
            [], // patientAssuranceData
            true // isAssure = true
        );

        echo "Patient assuré créé avec NIP: " . $patient->nip . "\n";
        echo "Historique de création enregistré automatiquement\n";
        
        return $patient;
    }

    /**
     * Exemple 3: Créer un patient d'urgence avec historique
     */
    public function createUrgentPatient()
    {
        $urgentData = [
            'sexe' => 'F',
            'date_naissance' => '1995-07-10',
            'telephone' => '0555123456',
            'urgence_date_arrivee' => now(),
            'urgence_circonstance' => 'Accident de voiture - Blessures multiples',
        ];

        // Créer le patient d'urgence
        $patient = $this->patientService->createPatientUrgence($urgentData);

        echo "Patient d'urgence créé avec NIP: " . $patient->nip . "\n";
        echo "Nom généré: " . $patient->personne->nom . "\n";
        echo "Historique de création enregistré automatiquement\n";
        
        return $patient;
    }

    /**
     * Exemple 4: Mettre à jour un patient existant avec historique
     */
    public function updatePatientWithHistorique($patientId)
    {
        $newPersonneData = [
            'nom' => 'Doe-Smith',
            'prenom' => 'John',
            'sexe' => 'M',
            'date_naissance' => '1990-01-15',
        ];

        $newPatientData = [
            'telephone' => '0111222333',
            'profession_id' => 3,
            'email' => 'john.doe.smith@example.com',
            'adresse' => '456 Avenue de la Santé',
        ];

        // Mettre à jour le patient
        $updatedPatient = $this->patientService->updatePatient(
            $patientId,
            $newPersonneData,
            $newPatientData,
            [], [], [], [], false
        );

        echo "Patient mis à jour avec succès\n";
        echo "Historique d'édition enregistré automatiquement\n";
        
        return $updatedPatient;
    }

    /**
     * Exemple 5: Consulter l'historique d'un patient
     */
    public function consultHistoriquePatient($patientId)
    {
        // Récupérer l'historique du patient
        $historiques = HistoriqueCreateEdit::where('patient_id', $patientId)
            ->with('created_by')
            ->orderBy('created_at', 'desc')
            ->get();

        echo "Historique du patient ID: $patientId\n";
        echo "Nombre d'entrées: " . $historiques->count() . "\n\n";

        foreach ($historiques as $historique) {
            echo "Action: " . $historique->action . "\n";
            echo "Date: " . $historique->created_at->format('d/m/Y H:i:s') . "\n";
            echo "Utilisateur: " . $historique->created_by->name . "\n";
            echo "Contenu: " . $historique->contenu . "\n";
            echo "---\n";
        }

        return $historiques;
    }

    /**
     * Exemple 6: Rechercher des patients
     */
    public function searchPatients()
    {
        // Recherche par nom
        $patientsByName = $this->patientService->searchPatients(['nom' => 'Doe']);
        echo "Patients trouvés par nom 'Doe': " . $patientsByName->count() . "\n";

        // Recherche par téléphone
        $patientsByPhone = $this->patientService->searchPatients(['telephone' => '0123456789']);
        echo "Patients trouvés par téléphone '0123456789': " . $patientsByPhone->count() . "\n";

        // Recherche par date de naissance
        $patientsByBirthDate = $this->patientService->searchPatients(['date_naissance' => '1990-01-15']);
        echo "Patients trouvés par date de naissance '1990-01-15': " . $patientsByBirthDate->count() . "\n";

        return [
            'by_name' => $patientsByName,
            'by_phone' => $patientsByPhone,
            'by_birth_date' => $patientsByBirthDate,
        ];
    }

    /**
     * Exemple 7: Obtenir les patients créés aujourd'hui
     */
    public function getTodaysPatients()
    {
        $todaysPatients = $this->patientService->showToDaysPatients();
        echo "Patients créés aujourd'hui: " . $todaysPatients->count() . "\n";

        foreach ($todaysPatients as $patient) {
            echo "- " . $patient->personne->nom . " " . $patient->personne->prenom . " (NIP: " . $patient->nip . ")\n";
        }

        return $todaysPatients;
    }

    /**
     * Exemple complet d'utilisation
     */
    public function exempleComplet()
    {
        echo "=== Exemple d'utilisation du PatientService avec historique ===\n\n";

        // 1. Créer un patient standard
        echo "1. Création d'un patient standard:\n";
        $patient1 = $this->createStandardPatient();
        echo "\n";

        // 2. Créer un patient assuré
        echo "2. Création d'un patient assuré:\n";
        $patient2 = $this->createInsuredPatient();
        echo "\n";

        // 3. Créer un patient d'urgence
        echo "3. Création d'un patient d'urgence:\n";
        $patient3 = $this->createUrgentPatient();
        echo "\n";

        // 4. Mettre à jour le premier patient
        echo "4. Mise à jour du premier patient:\n";
        $this->updatePatientWithHistorique($patient1->id);
        echo "\n";

        // 5. Consulter l'historique du premier patient
        echo "5. Historique du premier patient:\n";
        $this->consultHistoriquePatient($patient1->id);
        echo "\n";

        // 6. Rechercher des patients
        echo "6. Recherche de patients:\n";
        $this->searchPatients();
        echo "\n";

        // 7. Patients du jour
        echo "7. Patients créés aujourd'hui:\n";
        $this->getTodaysPatients();

        echo "\n=== Fin de l'exemple ===\n";
    }
}

/**
 * Utilisation dans un contrôleur ou une commande Artisan
 */
class PatientController
{
    private PatientService $patientService;

    public function __construct(PatientService $patientService)
    {
        $this->patientService = $patientService;
    }

    /**
     * Créer un patient via une requête HTTP
     */
    public function store(\Illuminate\Http\Request $request)
    {
        try {
            $patient = $this->patientService->createPatient(
                $request->input('personne'),
                $request->input('patient'),
                $request->input('assurance', []),
                $request->input('assurance_prestations', []),
                $request->input('type_patient', []),
                $request->input('patient_assurance', []),
                $request->input('is_assure', false)
            );

            // L'historique est automatiquement créé
            return response()->json([
                'message' => 'Patient créé avec succès',
                'patient' => $patient,
                'historique_created' => true
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erreur lors de la création du patient',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Mettre à jour un patient via une requête HTTP
     */
    public function update(\Illuminate\Http\Request $request, $id)
    {
        try {
            $patient = $this->patientService->updatePatient(
                $id,
                $request->input('personne'),
                $request->input('patient'),
                $request->input('assurance', []),
                $request->input('assurance_prestations', []),
                $request->input('type_patient', []),
                $request->input('patient_assurance', []),
                $request->input('is_assure', false)
            );

            // L'historique est automatiquement créé
            return response()->json([
                'message' => 'Patient mis à jour avec succès',
                'patient' => $patient,
                'historique_updated' => true
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erreur lors de la mise à jour du patient',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Consulter l'historique d'un patient
     */
    public function historique($id)
    {
        $historiques = HistoriqueCreateEdit::where('patient_id', $id)
            ->with('created_by')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'patient_id' => $id,
            'historique' => $historiques
        ]);
    }
}