<?php

namespace Asnec\Raa\App\Services;

use App\Models\Personne;
use App\Traits\AuthUserTrait;
use Asnec\Raa\App\Interfaces\PatientInterface;
use Asnec\Raa\App\Models\Assurance;
use Asnec\Raa\App\Models\InfosSanitairePatient\InformationSanitaire;
use Asnec\Raa\App\Models\Patient;
use Asnec\Raa\App\Models\PatientAssurance;
use Asnec\Raa\App\Models\TypePatient;
use Asnec\Raa\Nip\Facades\Nip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PatientService implements PatientInterface
{
    use AuthUserTrait;

    public $relations = [
        "personne", "department",
        "profession",
        "rendez_vous",
        "created_by", "updated_by",
        "type_patients",
        "patient_assurances.assurance",
        "patient_assurances" => [
            "assurance" => [
                "assurance_prestations.prestation",
                "type_patient"
            ]
        ],
        "receptions" => [
            "admissions.department",
            "created_by",
            "updated_by",
            "parent",
            "enfants"
        ],
        "current_type" => [
            "assurances" => [
                "department",
                "assurance_prestations.prestation"
            ]
        ],
        // Ajout de l'historique des créations/éditions
        "historique_create_edits.created_by"
    ];

    public $relations2 = [
        "personne",
    ];

    public function getAllPatients(int $id = null)
    {
        try {
            $patient = Patient::with($this->relations)
                ->with(['patient_assurances.assurance' => function($query) {
                    return $query->orderBy('created_at', 'desc');
                }]);
            if ($id) {
                return $patient->findOrFail($id);
            }
            return $patient->get();
        }catch (\Exception $e){
            throw $e;
        }
    }
    /*
    public function showToDaysPatients(): \Illuminate\Database\Eloquent\Collection
    {
        try {
            $thirtyDaysAgo = now()->subDays(30)->startOfDay();

            $patients = Patient::with($this->relations2)
                ->with(['patient_assurances.assurance' => function($query) {
                    return $query->orderBy('created_at', 'desc');
                }])
                ->where('created_at', '>=', $thirtyDaysAgo)
                ->orderBy('created_at', 'desc')
                ->get();

            return $patients;
        } catch (\Exception $e) {
            throw $e;
        }
    }
    */
    public function showToDaysPatients(): \Illuminate\Database\Eloquent\Collection
    {
        try {
            $today = now()->startOfDay();

            $patients = Patient::with($this->relations2)
                ->with(['patient_assurances.assurance' => function($query) {
                    return $query->orderBy('created_at', 'desc');
                }])
                ->whereDate('created_at', $today)
                ->orderBy('created_at', 'desc')
                ->get();

            return $patients;
        } catch (\Exception $e) {
            throw $e;
        }
    }
    
    public function createPatient(
        array $personneData,
        array $patientData,
        array $assuranceData,
        array $assurancePrestationData,
        array $typePatientData,
        array $patientAssuranceData,
        bool $isAssure = false
    ) {
        DB::beginTransaction();
        try {
            // Vérification de duplicat
            if ($this->checkDuplicatePatient($personneData)) {
                throw new \Exception('Un patient similaire existe déjà.');
            }

            // Création de la personne
            $personne = Personne::create(array_merge($personneData, [
                'created_by' => $this->getAuthenticatedUserId()
            ]));

            // Création du patient
            $patient = $personne->patient()->create(array_merge($patientData, [
                'nip' => Nip::generate("BZV"),
                'created_by' => $this->getAuthenticatedUserId()
            ]));

            // Historique création patient
            \Asnec\Raa\App\Models\HistoriqueCreateEdit::create([
                'contenu' => sprintf(
                    'nom: %s, prenom: %s, sexe: %s, date_naissance: %s, nip: %s',
                    $personne->nom,
                    $personne->prenom,
                    $personne->sexe,
                    $personne->date_naissance,
                    $patient->nip
                ),
                'action' => 'CREATION',
                'patient_id' => $patient->id,
                'created_by' => $this->getAuthenticatedUserId(),
            ]);

            if($isAssure === false){
                $type_patient = TypePatient::create([
                    'type' => "standard",
                    'date_debut' => now(),
                    'patient_id' => $patient->id,
                    'created_by' => $this->getAuthenticatedUserId()
                ]);
            }else{
                // Création du type patient
                $type_patient = TypePatient::create(array_merge($typePatientData, [
                    'created_by' => $this->getAuthenticatedUserId(),
                    'patient_id' => $patient->id,
                ]));

                // Détermination de l'état actif de l'assurance
                $dateFin = $assuranceData['date_fin'] ?? ($typePatientData['date_fin'] ?? null);
                $isActive = true;
                if (!empty($dateFin) && strtotime($dateFin) <= strtotime(date('Y-m-d'))) {
                    $isActive = false;
                }

                // Création de l'assurance
                $assurance = Assurance::create(array_merge($assuranceData, [
                    'created_by' => $this->getAuthenticatedUserId(),
                    'type_patient_id' => $type_patient->id,
                    'patient_id' => $type_patient->patient_id,
                    'is_active' => $isActive
                ]));

                // Création des prestations d'assurance
                if (!empty($assurancePrestationData)) {
                    foreach ($assurancePrestationData as $prestationData) {
                        $assurance->assurance_prestations()->create(array_merge($prestationData));
                    }
                }

                // Création de l'association patient-assurance
                $patientAssurance = new PatientAssurance(array_merge($patientAssuranceData, [
                    'assurance_id' => $assurance->id,
                    'patient_id' => $patient->id,
                ]));
                $patientAssurance->save();
            }

            //Création des informations sanitaires du patient
            $informations_sanitaires = new InformationSanitaire();
            $informations_sanitaires->patient_id = $patient->id;
            $informations_sanitaires->save();

            DB::commit();
            Log::channel('asnec-health')->info('Patient créé avec succès', ['patient_id' => $patient->id]);
            return $this->getAllPatients($patient->id);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('asnec-health')->error('Erreur lors de la création du patient', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }
    public function searchPatients(array $data): \Illuminate\Database\Eloquent\Collection {
        $query = Patient::with('personne');

        // Recherche par nom ou prénom, insensible à la casse
        if (!empty($data['nom']) || !empty($data['prenom'])) {
            $query->whereHas('personne', function ($q) use ($data) {
                // Si le nom est fourni, rechercher dans nom ET prénom
                if (!empty($data['nom'])) {
                    $nomRecherche = strtolower($data['nom']);
                    $q->where(function($subQuery) use ($nomRecherche) {
                        $subQuery->whereRaw('LOWER(nom) LIKE ?', ['%' . $nomRecherche . '%'])
                            ->orWhereRaw('LOWER(prenom) LIKE ?', ['%' . $nomRecherche . '%']);
                    });
                }

                // Si le prénom est spécifiquement fourni (peut être utilisé pour affiner la recherche)
                if (!empty($data['prenom'])) {
                    $prenomRecherche = strtolower($data['prenom']);
                    $q->whereRaw('LOWER(prenom) LIKE ?', ['%' . $prenomRecherche . '%']);
                }
            });
        }

        // Recherche par NIP
        if (!empty($data['nip'])) {
            $query->where('nip', 'LIKE', '%' . $data['nip'] . '%');
        }

        // Recherche par téléphone
        if (!empty($data['telephone'])) {
            $query->where('telephone', 'LIKE', '%' . $data['telephone'] . '%');
        }

        // Recherche par numéro de pièce d'identité
        if (!empty($data['numero_piece_identite'])) {
            $query->whereHas('personne', function ($q) use ($data) {
                $q->where('numero_piece_identite', 'LIKE', '%' . $data['numero_piece_identite'] . '%');
            });
        }

        // Recherche par date de naissance
        if (!empty($data['date_naissance'])) {
            $query->whereHas('personne', function ($q) use ($data) {
                $q->whereDate('date_naissance', $data['date_naissance']);
            });
        }

        // Recherche par sexe
        if (!empty($data['sexe'])) {
            $query->whereHas('personne', function ($q) use ($data) {
                $q->where('sexe', $data['sexe']);
            });
        }

        // Recherche par période de création
        if (!empty($data['date_debut']) && !empty($data['date_fin'])) {
            $query->whereBetween('created_at', [$data['date_debut'], $data['date_fin']]);
        }

        return $query->get();
    }
    public function updatePatient(
        int $id,
        array $personneData,
        array $patientData,
        array $assuranceData = [],
        array $assurancePrestationData = [],
        array $typePatientData = [],
        array $patientAssuranceData = [],
        bool $isAssure = false
    )
    {
        DB::beginTransaction();
        try {
            $patient = Patient::findOrFail($id);
            $personne = $patient->personne;

            // Vérifie si les nouvelles données de personne entraînent un doublon avec un autre patient
            if ($this->checkDuplicatePatient($personneData, $id)) {
                throw new \Exception('Un autre patient avec des informations similaires existe déjà.');
            }

            $personne->update(array_merge($personneData, [
                'updated_by' => $this->getAuthenticatedUserId()
            ]));

            $patient->update(array_merge($patientData, [
                'updated_by' => $this->getAuthenticatedUserId(),
                'urgence' => false
            ]));

            // Historique édition patient
            \Asnec\Raa\App\Models\HistoriqueCreateEdit::create([
                'contenu' => sprintf(
                    'nom: %s, prenom: %s, sexe: %s, date_naissance: %s, nip: %s',
                    $personne->nom,
                    $personne->prenom,
                    $personne->sexe,
                    $personne->date_naissance,
                    $patient->nip
                ),
                'action' => 'EDITION',
                'patient_id' => $patient->id,
                'created_by' => $this->getAuthenticatedUserId(),
            ]);

            // Gestion de l'assurance si le patient est assuré
            /*if ($isAssure) {
                // Vérifier si le patient a déjà un type patient actuel
                $currentTypePatient = $patient->type_patients()->where('date_fin', null)->first();

                if ($currentTypePatient) {
                    // Mettre à jour le type patient existant
                    $currentTypePatient->update(array_merge($typePatientData, [
                        'updated_by' => $this->getAuthenticatedUserId()
                    ]));

                    // Mettre à jour l'assurance existante
                    $currentAssurance = $currentTypePatient->assurances()->first();
                    if ($currentAssurance) {
                        $currentAssurance->update(array_merge($assuranceData, [
                            'updated_by' => $this->getAuthenticatedUserId()
                        ]));

                        // Mettre à jour les prestations d'assurance
                        if (!empty($assurancePrestationData)) {
                            $currentAssurance->assurance_prestations()->delete();
                            foreach ($assurancePrestationData as $prestationData) {
                                $currentAssurance->assurance_prestations()->create($prestationData);
                            }
                        }
                    }
                } else {
                    // Créer un nouveau type patient
                    $type_patient = TypePatient::create(array_merge($typePatientData, [
                        'created_by' => $this->getAuthenticatedUserId(),
                        'patient_id' => $patient->id,
                    ]));

                    // Créer une nouvelle assurance
                    $assurance = Assurance::create(array_merge($assuranceData, [
                        'created_by' => $this->getAuthenticatedUserId(),
                        'type_patient_id' => $type_patient->id,
                        'patient_id' => $patient->id
                    ]));

                    // Créer les prestations d'assurance
                    if (!empty($assurancePrestationData)) {
                        foreach ($assurancePrestationData as $prestationData) {
                            $assurance->assurance_prestations()->create($prestationData);
                        }
                    }

                    // Créer l'association patient-assurance
                    $patientAssurance = new PatientAssurance(array_merge($patientAssuranceData, [
                        'assurance_id' => $assurance->id,
                        'patient_id' => $patient->id,
                    ]));
                    $patientAssurance->save();
                }
            } else {
                // Si le patient n'est plus assuré, fermer le type patient actuel
                $currentTypePatient = $patient->type_patients()->where('date_fin', null)->first();
                if ($currentTypePatient) {
                    $currentTypePatient->update([
                        'date_fin' => now(),
                        'updated_by' => $this->getAuthenticatedUserId()
                    ]);
                }

                // Créer un nouveau type patient standard
                TypePatient::create([
                    'type' => "standard",
                    'date_debut' => now(),
                    'patient_id' => $patient->id,
                    'created_by' => $this->getAuthenticatedUserId()
                ]);
            }*/

            DB::commit();
            return $this->getAllPatients($id);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Vérifie si un patient similaire existe dans la base de données.
     *
     * Cette méthode compare les critères fournis (nom, prénom, sexe, date de naissance)
     * pour détecter un doublon. Lors de la mise à jour, un patient spécifique peut être exclu
     * en fournissant son ID.
     *
     * @param array $criteria
     *      - nom (string) : Nom du patient (insensible à la casse).
     *      - prenom (string) : Prénom du patient (insensible à la casse).
     *      - sexe (string) : Sexe du patient ('male', 'female', etc.).
     *      - date_naissance (string) : Date de naissance au format 'YYYY-MM-DD'.
     * @param int|null $currentPatientId
     *      - ID du patient à exclure de la recherche (optionnel).
     *
     * @return bool
     *      - true : Un doublon a été trouvé.
     *      - false : Aucun doublon détecté.
     */
    public function checkDuplicatePatient(array $criteria, ?int $currentPatientId = null): bool
    {
        $query = Personne::whereRaw('LOWER(nom) = ?', [strtolower($criteria['nom'])])
            ->whereRaw('LOWER(prenom) = ?', [strtolower($criteria['prenom'])])
            ->where('sexe', $criteria['sexe'])
            ->whereDate('date_naissance', $criteria['date_naissance']);

        if ($currentPatientId) {
            $query->whereHas('patient', function ($q) use ($currentPatientId) {
                $q->where('id', '!=', $currentPatientId);
            });
        }

        return $query->exists();
    }

    public function createPatientUrgence(array $data)
    {
        DB::beginTransaction();
        try {
            // 1. Générer le numéro incrémental pour le nom/prénom
            $lastUrgentPerson = \App\Models\Personne::where('nom', 'like', 'PATIENT URGENT%')
                ->orderByRaw("CAST(SUBSTRING(nom, 15) AS UNSIGNED) DESC")
                ->first();
            $nextNumber = 1;
            if ($lastUrgentPerson) {
                $matches = [];
                if (preg_match('/PATIENT URGENT (\\d+)/', $lastUrgentPerson->nom, $matches)) {
                    $nextNumber = ((int)$matches[1]) + 1;
                }
            }
            $nom = 'PATIENT URGENT ' . $nextNumber;
            $prenom = 'PRENOM URGENT ' . $nextNumber;

            // 2. Champs obligatoires pour la personne
            $personneData = [
                'nom' => $nom,
                'prenom' => $prenom,
                'sexe' => $data['sexe'] ?? 'M',
                'date_naissance' => $data['date_naissance'] ?? now()->subYears(30)->format('Y-m-d'),
            ];

            // 3. Champs obligatoires pour le patient
            $patientData = [
                'telephone' => $data['telephone'] ?? '0000000000',
                'urgence' => true,
                'urgence_date_arrivee' => $data['urgence_date_arrivee'],
                'urgence_circonstance' => $data['urgence_circonstance'],
            ];

            // 4. Création de la personne
            $personne = Personne::create(array_merge($personneData, [
                'created_by' => $this->getAuthenticatedUserId()
            ]));

            // 5. Création du patient
            $patient = $personne->patient()->create(array_merge($patientData, [
                'nip' => \Asnec\Raa\Nip\Facades\Nip::generate("BZV"),
                'created_by' => $this->getAuthenticatedUserId()
            ]));

            // Historique création patient urgence
            \Asnec\Raa\App\Models\HistoriqueCreateEdit::create([
                'contenu' => sprintf(
                    'nom: %s, prenom: %s, sexe: %s, date_naissance: %s, nip: %s',
                    $personne->nom,
                    $personne->prenom,
                    $personne->sexe,
                    $personne->date_naissance,
                    $patient->nip
                ),
                'action' => 'CREATION',
                'patient_id' => $patient->id,
                'created_by' => $this->getAuthenticatedUserId(),
            ]);

            // Création du type patient standard par défaut
            $type_patient = TypePatient::create([
                'type' => "standard",
                'date_debut' => now(),
                'patient_id' => $patient->id,
                'created_by' => $this->getAuthenticatedUserId()
            ]);

            // 6. Création des informations sanitaires du patient
            $informations_sanitaires = new InformationSanitaire();
            $informations_sanitaires->patient_id = $patient->id;
            $informations_sanitaires->save();

            DB::commit();
            \Illuminate\Support\Facades\Log::channel('asnec-health')->info('Patient urgence créé avec succès', ['patient_id' => $patient->id]);
            return $this->getAllPatients($patient->id);
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::channel('asnec-health')->error('Erreur lors de la création du patient urgence', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * @return mixed
     */
}
