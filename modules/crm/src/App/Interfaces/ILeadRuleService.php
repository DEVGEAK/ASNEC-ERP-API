<?php

namespace Asnec\Crm\App\Interfaces;

interface ILeadRuleService
{
    public function getLeadOrFailIfLost(int $leadId, string $message);
}
