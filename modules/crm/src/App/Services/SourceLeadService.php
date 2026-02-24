<?php

namespace Asnec\Crm\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Crm\App\Interfaces\SourceLeadInterface;
use Asnec\Crm\App\Models\SourceLead;
use Asnec\Facades\ASNEC;
use Illuminate\Support\Str;

class SourceLeadService implements SourceLeadInterface
{
    use AuthUserTrait;

    public function getAllSourceLeads()
    {
        return SourceLead::with(['created_by', 'updated_by', 'delete_by'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    public function getSourceLead(int $id)
    {
        return SourceLead::with(['created_by', 'updated_by', 'delete_by'])->findOrFail($id);
    }

    public function createSourceLead(array $data)
    {
        $sourceLeadData = array_merge($data, [
            'code_source_lead_sys' => ASNEC::generateUniqueCode(
                model: new SourceLead(),
                column: 'code_source_lead_sys',
                prefix: 'SL',
                length: 10
            ),
            'created_by' => $this->getAuthenticatedUserId(),
            'slug' => Str::slug($data['name']),
        ]);

        return SourceLead::create($sourceLeadData);
    }

    public function updateSourceLead(array $data, int $id)
    {
        $sourceLead = SourceLead::findOrFail($id);
        
        $updateData = array_merge($data, [
            'updated_by' => $this->getAuthenticatedUserId(),
            'slug' => Str::slug($data['name']),
        ]);

        $sourceLead->update($updateData);

        return $sourceLead->fresh(['created_by', 'updated_by', 'delete_by']);
    }

    public function deleteSourceLead(int $id)
    {
        $sourceLead = SourceLead::findOrFail($id);
        $sourceLead->update(['delete_by' => $this->getAuthenticatedUserId()]);
        $sourceLead->delete();

        return $sourceLead;
    }
}


