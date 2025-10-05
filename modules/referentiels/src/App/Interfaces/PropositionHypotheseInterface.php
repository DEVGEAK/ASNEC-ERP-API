<?php

namespace Asnec\Referentiels\App\Interfaces;

interface PropositionHypotheseInterface
{
    public function getAllPropositionHypotheses(int $id = null);
    public function createPropositionHypothese(array $data);
    public function updatePropositionHypothese(array $data, int $id);
    public function deletePropositionHypothese(int $id);
}
