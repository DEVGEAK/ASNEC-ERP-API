<?php

namespace Asnec\Crm\App\Interfaces;

interface EquipeInterface
{
    public function getAllEquipes();
    public function getEquipe(int $id);
    public function createEquipe(array $data);
    public function updateEquipe(array $data, int $id);
    public function deleteEquipe(int $id);
    public function assignAgents(int $equipeId, array $agentIds);
    public function removeAgent(int $equipeId, int $agentId);
    public function getEquipeAgents(int $equipeId);
    public function toggleStatus(int $id);
}
