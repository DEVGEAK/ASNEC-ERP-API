<?php

namespace Asnec\Referentiels\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Interfaces\AssistantConsultationInterface;
use Asnec\Referentiels\App\Models\AssistantConsultation;
use Asnec\Referentiels\App\Models\PropositionHypothese;
use Asnec\Referentiels\App\Models\Protocole;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AssistantConsultationService implements AssistantConsultationInterface
{
    use AuthUserTrait;

    public $relations = [
        'propositionHypotheses.pathologie',
        'propositionHypotheses.symptomes',
        'protocoles.sourceProtocole',
        'protocoles.versionProtocole',
        'protocoles.pathologie',
        'protocoles.prescriptions.prestation',
        'protocoles.examens.prestation',
        'protocoles.soins.prestation',
        'protocoles.medicamentsAlternatifs',
        'created_by',
        //'updated_by'
    ];

    /**
     * Get all assistant consultations or a specific one by ID
     * @param int|null $id
     * @return mixed
     */
    public function getAllAssistantConsultations(int $id = null): mixed
    {
        try {
            $query = AssistantConsultation::with($this->relations)
                ->orderBy('created_at', 'desc');
            
            if ($id) {
                return $query->findOrFail($id);
            }
            
            return $query->get();
        } catch (\Exception $e) {
            Log::error('Error in getAllAssistantConsultations: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Create a new assistant consultation with all related data
     * @param array $data
     * @return mixed
     */
    public function createAssistantConsultation(array $data): mixed
    {
        DB::beginTransaction();
        try {
            // 1. Create the assistant consultation
            $assistant = AssistantConsultation::create([
                'nom' => $data['nom'],
                'description' => $data['description'] ?? null,
                'actif' => $data['actif'] ?? true,
                'created_by' => $this->getAuthenticatedUserId(),
            ]);

            // 2. Create proposition hypothese if provided
            if (isset($data['pathologie_id']) && isset($data['symptomes'])) {
                $proposition = PropositionHypothese::create([
                    'nom' => $data['nom'],
                    'assistant_consultation_id' => $assistant->id,
                    'pathologie_id' => $data['pathologie_id'],
                    'type_presomption' => $data['type_presomption'] ?? 'MOYENNE',
                    'score_seuil' => $data['score_seuil'] ?? 2.00,
                    'actif' => true,
                ]);

                // 3. Attach symptomes
                foreach ($data['symptomes'] as $symptome) {
                    $proposition->symptomes()->attach($symptome['symptome_id'], [
                        'poids' => $symptome['poids'] ?? 1.00,
                        'presence_obligatoire' => $symptome['presence_obligatoire'] ?? false,
                        'ordre_importance' => $symptome['ordre_importance'] ?? 0,
                        'commentaire' => $symptome['commentaire'] ?? null,
                    ]);
                }
            }

            // 4. Create protocole if provided
            if (isset($data['pathologie_id'])) {
                $protocole = Protocole::create([
                    'nom' => $data['nom'],
                    'assistant_consultation_id' => $assistant->id,
                    'pathologie_id' => $data['pathologie_id'],
                    'source_id' => $data['source_id'] ?? null,
                    'version_protocole_id' => $data['version_protocole_id'] ?? null,
                    'actif' => true,
                ]);

                // 5. Create prescriptions (medications)
                if (isset($data['medicaments'])) {
                    foreach ($data['medicaments'] as $medicament) {
                        $protocole->prescriptions()->create([
                            'prestation_id' => $medicament['prestation_id'],
                            'posologie' => $medicament['posologie'] ?? null,
                            'duree_jours' => $medicament['duree_jours'] ?? null,
                            'voie_administration' => $medicament['voie_administration'] ?? 'ORALE',
                            'condition_prescription' => $medicament['condition_prescription'] ?? null,
                        ]);
                    }
                }

                // 6. Create examens
                if (isset($data['examens'])) {
                    foreach ($data['examens'] as $examen) {
                        $protocole->examens()->create([
                            'prestation_id' => $examen['prestation_id'],
                            'renseignements_cliniques' => $examen['renseignements_cliniques'] ?? null,
                            'indication' => $examen['indication'] ?? null,
                            'niveau_priorite' => $examen['niveau_priorite'] ?? 'NORMAL',
                            'ordre' => $examen['ordre'] ?? 0,
                        ]);
                    }
                }

                // 7. Create soins
                if (isset($data['soins'])) {
                    foreach ($data['soins'] as $soin) {
                        $protocole->soins()->create([
                            'prestation_id' => $soin['prestation_id'],
                            'instruction_specifique' => $soin['instruction_specifique'] ?? null,
                            'frequence_par_jour' => $soin['frequence_par_jour'] ?? null,
                            'duree_jours' => $soin['duree_jours'] ?? null,
                            'niveau_priorite' => $soin['niveau_priorite'] ?? 'NORMAL',
                            'ordre' => $soin['ordre'] ?? 0,
                        ]);
                    }
                }

                // 8. Attach medicaments alternatifs
                if (isset($data['medicaments_alternatifs'])) {
                    $protocole->medicamentsAlternatifs()->attach($data['medicaments_alternatifs']);
                }
            }

            DB::commit();

            // Load all relations
            return $assistant->load($this->relations);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error in createAssistantConsultation: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Update an existing assistant consultation
     * @param array $data
     * @param int $id
     * @return mixed
     */
    public function updateAssistantConsultation(array $data, int $id): mixed
    {
        DB::beginTransaction();
        try {
            $assistant = AssistantConsultation::findOrFail($id);

            // 1. Update the assistant consultation
            $assistant->update([
                'nom' => $data['nom'],
                'description' => $data['description'] ?? null,
                'actif' => $data['actif'] ?? $assistant->actif,
                'updated_by' => $this->getAuthenticatedUserId(),
            ]);

            // 2. Update or create proposition hypothese
            if (isset($data['pathologie_id']) && isset($data['symptomes'])) {
                $proposition = $assistant->propositionHypotheses()->first();
                
                if ($proposition) {
                    // Update existing proposition
                    $proposition->update([
                        'nom' => $data['nom'],
                        'pathologie_id' => $data['pathologie_id'],
                        'type_presomption' => $data['type_presomption'] ?? $proposition->type_presomption,
                        'score_seuil' => $data['score_seuil'] ?? $proposition->score_seuil,
                    ]);
                } else {
                    // Create new proposition
                    $proposition = PropositionHypothese::create([
                        'nom' => $data['nom'],
                        'assistant_consultation_id' => $assistant->id,
                        'pathologie_id' => $data['pathologie_id'],
                        'type_presomption' => $data['type_presomption'] ?? 'MOYENNE',
                        'score_seuil' => $data['score_seuil'] ?? 2.00,
                        'actif' => true,
                    ]);
                }

                // 3. Sync symptomes
                $symptomesData = [];
                foreach ($data['symptomes'] as $symptome) {
                    $symptomesData[$symptome['symptome_id']] = [
                        'poids' => $symptome['poids'] ?? 1.00,
                        'presence_obligatoire' => $symptome['presence_obligatoire'] ?? false,
                        'ordre_importance' => $symptome['ordre_importance'] ?? 0,
                        'commentaire' => $symptome['commentaire'] ?? null,
                    ];
                }
                $proposition->symptomes()->sync($symptomesData);
            }

            // 4. Update or create protocole
            if (isset($data['pathologie_id'])) {
                $protocole = $assistant->protocoles()->first();
                
                if ($protocole) {
                    // Update existing protocole
                    $protocole->update([
                        'nom' => $data['nom'],
                        'pathologie_id' => $data['pathologie_id'],
                        'source_id' => $data['source_id'] ?? $protocole->source_id,
                        'version_protocole_id' => $data['version_protocole_id'] ?? $protocole->version_protocole_id,
                    ]);
                } else {
                    // Create new protocole
                    $protocole = Protocole::create([
                        'nom' => $data['nom'],
                        'assistant_consultation_id' => $assistant->id,
                        'pathologie_id' => $data['pathologie_id'],
                        'source_id' => $data['source_id'] ?? null,
                        'version_protocole_id' => $data['version_protocole_id'] ?? null,
                        'actif' => true,
                    ]);
                }

                // 5. Update prescriptions
                if (isset($data['medicaments'])) {
                    $protocole->prescriptions()->delete();
                    foreach ($data['medicaments'] as $medicament) {
                        $protocole->prescriptions()->create([
                            'prestation_id' => $medicament['prestation_id'],
                            'posologie' => $medicament['posologie'] ?? null,
                            'duree_jours' => $medicament['duree_jours'] ?? null,
                            'voie_administration' => $medicament['voie_administration'] ?? 'ORALE',
                            'condition_prescription' => $medicament['condition_prescription'] ?? null,
                        ]);
                    }
                }

                // 6. Update examens
                if (isset($data['examens'])) {
                    $protocole->examens()->delete();
                    foreach ($data['examens'] as $examen) {
                        $protocole->examens()->create([
                            'prestation_id' => $examen['prestation_id'],
                            'renseignements_cliniques' => $examen['renseignements_cliniques'] ?? null,
                            'indication' => $examen['indication'] ?? null,
                            'niveau_priorite' => $examen['niveau_priorite'] ?? 'NORMAL',
                            'ordre' => $examen['ordre'] ?? 0,
                        ]);
                    }
                }

                // 7. Update soins
                if (isset($data['soins'])) {
                    $protocole->soins()->delete();
                    foreach ($data['soins'] as $soin) {
                        $protocole->soins()->create([
                            'prestation_id' => $soin['prestation_id'],
                            'instruction_specifique' => $soin['instruction_specifique'] ?? null,
                            'frequence_par_jour' => $soin['frequence_par_jour'] ?? null,
                            'duree_jours' => $soin['duree_jours'] ?? null,
                            'niveau_priorite' => $soin['niveau_priorite'] ?? 'NORMAL',
                            'ordre' => $soin['ordre'] ?? 0,
                        ]);
                    }
                }

                // 8. Sync medicaments alternatifs
                if (isset($data['medicaments_alternatifs'])) {
                    $protocole->medicamentsAlternatifs()->sync($data['medicaments_alternatifs']);
                }
            }

            DB::commit();

            // Load all relations
            return $assistant->load($this->relations);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error in updateAssistantConsultation: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Delete an assistant consultation
     * @param int $id
     * @return bool
     */
    public function deleteAssistantConsultation(int $id): bool
    {
        try {
            $assistant = AssistantConsultation::findOrFail($id);
            return $assistant->delete();
        } catch (\Exception $e) {
            Log::error('Error in deleteAssistantConsultation: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Toggle the actif status of an assistant consultation
     * @param int $id
     * @return mixed
     */
    public function toggleActif(int $id): mixed
    {
        try {
            $assistant = AssistantConsultation::findOrFail($id);
            $assistant->actif = !$assistant->actif;
            $assistant->updated_by = $this->getAuthenticatedUserId();
            $assistant->save();
            
            return $assistant->load($this->relations);
        } catch (\Exception $e) {
            Log::error('Error in toggleActif: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get only active assistant consultations
     * @return Collection
     */
    public function getActiveAssistantConsultations(): Collection
    {
        try {
            return AssistantConsultation::with($this->relations)
                ->actif()
                ->orderBy('created_at', 'desc')
                ->get();
        } catch (\Exception $e) {
            Log::error('Error in getActiveAssistantConsultations: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Search assistant consultations
     * @param string $search
     * @return Collection
     */
    public function searchAssistantConsultations(string $search): Collection
    {
        try {
            return AssistantConsultation::with($this->relations)
                ->search($search)
                ->orderBy('created_at', 'desc')
                ->get();
        } catch (\Exception $e) {
            Log::error('Error in searchAssistantConsultations: ' . $e->getMessage());
            throw $e;
        }
    }
}

