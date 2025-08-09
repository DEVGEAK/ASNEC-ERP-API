<?php

namespace Asnec\Budgetaire\App\Interfaces;

interface PtapInterface
{
    public function getAllPtap();
    public function getPtapById(int $id);
    public function getAllElementAction();
    public function getAllElementActionById(int $id);
    public function createPtap(array $data);
    public function updatePtap(array $data, int $id);
    public function deletePtap(int $id);
    public function createAction(int $documentId, array $action);
    public function attachRessources(int $actionId, array $ressources);
}
