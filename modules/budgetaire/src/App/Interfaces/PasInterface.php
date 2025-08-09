<?php

namespace Asnec\Budgetaire\App\Interfaces;

interface PasInterface
{
    public function getAllPas();
    public function getPasById(int $id);
    public function createPas(array $data);
    public function updatePas(array $data, int $id);
    public function deletePas(int $id);
    public function createAxe(int $documentId, array $axe);
    public function createObjectif(int $axeId, array $objectif);
} 