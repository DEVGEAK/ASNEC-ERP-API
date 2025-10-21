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

    public array $relations3 = [
        // Paramètres vitaux
        'parametreVitaux',

        // Prescriptions de soins avec leurs enfants
        'prescriptionSoins.soins.prestation',
        'prescriptionSoins.prescripteur.personne',
        'prescriptionSoins.reception',
        'prescriptionSoins.created_by',
        'prescriptionSoins.updated_by',

        // Prescriptions d'examens avec leurs enfants
        'prescriptionExamens.examens.prestation',
        'prescriptionExamens.prescripteur.personne',
        'prescriptionExamens.reception',
        'prescriptionExamens.created_by',
        'prescriptionExamens.updated_by',

        // Ordonnances avec leurs médicaments
        'ordonnances.medicaments.prestation',
        'ordonnances.prescripteur.personne',
        'ordonnances.reception',
        'ordonnances.created_by',
        'ordonnances.updated_by',

        // Diagnostiques et hypothèses
        'diagnostiques.pathologie.categoriePathologie',
        'diagnostiques.created_by',
        'diagnostiques.updated_by',
        'hypotheses.pathologie.categoriePathologie',
        'hypotheses.created_by',
        'hypotheses.updated_by',

        // Plaintes et symptômes
        'plaintes.plainte.categoriePlainte',
        'plaintes.created_by',
        'plaintes.updated_by',
        'symptomes.symptome.categorieSymptome',
        'symptomes.created_by',
        'symptomes.updated_by',

        // Références
        'references.department_destination',
        'references.department_actuel',
        'references.created_by',
        'references.updated_by',

        // Fichiers
        'files',

        // Relations principales
        'department',
        'agent.personne',
        'patient.personne',
        'reception',
        'conclusionPatient',
        'plainte',
        'created_by',
        'updated_by',

        // Relations parent/enfants avec leurs paramètres vitaux
        'parent.parametreVitaux',
        'parent.agent.personne',
        'parent.patient.personne',
        'children.parametreVitaux',
        'children.prescriptionSoins.soins.prestation',
        'children.prescriptionExamens.examens.prestation',
        'children.ordonnances.medicaments.prestation',
        'children.diagnostiques.pathologie',
        'children.hypotheses.pathologie',
        'children.plaintes.plainte',
        'children.symptomes.symptome'
    ];

    public array $relations = [
        // Paramètres vitaux
        'parametreVitaux',
        'prescriptionSoins.soins.prestation',
        'prescriptionSoins.prescripteur.personne',
        'prescriptionSoins.created_by',
        'prescriptionSoins.updated_by',

        'prescriptionExamens.examens.prestation',
        'prescriptionExamens.prescripteur.personne',
        'prescriptionExamens.created_by',
        'prescriptionExamens.updated_by',

        'ordonnances.medicaments.prestation',
        'ordonnances.prescripteur.personne',
        'ordonnances.created_by',
        'ordonnances.updated_by',

        'diagnostiques.pathologie.categoriePathologie',
        'diagnostiques.created_by',
        'diagnostiques.updated_by',
        'hypotheses.pathologie.categoriePathologie',
        'hypotheses.created_by',
        'hypotheses.updated_by',
        
        'plaintes.plainte.categoriePlainte',
        'plaintes.created_by',
        'plaintes.updated_by',
        'symptomes.symptome.categorieSymptome',
        'symptomes.created_by',
        'symptomes.updated_by',
        
        'references.department_destination',
        'references.department_actuel',
        'references.created_by',
        'references.updated_by',

        'files',
        
        'department',
        'agent.personne',
        'patient.personne',
        'reception',
        'plainte',
        'created_by',
        'updated_by',
        
        'parent.parametreVitaux',
        'parent.agent.personne',
        'parent.patient.personne',
        'children.parametreVitaux',
        'children.prescriptionSoins.soins.prestation',
        'children.prescriptionExamens.examens.prestation',
        'children.ordonnances.medicaments.prestation',
        'children.diagnostiques.pathologie',
        'children.hypotheses.pathologie',
        'children.plaintes.plainte',
        'children.symptomes.symptome',

        'children.prescriptionSoins.soins.prestation',
        'children.prescriptionSoins.prescripteur.personne',
        'children.prescriptionSoins.reception',
        'children.prescriptionSoins.created_by',
        'children.prescriptionSoins.updated_by',
        
        'children.prescriptionExamens.examens.prestation',
        'children.prescriptionExamens.prescripteur.personne',
        'children.prescriptionExamens.reception',
        'children.prescriptionExamens.created_by',
        'children.prescriptionExamens.updated_by',
    ];

    public array $relations2 = [
        'agent.personne',
        'patient.personne',
        'reception',
        'plainte',
        'created_by',
        'updated_by'
    ];

    public function getAllConsultations()
    {
        try {
            $today = now()->toDateString();
            $consultations = Consultation::with($this->relations2)
                ->whereDate('date_cons', $today)
                ->orderByDesc('date_cons')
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

            // Construction des listes agrégées (consultation actuelle + parent + enfants)
            $parametres_vitaux_all = [];
            $diagnostiques_all = [];
            $hypotheses_all = [];
            $ordonnances_all = [];
            $plaintes_all = [];
            $symptomes_all = [];
            $prescription_soins_all = [];
            $prescription_examens_all = [];
            $references_all = [];

            // Si c'est une consultation de suivi, ajouter les données du parent
            if ($consultation->parent) {
                if ($consultation->parent->parametreVitaux) {
                    $parametres_vitaux_all[] = [
                        'consultation_id' => $consultation->parent->id,
                        'type' => 'parent',
                        'date' => $consultation->parent->date_cons,
                        'parametre_vitaux' => $consultation->parent->parametreVitaux
                    ];
                }

                foreach ($consultation->parent->diagnostiques ?? [] as $diag) {
                    $diagnostiques_all[] = [
                        'consultation_id' => $consultation->parent->id,
                        'type' => 'parent',
                        'date' => $consultation->parent->date_cons,
                        'diagnostique' => $diag
                    ];
                }

                foreach ($consultation->parent->hypotheses ?? [] as $hyp) {
                    $hypotheses_all[] = [
                        'consultation_id' => $consultation->parent->id,
                        'type' => 'parent',
                        'date' => $consultation->parent->date_cons,
                        'hypothese' => $hyp
                    ];
                }

                foreach ($consultation->parent->ordonnances ?? [] as $ord) {
                    foreach ($ord->medicaments ?? [] as $med) {
                        $ordonnances_all[] = [
                            'consultation_id' => $consultation->parent->id,
                            'type' => 'parent',
                            'date' => $consultation->parent->date_cons,
                            'ordonnance' => $med
                        ];
                    }
                }

                foreach ($consultation->parent->plaintes ?? [] as $plainte) {
                    $plaintes_all[] = [
                        'consultation_id' => $consultation->parent->id,
                        'type' => 'parent',
                        'date' => $consultation->parent->date_cons,
                        'plainte' => $plainte
                    ];
                }

                foreach ($consultation->parent->symptomes ?? [] as $symptome) {
                    $symptomes_all[] = [
                        'consultation_id' => $consultation->parent->id,
                        'type' => 'parent',
                        'date' => $consultation->parent->date_cons,
                        'symptome' => $symptome
                    ];
                }

                foreach ($consultation->parent->prescriptionSoins ?? [] as $ps) {
                    foreach ($ps->soins ?? [] as $soin) {
                        $prescription_soins_all[] = [
                            'consultation_id' => $consultation->parent->id,
                            'type' => 'parent',
                            'date' => $consultation->parent->date_cons,
                            'prescription_soin' => $soin
                        ];
                    }
                }

                foreach ($consultation->parent->prescriptionExamens ?? [] as $pe) {
                    foreach ($pe->examens ?? [] as $examen) {
                        $prescription_examens_all[] = [
                            'consultation_id' => $consultation->parent->id,
                            'type' => 'parent',
                            'date' => $consultation->parent->date_cons,
                            'prescription_examen' => $examen
                        ];
                    }
                }

                foreach ($consultation->parent->references ?? [] as $ref) {
                    $references_all[] = [
                        'consultation_id' => $consultation->parent->id,
                        'type' => 'parent',
                        'date' => $consultation->parent->date_cons,
                        'reference' => $ref
                    ];
                }
            }

            // Données de la consultation actuelle
            if ($consultation->parametreVitaux) {
                $parametres_vitaux_all[] = [
                    'consultation_id' => $consultation->id,
                    'type' => 'current',
                    'date' => $consultation->date_cons,
                    'parametre_vitaux' => $consultation->parametreVitaux
                ];
            }

            foreach ($consultation->diagnostiques as $diag) {
                $diagnostiques_all[] = [
                    'consultation_id' => $consultation->id,
                    'type' => 'current',
                    'date' => $consultation->date_cons,
                    'diagnostique' => $diag
                ];
            }

            foreach ($consultation->hypotheses as $hyp) {
                $hypotheses_all[] = [
                    'consultation_id' => $consultation->id,
                    'type' => 'current',
                    'date' => $consultation->date_cons,
                    'hypothese' => $hyp
                ];
            }

            foreach ($consultation->ordonnances as $ord) {
                foreach ($ord->medicaments as $med) {
                    $ordonnances_all[] = [
                        'consultation_id' => $consultation->id,
                        'type' => 'current',
                        'date' => $consultation->date_cons,
                        'ordonnance' => $med
                    ];
                }
            }

            foreach ($consultation->plaintes as $plainte) {
                $plaintes_all[] = [
                    'consultation_id' => $consultation->id,
                    'type' => 'current',
                    'date' => $consultation->date_cons,
                    'plainte' => $plainte
                ];
            }

            foreach ($consultation->symptomes as $symptome) {
                $symptomes_all[] = [
                    'consultation_id' => $consultation->id,
                    'type' => 'current',
                    'date' => $consultation->date_cons,
                    'symptome' => $symptome
                ];
            }

            foreach ($consultation->prescriptionSoins as $ps) {
                foreach ($ps->soins as $soin) {
                    $prescription_soins_all[] = [
                        'consultation_id' => $consultation->id,
                        'type' => 'current',
                        'date' => $consultation->date_cons,
                        'prescription_soin' => $soin
                    ];
                }
            }

            foreach ($consultation->prescriptionExamens as $pe) {
                foreach ($pe->examens as $examen) {
                    $prescription_examens_all[] = [
                        'consultation_id' => $consultation->id,
                        'type' => 'current',
                        'date' => $consultation->date_cons,
                        'prescription_examen' => $examen
                    ];
                }
            }

            foreach ($consultation->references as $ref) {
                $references_all[] = [
                    'consultation_id' => $consultation->id,
                    'type' => 'current',
                    'date' => $consultation->date_cons,
                    'reference' => $ref
                ];
            }

            // Données des consultations de suivi (enfants)
            foreach ($consultation->children as $child) {
                if ($child->parametreVitaux) {
                    $parametres_vitaux_all[] = [
                        'consultation_id' => $child->id,
                        'type' => 'child',
                        'date' => $child->date_cons,
                        'parametre_vitaux' => $child->parametreVitaux
                    ];
                }

                foreach ($child->diagnostiques ?? [] as $diag) {
                    $diagnostiques_all[] = [
                        'consultation_id' => $child->id,
                        'type' => 'child',
                        'date' => $child->date_cons,
                        'diagnostique' => $diag
                    ];
                }

                foreach ($child->hypotheses ?? [] as $hyp) {
                    $hypotheses_all[] = [
                        'consultation_id' => $child->id,
                        'type' => 'child',
                        'date' => $child->date_cons,
                        'hypothese' => $hyp
                    ];
                }

                foreach ($child->ordonnances ?? [] as $ord) {
                    foreach ($ord->medicaments ?? [] as $med) {
                        $ordonnances_all[] = [
                            'consultation_id' => $child->id,
                            'type' => 'child',
                            'date' => $child->date_cons,
                            'ordonnance' => $med
                        ];
                    }
                }

                foreach ($child->plaintes ?? [] as $plainte) {
                    $plaintes_all[] = [
                        'consultation_id' => $child->id,
                        'type' => 'child',
                        'date' => $child->date_cons,
                        'plainte' => $plainte
                    ];
                }

                foreach ($child->symptomes ?? [] as $symptome) {
                    $symptomes_all[] = [
                        'consultation_id' => $child->id,
                        'type' => 'child',
                        'date' => $child->date_cons,
                        'symptome' => $symptome
                    ];
                }

                foreach ($child->prescriptionSoins ?? [] as $ps) {
                    foreach ($ps->soins ?? [] as $soin) {
                        $prescription_soins_all[] = [
                            'consultation_id' => $child->id,
                            'type' => 'child',
                            'date' => $child->date_cons,
                            'prescription_soin' => $soin
                        ];
                    }
                }

                foreach ($child->prescriptionExamens ?? [] as $pe) {
                    foreach ($pe->examens ?? [] as $examen) {
                        $prescription_examens_all[] = [
                            'consultation_id' => $child->id,
                            'type' => 'child',
                            'date' => $child->date_cons,
                            'prescription_examen' => $examen
                        ];
                    }
                }

                foreach ($child->references ?? [] as $ref) {
                    $references_all[] = [
                        'consultation_id' => $child->id,
                        'type' => 'child',
                        'date' => $child->date_cons,
                        'reference' => $ref
                    ];
                }
            }

            // Ajouter les listes agrégées au retour
            $consultation->parametres_vitaux_all = $parametres_vitaux_all;
            $consultation->diagnostiques_all = $diagnostiques_all;
            $consultation->hypotheses_all = $hypotheses_all;
            $consultation->ordonnances_all = $ordonnances_all;
            $consultation->plaintes_all = $plaintes_all;
            $consultation->symptomes_all = $symptomes_all;
            $consultation->prescription_soins_all = $prescription_soins_all;
            $consultation->prescription_examens_all = $prescription_examens_all;
            $consultation->references_all = $references_all;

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
                'conclusion_patient_id' => $data['conclusion_patient_id'] ?? null,
                
                // Nouveaux champs ajoutés
                'date_fin' => $data['date_fin'] ?? null,
                'duree_secondes' => $data['duree_secondes'] ?? null,
                'date_debut' => $data['date_debut'] ?? null,
                'plainte_id' => $data['plainte_id'] ?? null,
                'plainte_autre' => $data['plainte_autre'] ?? null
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
                foreach ($data['symptomes'] as $symptomeData) {
                    // Gérer les deux formats : simple ID ou objet avec symptome_id et nombre_jours
                    if (is_array($symptomeData) && isset($symptomeData['symptome_id'])) {
                        // Format objet avec symptome_id et nombre_jours
                        SymptomeConsultation::create([
                            'consultation_id' => $consultation->id,
                            'symptome_id' => $symptomeData['symptome_id'],
                            'nombre_jours' => $symptomeData['nombre_jours'] ?? null,
                            'created_by' => $this->getAuthenticatedUserId()
                        ]);
                    } else {
                        // Format simple ID (rétrocompatibilité)
                        SymptomeConsultation::create([
                            'consultation_id' => $consultation->id,
                            'symptome_id' => $symptomeData,
                            'created_by' => $this->getAuthenticatedUserId()
                        ]);
                    }
                }
            }

            // Créer la prescription de soins (structure parent-enfant)
            if (isset($data['prescription_soins']) && !empty($data['prescription_soins'])) {
                // Détecter si c'est le format simplifié (tableau direct) ou le format complet (objet)
                $isSimpleFormat = isset($data['prescription_soins'][0]) && isset($data['prescription_soins'][0]['prestation_id']);

                if ($isSimpleFormat) {
                    // Format simplifié: tableau direct de soins
                    $prescriptionSoin = $consultation->prescriptionSoins()->create([
                        'code' => 'PS-' . time() . '-' . $consultation->id,
                        'prescripteur_id' => $data['agent_id'],
                        'reception_id' => $data['reception_id'] ?? null,
                        'date_prescription' => now(),
                        'instructions' => null,
                        'niveau_priorite' => 'NORMAL',
                        'created_by' => $this->getAuthenticatedUserId()
                    ]);

                    // Créer les soins prescrits
                    foreach ($data['prescription_soins'] as $soin) {
                        $prescriptionSoin->soins()->create([
                            'prestation_id' => $soin['prestation_id'],
                            'instruction_specifique' => null,
                            'frequence_par_jour' => null,
                            'duree_jours' => null,
                            'created_by' => $this->getAuthenticatedUserId()
                        ]);
                    }
                } else {
                    // Format complet: objet avec métadonnées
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
            }

            // Créer la prescription d'examens (structure parent-enfant)
            if (isset($data['prescription_examens']) && !empty($data['prescription_examens'])) {
                // Détecter si c'est le format simplifié (tableau direct) ou le format complet (objet)
                $isSimpleFormat = isset($data['prescription_examens'][0]) && isset($data['prescription_examens'][0]['prestation_id']);

                if ($isSimpleFormat) {
                    // Format simplifié: tableau direct d'examens
                    $prescriptionExamen = $consultation->prescriptionExamens()->create([
                        'code' => 'PE-' . time() . '-' . $consultation->id,
                        'prescripteur_id' => $data['agent_id'],
                        'reception_id' => $data['reception_id'] ?? null,
                        'date_prescription' => now(),
                        'renseignements_cliniques' => null,
                        'diagnostic_provisoire' => null,
                        'traitement_en_cours' => null,
                        'niveau_priorite' => 'NORMAL',
                        'created_by' => $this->getAuthenticatedUserId()
                    ]);

                    // Créer les examens prescrits
                    foreach ($data['prescription_examens'] as $examen) {
                        $prescriptionExamen->examens()->create([
                            'prestation_id' => $examen['prestation_id'],
                            'created_by' => $this->getAuthenticatedUserId()
                        ]);
                    }
                } else {
                    // Format complet: objet avec métadonnées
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
                // Détecter si c'est le format simplifié (tableau direct) ou le format complet (objet)
                $isSimpleFormat = isset($data['ordonnances'][0]) && isset($data['ordonnances'][0]['prestation_id']);

                if ($isSimpleFormat) {
                    // Format simplifié: tableau direct de médicaments
                    $ordonnance = $consultation->ordonnances()->create([
                        'code' => 'ORD-' . time() . '-' . $consultation->id,
                        'prescripteur_id' => $data['agent_id'],
                        'reception_id' => $data['reception_id'] ?? null,
                        'date_prescription' => now(),
                        'recommandations' => null,
                        'type_ordonnance' => 'STANDARD',
                        'duree_validite_jours' => 30,
                        'created_by' => $this->getAuthenticatedUserId()
                    ]);

                    // Créer les médicaments prescrits
                    foreach ($data['ordonnances'] as $medicament) {
                        $ordonnance->medicaments()->create([
                            'prestation_id' => $medicament['prestation_id'],
                            'posologie' => $medicament['posologie'] ?? 'À définir',
                            'quantite' => $medicament['quantite'] ?? 1,
                            'duree_jours' => $medicament['duree_jours'] ?? null,
                            'voie_administration' => $medicament['voie_administration'] ?? 'ORALE',
                            'instruction_particuliere' => $medicament['instruction_particuliere'] ?? null,
                            'substitution_autorisee' => $medicament['substitution_autorisee'] ?? true,
                            'created_by' => $this->getAuthenticatedUserId()
                        ]);
                    }
                } else {
                    // Format complet: objet avec métadonnées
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

            // Récupérer la réception si un reception_id est fourni
            $reception = null;
            if (isset($data['reception_id'])) {
                $reception = Reception::find($data['reception_id']);
            }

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
                'parent_id' => $reception?->admission?->consultation_id ?? $consultation->parent_id,
                'conclusion_patient_id' => $data['conclusion_patient_id'] ?? $consultation->conclusion_patient_id,
                
                // Nouveaux champs ajoutés
                'date_fin' => $data['date_fin'] ?? $consultation->date_fin,
                'duree_secondes' => $data['duree_secondes'] ?? $consultation->duree_secondes,
                'date_debut' => $data['date_debut'] ?? $consultation->date_debut,
                'plainte_id' => $data['plainte_id'] ?? $consultation->plainte_id,
                'plainte_autre' => $data['plainte_autre'] ?? $consultation->plainte_autre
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
                foreach ($data['symptomes'] as $symptomeData) {
                    // Gérer les deux formats : simple ID ou objet avec symptome_id et nombre_jours
                    if (is_array($symptomeData) && isset($symptomeData['symptome_id'])) {
                        // Format objet avec symptome_id et nombre_jours
                        SymptomeConsultation::create([
                            'consultation_id' => $consultation->id,
                            'symptome_id' => $symptomeData['symptome_id'],
                            'nombre_jours' => $symptomeData['nombre_jours'] ?? null,
                            'created_by' => $this->getAuthenticatedUserId(),
                            'updated_by' => $this->getAuthenticatedUserId()
                        ]);
                    } else {
                        // Format simple ID (rétrocompatibilité)
                        SymptomeConsultation::create([
                            'consultation_id' => $consultation->id,
                            'symptome_id' => $symptomeData,
                            'created_by' => $this->getAuthenticatedUserId(),
                            'updated_by' => $this->getAuthenticatedUserId()
                        ]);
                    }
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
