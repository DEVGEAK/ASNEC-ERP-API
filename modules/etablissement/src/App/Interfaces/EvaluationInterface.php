<?php

namespace Asnec\Etablissement\App\Interfaces;

interface EvaluationInterface
{
    public function getAllEvaluations(int $id = null);
    public function createEvaluation(array $data);
    public function updateEvaluation(array $data, int $id);
    public function deleteEvaluation(int $id);
}

