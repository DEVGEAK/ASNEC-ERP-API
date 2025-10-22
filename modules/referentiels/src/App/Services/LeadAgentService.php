<?php

namespace Asnec\Referentiels\App\Services;

use Asnec\Referentiels\App\Interfaces\LeadAgentInterface;
use Asnec\Referentiels\App\Models\LeadAgent;

class LeadAgentService implements LeadAgentInterface
{
    public function getAllLeadAgents()
    {
        return LeadAgent::with(['lead', 'agent', 'created_by', 'updated_by'])->get();
    }
}

