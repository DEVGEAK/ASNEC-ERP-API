<?php

namespace Asnec\Consultations\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Consultations\App\Interfaces\DiagnostiqueConsultationInterface;
use Asnec\Consultations\App\Models\DiagnostiqueConsultation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DiagnostiqueConsultationService implements DiagnostiqueConsultationInterface
{
    use AuthUserTrait;

    public array $relations = [
        'consultation',
        'pathologie',
        'created_by',
        'updated_by'
    ];

    public function getAllDiagnostiques()
    {
        try {
            $diagnostiques = DiagnostiqueConsultation::with($this->relations)
                ->orderByDesc('created_at')
                ->get();
            return $diagnostiques;
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function getDiagnostiqueById(int $id)
    {
        try {
            $diagnostique = DiagnostiqueConsultation::with($this->relations)->findOrFail($id);
            return $diagnostique;
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function createDiagnostique(array $data)
    {
        DB::beginTransaction();
        try {
            Log::channel('asnec-health')->info('Creating diagnostique consultation', ['data' => $data]);

            $diagnostique = DiagnostiqueConsultation::create([
                'pathologie_id' => $data['pathologie_id'],
                'consultation_id' => $data['consultation_id'],
                'statut_examen' => $data['statut_examen'] ?? 'indetermine',
                'date_resultat' => $data['date_resultat'] ?? null,
                'observations' => $data['observations'] ?? null,
                'recommandations' => $data['recommandations'] ?? null,
                'gravite' => $data['gravite'] ?? null,
                'created_by' => $this->getAuthenticatedUserId(),
            ]);

            DB::commit();
            
            // Charger les relations pour le retour
            $diagnostique;
            
            Log::channel('asnec-health')->info('Diagnostique consultation created successfully', ['id' => $diagnostique->id]);
            return $diagnostique;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function updateDiagnostique(array $data, int $id)
    {
        DB::beginTransaction();
        try {
            Log::channel('asnec-health')->info('Updating diagnostique consultation', ['id' => $id, 'data' => $data]);

            $diagnostique = DiagnostiqueConsultation::findOrFail($id);
            
            $diagnostique->update([
                'pathologie_id' => $data['pathologie_id'],
                'consultation_id' => $data['consultation_id'],
                'statut_examen' => $data['statut_examen'] ?? $diagnostique->statut_examen,
                'date_resultat' => $data['date_resultat'] ?? $diagnostique->date_resultat,
                'observations' => $data['observations'] ?? $diagnostique->observations,
                'recommandations' => $data['recommandations'] ?? $diagnostique->recommandations,
                'gravite' => $data['gravite'] ?? $diagnostique->gravite,
                'updated_by' => $this->getAuthenticatedUserId(),
            ]);

            DB::commit();
            
            // Charger les relations pour le retour
            $diagnostique->load($this->relations);
            
            Log::channel('asnec-health')->info('Diagnostique consultation updated successfully', ['id' => $diagnostique->id]);
            return $diagnostique;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function deleteDiagnostique(int $id)
    {
        DB::beginTransaction();
        try {
            Log::channel('asnec-health')->info('Deleting diagnostique consultation', ['id' => $id]);

            $diagnostique = DiagnostiqueConsultation::findOrFail($id);
            $diagnostique->delete();

            DB::commit();
            
            Log::channel('asnec-health')->info('Diagnostique consultation deleted successfully', ['id' => $id]);
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }
}
