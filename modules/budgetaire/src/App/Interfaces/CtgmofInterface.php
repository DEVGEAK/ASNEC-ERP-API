<?php

namespace Asnec\Budgetaire\App\Interfaces;

interface CtgmofInterface
{
    public function getAllCtgmof();
    public function getCtgmofById(int $id);
    public function createCtgmof(array $data);
    public function updateCtgmof(array $data, int $id);
    public function deleteCtgmof(int $id);
    public function createObjectif(int $documentId, array $objectif);
    public function attachRessources(int $objectifId, array $ressources);
} 