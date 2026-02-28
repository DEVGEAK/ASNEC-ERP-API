<?php

namespace Asnec\Crm\App\Interfaces;

interface LeadInterface
{
    public function getAllLeads();
    public function getLeadsWithFilters(array $filters = [], int $perPage = 20);
    public function getLead(int $id);
    public function createLead(array $data);
    public function updateLead(array $data, int $id);
    public function deleteLead(int $id);
    public function assignAgents(int $leadId, array $agentIds);
    public function syncAgents(int $leadId, array $agentIds);
    public function removeAgent(int $leadId, int $agentId);
    public function getLeadAgents(int $leadId);
}


