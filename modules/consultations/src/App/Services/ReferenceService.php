<?php

namespace Asnec\Consultations\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Consultations\App\Interfaces\ReferenceInterface;
use Asnec\Consultations\App\Models\Consultation;
use Asnec\Consultations\App\Models\Reference;
use Asnec\Facades\ASNEC;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReferenceService implements ReferenceInterface
{
    use AuthUserTrait;

    public array $relations = [
        'consultation'=>[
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
            'children.symptomes.symptome'
        ],
        'department_actuel',
        'department_destination',
        'agent',
        'patient.personne',
        'created_by',
        'updated_by'
    ];

    public function getAllReferences()
    {
        try {
            $today = now()->toDateString();
            $references = Reference::with($this->relations)
                ->where('department_actuel_id', $this->getDepartmentId())
                ->whereDate('created_at', $today)
                ->orderByDesc('created_at')
                ->get();
            return $references;
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function getReferencesByType(string $type)
    {
        try {
            $today = now()->toDateString();
            $references = Reference::with($this->relations)
                ->where('type', $type)
                ->whereDate('created_at', $today)
                ->orderByDesc('created_at')
                ->get();
            return $references;
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function getReferenceById(int $id)
    {
        try {
            $reference = Reference::with($this->relations)->findOrFail($id);

            // Construction des listes agrégées pour la consultation associée
            if ($reference->consultation) {
                $consultation = $reference->consultation;
                
                $parametres_vitaux_all = [];
                $diagnostiques_all = [];
                $hypotheses_all = [];
                $ordonnances_all = [];
                $plaintes_all = [];
                $symptomes_all = [];
                $prescription_soins_all = [];
                $prescription_examens_all = [];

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
                }

                // Ajouter les listes agrégées à la consultation
                $consultation->parametres_vitaux_all = $parametres_vitaux_all;
                $consultation->diagnostiques_all = $diagnostiques_all;
                $consultation->hypotheses_all = $hypotheses_all;
                $consultation->ordonnances_all = $ordonnances_all;
                $consultation->plaintes_all = $plaintes_all;
                $consultation->symptomes_all = $symptomes_all;
                $consultation->prescription_soins_all = $prescription_soins_all;
                $consultation->prescription_examens_all = $prescription_examens_all;
            }

            return $reference;
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function createReference(array $data)
    {
        DB::beginTransaction();
        try {
            Log::channel('asnec-health')->info('Creating reference', ['data' => $data]);

            $consultation = Consultation::find($data['consultation_id']);

            $referenceData = [
                'consultation_id' => $data['consultation_id'] ?? null,
                'department_actuel_id' => $this->getDepartmentId(),
                'department_destination_id' => $data['department_destination_id'],
                'patient_id' => $consultation->patient_id,
                'date_reference_souhaite' => $data['date_reference_souhaite'],
                'nbre_jour_estimee' => $data['nbre_jour_estimee'],
                'motif_reference' => $data['motif_reference'] ?? null,
                'type' => $data['type'] ?? 'billet_admission',
                'agent_id' => $data['agent_id'] ?? null,
                'created_by' => $this->getAuthenticatedUserId()
            ];

            $consultation->statut_reference = "non_traite";
            $consultation->save();

            // Ajouter le numéro selon le type
            switch ($data['type'] ?? 'billet_admission') {
                case 'billet_admission':
                    $referenceData['numero_admission'] = ASNEC::generateNEP();
                    break;
                case 'reference_externe':
                    $referenceData['numero_reference'] = ASNEC::generateNEP();
                    break;
                case 'transfert_interne':
                    $referenceData['numero_transfert'] = ASNEC::generateNEP();
                    break;
            }

            $reference = Reference::create($referenceData);

            DB::commit();
            return $reference->fresh($this->relations);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function updateReference(array $data, int $id)
    {
        DB::beginTransaction();
        try {
            Log::channel('asnec-health')->info('Updating reference', [
                'id' => $id,
                'data' => $data
            ]);

            $reference = Reference::findOrFail($id);

            $referenceData = [
                'consultation_id' => $data['consultation_id'] ?? $reference->consultation_id,
                'department_actuel_id' => $this->getDepartmentId(),
                'department_destination_id' => $data['department_destination_id'] ?? $reference->department_destination_id,
                'date_reference_souhaite' => $data['date_reference_souhaite'] ?? $reference->date_reference_souhaite,
                'nbre_jour_estimee' => $data['nbre_jour_estimee'] ?? $reference->nbre_jour_estimee,
                'motif_reference' => $data['motif_reference'] ?? $reference->motif_reference,
                'type' => $data['type'] ?? $reference->type,
                'agent_id' => $data['agent_id'] ?? $reference->agent_id,
                'updated_by' => $this->getAuthenticatedUserId()
            ];

            // Ajouter le numéro selon le type si le type a changé
            $newType = $data['type'] ?? $reference->type;
            if ($newType !== $reference->type) {
                switch ($newType) {
                    case 'billet_admission':
                        $referenceData['numero_admission'] = ASNEC::generateNEP();
                        break;
                    case 'reference_externe':
                        $referenceData['numero_reference'] = ASNEC::generateNEP();
                        break;
                    case 'transfert_interne':
                        $referenceData['numero_transfert'] = ASNEC::generateNEP();
                        break;
                }
            }

            $reference->update($referenceData);

            DB::commit();
            return $reference->fresh($this->relations);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function deleteReference(int $id): bool
    {
        try {
            Log::channel('asnec-health')->info('Deleting reference', ['id' => $id]);

            $reference = Reference::findOrFail($id);
            $result = $reference->delete();

            Log::channel('asnec-health')->info('Reference deleted', [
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