<?php

namespace Asnec\Referentiels\App\Interfaces;

interface SourceLeadInterface
{
    public function getAllSourceLeads();
    public function getSourceLead(int $id);
    public function createSourceLead(array $data);
    public function updateSourceLead(array $data, int $id);
    public function deleteSourceLead(int $id);
}

