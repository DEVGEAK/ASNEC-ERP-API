<?php

namespace Asnec\Referentiels\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Interfaces\MotifReferenceInterface;
use Asnec\Referentiels\App\Models\MotifReference;
use Asnec\Facades\ASNEC;
use Illuminate\Support\Str;

class MotifReferenceService implements MotifReferenceInterface
{
    use AuthUserTrait;

    public function getAllMotifReferences()
    {
        return MotifReference::with(['created_by', 'updated_by', 'delete_by'])->get();
    }

    public function getMotifReference(int $id)
    {
        return MotifReference::with(['created_by', 'updated_by', 'delete_by'])->findOrFail($id);
    }

    public function createMotifReference(array $data)
    {
        $motifReferenceData = array_merge($data, [
            'code_motif_reference_sys' => ASNEC::generateUniqueCode(
                model: new MotifReference(),
                column: 'code_motif_reference_sys',
                prefix: 'MOR',
                length: 10
            ),
            'created_by' => $this->getAuthenticatedUserId(),
            'slug' => Str::slug($data['name']),
        ]);

        return MotifReference::create($motifReferenceData);
    }

    public function updateMotifReference(array $data, int $id)
    {
        $motifReference = MotifReference::findOrFail($id);
        
        $updateData = array_merge($data, [
            'updated_by' => $this->getAuthenticatedUserId(),
            'slug' => Str::slug($data['name']),
        ]);

        $motifReference->update($updateData);

        return $motifReference->fresh(['created_by', 'updated_by', 'delete_by']);
    }

    public function deleteMotifReference(int $id)
    {
        $motifReference = MotifReference::findOrFail($id);
        $motifReference->update(['delete_by' => $this->getAuthenticatedUserId()]);
        $motifReference->delete();

        return $motifReference;
    }
}