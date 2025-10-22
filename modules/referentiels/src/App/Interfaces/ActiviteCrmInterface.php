<?php

namespace Asnec\Referentiels\App\Interfaces;

interface ActiviteCrmInterface
{
    public function getAllActivites();
    public function getActivite(int $id);
    public function createActivite(array $data);
    public function updateActivite(array $data, int $id);
    public function deleteActivite(int $id);
    public function getActivitesByTiers(int $tiersId);
    public function getActivitesByLead(int $leadId);
    public function getActivitesByOpportunite(int $opportuniteId);
}
