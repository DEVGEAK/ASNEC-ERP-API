<?php

namespace Asnec\Budgetaire\App\Interfaces;

interface DocumentStrategiqueInterface
{
    public function createDocumentStrategique(array $data);
    public function createElementsForPAS(int $documentId, array $axes);
    public function createElementsForCTGMOF(int $documentId, array $objectifs);
    public function createElementsForPTAP(int $documentId, array $actions);
} 