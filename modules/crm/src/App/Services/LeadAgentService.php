<?php

namespace Asnec\Crm\App\Services;

use Asnec\Crm\App\Interfaces\LeadAgentInterface;
use Asnec\Crm\App\Models\LeadAgent;

class LeadAgentService implements LeadAgentInterface
{
    public function getAllLeadAgents()
    {
        return LeadAgent::with(['lead', 'agent', 'created_by', 'updated_by'])->get();
    }
}


