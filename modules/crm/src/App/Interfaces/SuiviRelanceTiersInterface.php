<?php

namespace Asnec\Crm\App\Interfaces;

interface SuiviRelanceTiersInterface
{
    public function getAllSuiviRelances();
    public function getSuiviRelance(int $id);
    public function createSuiviRelance(array $data);
    public function updateSuiviRelance(array $data, int $id);
    public function deleteSuiviRelance(int $id);
    public function getRelancesByTiers(int $tiersId);
    public function getRelancesByLead(int $leadId);
    public function getRelancesByOpportunite(int $opportuniteId);
    public function getRelancesDuJour(string $date);
}


