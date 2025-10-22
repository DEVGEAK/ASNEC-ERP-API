<?php

namespace App\Interfaces;

interface AgentInterface
{
    public function getAllAgents();
    public function getAgent(int $id);
    public function createAgent(array $data);
    public function updateAgent(array $data, int $id);
    public function deleteAgent(int $id);
}

