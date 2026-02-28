<?php

namespace Asnec\Crm\App\Services;

use Asnec\Crm\App\Interfaces\ILeadRuleService;
use Asnec\Crm\App\Interfaces\LeadInterface;
use Exception;

class LeadRuleService implements ILeadRuleService
{
    public function __construct(
        protected LeadInterface $leadService
    ) {
    }

    public function getLeadOrFailIfLost(int $leadId, string $message)
    {
        $lead = $this->leadService->getLead($leadId);

        if ($lead->etat_lead === 'PERDU') {
            throw new Exception($message);
        }

        return $lead;
    }
}
