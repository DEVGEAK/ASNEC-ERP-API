<?php

namespace Asnec\Consultations\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Consultations\App\Interfaces\ConsultationInterface;
use Asnec\Consultations\App\Models\Consultation;
use Asnec\Consultations\App\Models\PlainteConsultation;
use Asnec\Consultations\App\Models\SymptomeConsultation;
use Asnec\Consultations\App\Models\PrescriptionExamen;
use Asnec\Consultations\App\Models\ExamenPrescrit;
use Asnec\Consultations\App\Models\PrescriptionSoin;
use Asnec\Consultations\App\Models\SoinPrescrit;
use Asnec\Consultations\App\Models\Ordonnance;
use Asnec\Consultations\App\Models\MedicamentPrescrit;
use Asnec\Raa\App\Models\Admission;
use Asnec\Raa\App\Models\Reception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ConsultationService implements ConsultationInterface
{
    use AuthUserTrait;

    public array $relations = [
        'parametreVitaux',
        'prescriptionSoins.soins.prestation',
        'prescriptionExamens.examens.prestation',
        'diagnostiques.pathologie',
        'hypotheses.pathologie',
        'plaintes.plainte',
        'symptomes.symptome',
        'ordonnances.medicaments.prestation',
        'references'=>[
            "department_destination",
            "department_actuel"
        ],
        'files',
        'department',
        'agent.personne',
        'patient.personne',
        'reception',
        'created_by',
        'updated_by',
        'parent',
        'children.parametreVitaux'
    ];

    public array $relations2 = [
        'agent.personne',
        'patient.personne',
        'reception',
        'created_by',
        'updated_by'
    ];

    public function getAllConsultations()
    {
        try {
            $today = now()->toDateString();
            $consultations = Consultation::with($this->relations2)
                ->whereDate('created_at', $today)
                ->orderByDesc('created_at')
                ->get();
            return $consultations;
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function getConsultationById(int $id)
    {
        try {
            $consultation = Consultation::with($this->relations)->findOrFail($id);
            // Construction des listes all (parent + enfants)
            $parametres_vitaux = [];
            $diagnostiques = [];
            $hypotheses = [];
            $ordonnances = [];
            $plaintes = [];
            $symptomes = [];
            $prescription_soins = [];
            $prescription_examens = [];

            // Parent
            if ($consultation->parametreVitaux) {
                $parametres_vitaux[] = [
                    'consultation_id' => $consultation->id,
                    'parametre_vitaux' => $consultation->parametreVitaux
                ];
            }
            foreach ($consultation->diagnostiques as $item) {
                $diagnostiques[] = [
                    'consultation_id' => $consultation->id,
                    'diagnostique' => $item
                ];
            }
            foreach ($consultation->hypotheses as $item) {
                $hypotheses[] = [
                    'consultation_id' => $consultation->id,
                    'hypothese' => $item
                ];
            }
            foreach ($consultation->ordonnances as $item) {
                $ordonnances[] = [
                    'consultation_id' => $consultation->id,
                    'ordonnance' => $item
                ];
            }
            foreach ($consultation->plaintes as $item) {
                $plaintes[] = [
                    'consultation_id' => $consultation->id,
                    'plainte' => $item
                ];
            }
            foreach ($consultation->symptomes as $item) {
                $symptomes[] = [
                    'consultation_id' => $consultation->id,
                    'symptome' => $item
                ];
            }
            foreach ($consultation->prescriptionSoins as $item) {
                $prescription_soins[] = [
                    'consultation_id' => $consultation->id,
                    'prescription_soin' => $item
                ];
            }
            foreach ($consultation->prescriptionExamens as $item) {
                $prescription_examens[] = [
                    'consultation_id' => $consultation->id,
                    'prescription_examen' => $item
                ];
            }

            // Children
            foreach ($consultation->children as $child) {
                if ($child->parametreVitaux) {
                    $parametres_vitaux[] = [
                        'consultation_id' => $child->id,
                        'parametre_vitaux' => $child->parametreVitaux
                    ];
                }
                foreach ($child->diagnostiques as $item) {
                    $diagnostiques[] = [
                        'consultation_id' => $child->id,
                        'diagnostique' => $item
                    ];
                }
                foreach ($child->hypotheses as $item) {
                    $hypotheses[] = [
                        'consultation_id' => $child->id,
                        'hypothese' => $item
                    ];
                }
                foreach ($child->ordonnances as $item) {
                    $ordonnances[] = [
                        'consultation_id' => $child->id,
                        'ordonnance' => $item
                    ];
                }
                foreach ($child->plaintes as $item) {
                    $plaintes[] = [
                        'consultation_id' => $child->id,
                        'plainte' => $item
                    ];
                }
                foreach ($child->symptomes as $item) {
                    $symptomes[] = [
                        'consultation_id' => $child->id,
                        'symptome' => $item
                    ];
                }
                foreach ($child->prescriptionSoins as $item) {
                    $prescription_soins[] = [
                        'consultation_id' => $child->id,
                        'prescription_soin' => $item
                    ];
                }
                foreach ($child->prescriptionExamens as $item) {
                    $prescription_examens[] = [
                        'consultation_id' => $child->id,
                        'prescription_examen' => $item
                    ];
                }
            }
            // Ajoute les listes au retour
            $consultation->parametres_vitaux_all = $parametres_vitaux;
            $consultation->diagnostiques_all = $diagnostiques;
            $consultation->hypotheses_all = $hypotheses;
            $consultation->ordonnances_all = $ordonnances;
            $consultation->plaintes_all = $plaintes;
            $consultation->symptomes_all = $symptomes;
            $consultation->prescription_soins_all = $prescription_soins;
            $consultation->prescription_examens_all = $prescription_examens;
            return $consultation;
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function createConsultation(array $data)
    {
        DB::beginTransaction();
        try {
            Log::channel('asnec-health')->info('Creating consultation', ['data' => $data]);

            $reception = Reception::find($data['reception_id']);
            if (!$reception) {
                throw new \Exception('Réception introuvable');
            }

            // Créer la consultation
            $parentId = $reception->admission->consultation_id ?? null;
            $type = $parentId ? 'suivi' : ($data['type'] ?? 'consultation');

            $consultation = Consultation::create([
                'date_cons' => $data['date_cons'],
                'observations' => $data['observations'] ?? null,
                'type' => $type,
                'department_id' => $this->getDepartmentId(),
                'agent_id' => $data['agent_id'],
                'patient_id' => $data['patient_id'],
                'reception_id' => $data['reception_id'] ?? null,
                'created_by' => $this->getAuthenticatedUserId(),
                'conclusion' => $data['conclusion'] ?? null,
                'parent_id' => $parentId,
                'conclusion_patient_id' => $data['conclusion_patient_id'] ?? null
            ]);

            // Gestion des fichiers
            if (isset($data['files']) && is_array($data['files'])) {
                foreach ($data['files'] as $file) {
                    if ($file instanceof \Illuminate\Http\UploadedFile && $file->isValid()) {
                        $fileName = time() . '_' . $file->getClientOriginalName();
                        $filePath = $file->storeAs('consultations', $fileName, 'public');
                        $fileModel = \App\Models\File::create([
                            'name' => $fileName,
                            'path' => $filePath
                        ]);
                        $consultation->files()->attach($fileModel->id);
                    }
                }
            }

            $reception->traite = true;
            $reception->save();

            $admission = Admission::where("reception_id", $data['reception_id'])->first();

            $admission->consultation_id = $consultation->id;
            $admission->save();

            // Créer les paramètres vitaux
            if (isset($data['parametre_vitaux'])) {
                $consultation->parametreVitaux()->create(array_merge(
                    $data['parametre_vitaux'],
                    ['created_by' => $this->getAuthenticatedUserId()]
                ));
            }

            // Créer les plaintes
            if (isset($data['plaintes']) && is_array($data['plaintes'])) {
                foreach ($data['plaintes'] as $plainteId) {
                    PlainteConsultation::create([
                        'consultation_id' => $consultation->id,
                        'plainte_id' => $plainteId,
                        'created_by' => $this->getAuthenticatedUserId()
                    ]);
                }
            }

            // Créer les symptômes
            if (isset($data['symptomes']) && is_array($data['symptomes'])) {
                foreach ($data['symptomes'] as $symptomeId) {
                    SymptomeConsultation::create([
                        'consultation_id' => $consultation->id,
                        'symptome_id' => $symptomeId,
                        'created_by' => $this->getAuthenticatedUserId()
                    ]);
                }
            }

            // Créer la prescription de soins (structure parent-enfant)
            if (isset($data['prescription_soins']) && !empty($data['prescription_soins'])) {
                $prescriptionSoin = $consultation->prescriptionSoins()->create([
                    'code' => 'PS-' . time() . '-' . $consultation->id,
                    'prescripteur_id' => $data['agent_id'],
                    'reception_id' => $data['reception_id'] ?? null,
                    'date_prescription' => now(),
                    'instructions' => $data['prescription_soins']['instructions'] ?? null,
                    'niveau_priorite' => $data['prescription_soins']['niveau_priorite'] ?? 'NORMAL',
                    'created_by' => $this->getAuthenticatedUserId()
                ]);

                // Créer les soins prescrits
                if (isset($data['prescription_soins']['soins']) && is_array($data['prescription_soins']['soins'])) {
                    foreach ($data['prescription_soins']['soins'] as $soin) {
                        $prescriptionSoin->soins()->create([
                            'prestation_id' => $soin['prestation_id'],
                            'instruction_specifique' => $soin['instruction_specifique'] ?? null,
                            'frequence_par_jour' => $soin['frequence_par_jour'] ?? null,
                            'duree_jours' => $soin['duree_jours'] ?? null,
                            'created_by' => $this->getAuthenticatedUserId()
                        ]);
                    }
                }
            }

            // Créer la prescription d'examens (structure parent-enfant)
            if (isset($data['prescription_examens']) && !empty($data['prescription_examens'])) {
                $prescriptionExamen = $consultation->prescriptionExamens()->create([
                    'code' => 'PE-' . time() . '-' . $consultation->id,
                    'prescripteur_id' => $data['agent_id'],
                    'reception_id' => $data['reception_id'] ?? null,
                    'date_prescription' => now(),
                    'renseignements_cliniques' => $data['prescription_examens']['renseignements_cliniques'] ?? null,
                    'diagnostic_provisoire' => $data['prescription_examens']['diagnostic_provisoire'] ?? null,
                    'traitement_en_cours' => $data['prescription_examens']['traitement_en_cours'] ?? null,
                    'niveau_priorite' => $data['prescription_examens']['niveau_priorite'] ?? 'NORMAL',
                    'created_by' => $this->getAuthenticatedUserId()
                ]);

                // Créer les examens prescrits
                if (isset($data['prescription_examens']['examens']) && is_array($data['prescription_examens']['examens'])) {
                    foreach ($data['prescription_examens']['examens'] as $examen) {
                        $prescriptionExamen->examens()->create([
                            'prestation_id' => $examen['prestation_id'],
                            'created_by' => $this->getAuthenticatedUserId()
                        ]);
                    }
                }
            }

            // Créer les diagnostiques
            if (isset($data['diagnostiques']) && is_array($data['diagnostiques'])) {
                foreach ($data['diagnostiques'] as $diagnostique) {
                    $consultation->diagnostiques()->create([
                        'pathologie_id' => $diagnostique['pathologie_id'],
                        'created_by' => $this->getAuthenticatedUserId()
                    ]);
                }
            }

            // Créer les hypothèses
            if (isset($data['hypotheses']) && is_array($data['hypotheses'])) {
                foreach ($data['hypotheses'] as $hypothese) {
                    $consultation->hypotheses()->create([
                        'pathologie_id' => $hypothese['pathologie_id'],
                        'created_by' => $this->getAuthenticatedUserId()
                    ]);
                }
            }

            // Créer les ordonnances (structure parent-enfant)
            if (isset($data['ordonnances']) && !empty($data['ordonnances'])) {
                $ordonnance = $consultation->ordonnances()->create([
                    'code' => 'ORD-' . time() . '-' . $consultation->id,
                    'prescripteur_id' => $data['agent_id'],
                    'reception_id' => $data['reception_id'] ?? null,
                    'date_prescription' => now(),
                    'recommandations' => $data['ordonnances']['recommandations'] ?? null,
                    'type_ordonnance' => $data['ordonnances']['type_ordonnance'] ?? 'STANDARD',
                    'duree_validite_jours' => $data['ordonnances']['duree_validite_jours'] ?? 30,
                    'created_by' => $this->getAuthenticatedUserId()
                ]);

                // Créer les médicaments prescrits
                if (isset($data['ordonnances']['medicaments']) && is_array($data['ordonnances']['medicaments'])) {
                    foreach ($data['ordonnances']['medicaments'] as $medicament) {
                        $ordonnance->medicaments()->create([
                            'prestation_id' => $medicament['prestation_id'],
                            'posologie' => $medicament['posologie'],
                            'quantite' => $medicament['quantite'],
                            'duree_jours' => $medicament['duree_jours'] ?? null,
                            'voie_administration' => $medicament['voie_administration'] ?? 'ORALE',
                            'instruction_particuliere' => $medicament['instruction_particuliere'] ?? null,
                            'substitution_autorisee' => $medicament['substitution_autorisee'] ?? true,
                            'created_by' => $this->getAuthenticatedUserId()
                        ]);
                    }
                }
            }

            DB::commit();
            return $consultation->fresh($this->relations);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function updateConsultation(array $data, int $id)
    {
        DB::beginTransaction();
        try {
            Log::channel('asnec-health')->info('Updating consultation', [
                'id' => $id,
                'data' => $data
            ]);

            $consultation = Consultation::findOrFail($id);

            $consultation->update([
                'date_cons' => $data['date_cons'],
                'observations' => $data['observations'] ?? $consultation->observations,
                'type' => $data['type'] ?? $consultation->type,
                'department_id' => $data['department_id'],
                'agent_id' => $data['agent_id'],
                'patient_id' => $data['patient_id'],
                'reception_id' => $data['reception_id'] ?? $consultation->reception_id,
                'updated_by' => $this->getAuthenticatedUserId(),
                'conclusion' => $data['conclusion'] ?? $consultation->conclusion,
                'parent_id' => $reception->admission->consultation_id ?? null,
                'conclusion_patient_id' => $data['conclusion_patient_id'] ?? $consultation->conclusion_patient_id
            ]);

            // Gestion des fichiers
            if (isset($data['delete_old_files']) && $data['delete_old_files']) {
                foreach ($consultation->files as $oldFile) {
                    Storage::disk('public')->delete($oldFile->path);
                    $consultation->files()->detach($oldFile->id);
                    $oldFile->delete();
                }
            }
            if (isset($data['files']) && is_array($data['files'])) {
                foreach ($data['files'] as $file) {
                    if ($file instanceof \Illuminate\Http\UploadedFile && $file->isValid()) {
                        $fileName = time() . '_' . $file->getClientOriginalName();
                        $filePath = $file->storeAs('consultations', $fileName, 'public');
                        $fileModel = \App\Models\File::create([
                            'name' => $fileName,
                            'path' => $filePath
                        ]);
                        $consultation->files()->attach($fileModel->id);
                    }
                }
            }

            // Mettre à jour les paramètres vitaux
            if (isset($data['parametre_vitaux'])) {
                $consultation->parametreVitaux()->updateOrCreate(
                    ['consultation_id' => $consultation->id],
                    array_merge($data['parametre_vitaux'], [
                        'updated_by' => $this->getAuthenticatedUserId()
                    ])
                );
            }

            // Mettre à jour les plaintes
            if (isset($data['plaintes'])) {
                // Supprimer les anciennes relations
                PlainteConsultation::where('consultation_id', $consultation->id)->delete();

                // Créer les nouvelles relations
                foreach ($data['plaintes'] as $plainteId) {
                    PlainteConsultation::create([
                        'consultation_id' => $consultation->id,
                        'plainte_id' => $plainteId,
                        'created_by' => $this->getAuthenticatedUserId(),
                        'updated_by' => $this->getAuthenticatedUserId()
                    ]);
                }
            }

            // Mettre à jour les symptômes
            if (isset($data['symptomes'])) {
                // Supprimer les anciennes relations
                SymptomeConsultation::where('consultation_id', $consultation->id)->delete();

                // Créer les nouvelles relations
                foreach ($data['symptomes'] as $symptomeId) {
                    SymptomeConsultation::create([
                        'consultation_id' => $consultation->id,
                        'symptome_id' => $symptomeId,
                        'created_by' => $this->getAuthenticatedUserId(),
                        'updated_by' => $this->getAuthenticatedUserId()
                    ]);
                }
            }

            // Gérer les prescriptions de soins
            if (isset($data['prescription_soins'])) {
                $consultation->prescriptionSoins()->delete();
                foreach ($data['prescription_soins'] as $soin) {
                    $consultation->prescriptionSoins()->create([
                        'prestation_id' => $soin['prestation_id'],
                        'created_by' => $this->getAuthenticatedUserId()
                    ]);
                }
            }

            // Gérer les prescriptions d'examens
            if (isset($data['prescription_examens'])) {
                $consultation->prescriptionExamens()->delete();
                foreach ($data['prescription_examens'] as $examen) {
                    $consultation->prescriptionExamens()->create([
                        'prestation_id' => $examen['prestation_id'],
                        'created_by' => $this->getAuthenticatedUserId()
                    ]);
                }
            }

            // Gérer les diagnostiques
            if (isset($data['diagnostiques'])) {
                $consultation->diagnostiques()->delete();
                foreach ($data['diagnostiques'] as $diagnostique) {
                    $consultation->diagnostiques()->create([
                        'pathologie_id' => $diagnostique['pathologie_id'],
                        'created_by' => $this->getAuthenticatedUserId()
                    ]);
                }
            }

            // Gérer les hypothèses
            if (isset($data['hypotheses'])) {
                $consultation->hypotheses()->delete();
                foreach ($data['hypotheses'] as $hypothese) {
                    $consultation->hypotheses()->create([
                        'pathologie_id' => $hypothese['pathologie_id'],
                        'created_by' => $this->getAuthenticatedUserId()
                    ]);
                }
            }

            // Mettre à jour les ordonnances (structure parent-enfant)
            if (isset($data['ordonnances'])) {
                // Supprimer les anciennes ordonnances
                $consultation->ordonnances()->delete();

                // Créer la nouvelle ordonnance si des données sont fournies
                if (!empty($data['ordonnances'])) {
                    $ordonnance = $consultation->ordonnances()->create([
                        'code' => 'ORD-' . time() . '-' . $consultation->id,
                        'prescripteur_id' => $data['agent_id'] ?? $consultation->agent_id,
                        'reception_id' => $consultation->reception_id,
                        'date_prescription' => now(),
                        'recommandations' => $data['ordonnances']['recommandations'] ?? null,
                        'type_ordonnance' => $data['ordonnances']['type_ordonnance'] ?? 'STANDARD',
                        'duree_validite_jours' => $data['ordonnances']['duree_validite_jours'] ?? 30,
                        'created_by' => $this->getAuthenticatedUserId(),
                        'updated_by' => $this->getAuthenticatedUserId()
                    ]);

                    // Créer les médicaments prescrits
                    if (isset($data['ordonnances']['medicaments']) && is_array($data['ordonnances']['medicaments'])) {
                        foreach ($data['ordonnances']['medicaments'] as $medicament) {
                            $ordonnance->medicaments()->create([
                                'prestation_id' => $medicament['prestation_id'],
                                'posologie' => $medicament['posologie'],
                                'quantite' => $medicament['quantite'],
                                'duree_jours' => $medicament['duree_jours'] ?? null,
                                'voie_administration' => $medicament['voie_administration'] ?? 'ORALE',
                                'instruction_particuliere' => $medicament['instruction_particuliere'] ?? null,
                                'substitution_autorisee' => $medicament['substitution_autorisee'] ?? true,
                                'created_by' => $this->getAuthenticatedUserId()
                            ]);
                        }
                    }
                }
            }

            DB::commit();
            return $consultation->fresh($this->relations);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function deleteConsultation(int $id): bool
    {
        try {
            Log::channel('asnec-health')->info('Deleting consultation', ['id' => $id]);

            $consultation = Consultation::findOrFail($id);
            $result = $consultation->delete();

            Log::channel('asnec-health')->info('Consultation deleted', [
                'id' => $id,
                'result' => $result
            ]);

            return $result;
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }
}
