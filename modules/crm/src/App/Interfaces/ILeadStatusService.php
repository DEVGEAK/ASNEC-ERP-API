<?php

namespace Asnec\Crm\App\Interfaces;

interface ILeadStatusService
{
    public function changeStatus(int $leadId, array $data);
}
