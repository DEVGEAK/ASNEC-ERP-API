<?php

namespace Asnec\Raa\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Raa\App\Interfaces\AssurancePatientInterface;
use Asnec\Raa\App\Models\Assurance;
use Asnec\Raa\App\Models\AssurancePrestation;
use Asnec\Raa\App\Models\PatientAssurance;
use Asnec\Raa\App\Models\TypePatient;
use Illuminate\Support\Facades\DB;

class AssurancePatientService implements AssurancePatientInterface
{
    use AuthUserTrait;

    /**
     * Récupère toutes les assurances patients ou une spécifique
     */

    /**
     * Relations utilisées dans les requêtes
     */
    private array $relations = [
        "department.category",
        "type_patient",
        "patient_assurances"=>[
            "patient"=>[
                "personne",
                "type_patients"
            ]
        ],
        "assurance_prestations.prestation"=>[
            "type_prestation",
            "categorie_prestation",
            "tarifications"
        ],
    ];

    public function getAllAssurancePatients(int $id = null)
    {
        try {
            $query = Assurance::with($this->relations);

            if ($id) {
                return $query->findOrFail($id);
            }

            return $query->get();
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * Crée une nouvelle assurance patient
     */
    public function createAssurancePatient(
        array $assuranceData,
        array $patientAssuranceData,
        array $assurancePrestationData,
        array $typePatientData
    ) {
        DB::beginTransaction();
        try {
            // Création du type patient
            $type_patient = TypePatient::create(array_merge($typePatientData, [
                'created_by' => $this->getAuthenticatedUserId()
            ]));
            // Détermination de l'état actif de l'assurance
            $dateFin = $assuranceData['date_fin'] ?? ($typePatientData['date_fin'] ?? null);
            if (!empty($dateFin) && strtotime($dateFin) <= strtotime(date('Y-m-d'))) {
                $isActive = 0;
            } else {
                $isActive = 1;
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
                'patient_id' => $type_patient->patient_id
            ]));
            $patientAssurance->save();

            DB::commit();
            return $this->getAllAssurancePatients($assurance->id);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function updateAssurancePatient(
        int $id,
        array $assuranceData,
        array $patientAssuranceData,
        array $assurancePrestationData,
        array $typePatientData
    ) {
        DB::beginTransaction();
        try {
            // Récupération de l'assurance avec vérification d'existence
            $assurance = Assurance::findOrFail($id);

            // Détermination de l'état actif de l'assurance
            $dateFin = $assuranceData['date_fin'] ?? ($typePatientData['date_fin'] ?? null);
            if (!empty($dateFin) && strtotime($dateFin) <= strtotime(date('Y-m-d'))) {
                $isActive = 0;
            } else {
                $isActive = 1;
            }
            // Mise à jour de l'assurance
            $assurance->update(array_merge($assuranceData, [
                'updated_by' => $this->getAuthenticatedUserId(),
                'is_active' => $isActive
            ]));

            // Mise à jour des prestations d'assurance
            if (!empty($assurancePrestationData)) {
                // Suppression des prestations existantes
                $assurance->assurance_prestations()->delete();

                // Réinsertion des nouvelles prestations
                foreach ($assurancePrestationData as $prestationData) {
                    if (!empty($prestationData['prestation_id'])) {
                        $assurance->assurance_prestations()->create($prestationData);
                    }
                }
            }

            // Mise à jour du type de patient
            if ($assurance->type_patient_id) {
                $typePatient = TypePatient::findOrFail($assurance->type_patient_id);
                $typePatient->update(array_merge($typePatientData, [
                    'updated_by' => $this->getAuthenticatedUserId()
                ]));
            }

            // Mise à jour de l'association patient-assurance
            $patientAssurance = PatientAssurance::where('assurance_id', $assurance->id)->first();
            if ($patientAssurance && !empty($patientAssuranceData)) {
                $updateData = ['assurance_id' => $assurance->id];
                
                // Ajouter seulement les champs non vides
                if (isset($patientAssuranceData['patient_id']) && !empty($patientAssuranceData['patient_id'])) {
                    $updateData['patient_id'] = $patientAssuranceData['patient_id'];
                }
                
                $patientAssurance->update($updateData);
            }

            DB::commit();
            return $this->getAllAssurancePatients($assurance->id);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Supprime une assurance patient
     */
    public function deleteAssurancePatient(int $id): true
    {
        DB::beginTransaction();
        try {
            $patientAssurance = PatientAssurance::findOrFail($id);

            // Supprime les prestations d'assurance associées
            $patientAssurance->assurance->assurance_prestations()->delete();

            // Supprime l'assurance
            $patientAssurance->assurance->delete();

            // Supprime le type patient
            $patientAssurance->type_patient->delete();

            // Supprime l'association patient-assurance
            $patientAssurance->delete();

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Recherche des assurances patients selon des critères
     */
    public function searchAssurancePatients(array $criteria): \Illuminate\Database\Eloquent\Collection
    {
        $query = Assurance::with($this->relations);

        if (!empty($criteria['numero_assurance'])) {
            $query->where('numero_assurance', 'LIKE', '%' . $criteria['numero_assurance'] . '%');
        }

        if (!empty($criteria['type'])) {
            $query->whereHas('type_patient', function ($q) use ($criteria) {
                $q->where('type', $criteria['type']);
            });
        }

        if (!empty($criteria['date_debut']) && !empty($criteria['date_fin'])) {
            $query->whereHas('type_patient', function ($q) use ($criteria) {
                $q->whereBetween('date_debut', [$criteria['date_debut'], $criteria['date_fin']]);
            });
        }

        return $query->get();
    }

}
