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
        'prescriptionSoins.soin',
        'prescriptionExamens.examen',
        'diagnostiques.pathologie',
        'hypotheses.pathologie',
        'plaintes.plainte',
        'symptomes.symptome',
        'ordonnances.prestation',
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