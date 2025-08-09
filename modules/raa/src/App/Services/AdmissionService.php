<?php

namespace Asnec\Raa\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Raa\App\Interfaces\AdmissionInterface;
use Asnec\Raa\App\Models\Admission;
use Illuminate\Support\Facades\Log;

class AdmissionService implements AdmissionInterface
{
    use AuthUserTrait;

    public array $relations = [
        'reception',
        'patient.personne',
        'created_by',
    ];

    public function getAdmissionsByDepartment()
    {
        try {            
            $query = Admission::with($this->relations)
            ->where("department_id", $this->getDepartmentId())
            ->where("type_admission", "Ordinaire")
            ->whereHas('reception', function ($q) {
                $q->where('traite', 0);
            })
            ->whereDate('created_at', today())
            ->orderBy('created_at', 'desc')
            ->get();
            return $query;
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function show($id)
    {
        try {
            return Admission::with($this->relations)->findOrFail($id);
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error("Erreur lors de la récupération de l'admission : ".$id);
            throw $e;
        }
    }
} 