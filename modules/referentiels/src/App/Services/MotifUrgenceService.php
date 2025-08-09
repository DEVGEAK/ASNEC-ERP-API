<?php

namespace Asnec\Referentiels\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Interfaces\MotifUrgenceInterface;
use Asnec\Referentiels\App\Models\MotifUrgence;
use Asnec\Facades\ASNEC;
use Illuminate\Support\Str;

class MotifUrgenceService implements MotifUrgenceInterface
{
    use AuthUserTrait;

    public function getAllMotifUrgences()
    {
        return MotifUrgence::with(['created_by', 'updated_by', 'delete_by'])->get();
    }

    public function getMotifUrgence(int $id)
    {
        return MotifUrgence::with(['created_by', 'updated_by', 'delete_by'])->findOrFail($id);
    }

    public function createMotifUrgence(array $data)
    {
        $motifUrgenceData = array_merge($data, [
            'code_motif_urgence_sys' => ASNEC::generateUniqueCode(
                model: new MotifUrgence(),
                column: 'code_motif_urgence_sys',
                prefix: 'MOU',
                length: 10
            ),
            'created_by' => $this->getAuthenticatedUserId(),
            'slug' => Str::slug($data['name']),
        ]);

        return MotifUrgence::create($motifUrgenceData);
    }

    public function updateMotifUrgence(array $data, int $id)
    {
        $motifUrgence = MotifUrgence::findOrFail($id);
        
        $updateData = array_merge($data, [
            'updated_by' => $this->getAuthenticatedUserId(),
            'slug' => Str::slug($data['name']),
        ]);

        $motifUrgence->update($updateData);

        return $motifUrgence->fresh(['created_by', 'updated_by', 'delete_by']);
    }

    public function deleteMotifUrgence(int $id)
    {
        $motifUrgence = MotifUrgence::findOrFail($id);
        $motifUrgence->update(['delete_by' => $this->getAuthenticatedUserId()]);
        $motifUrgence->delete();

        return $motifUrgence;
    }
}