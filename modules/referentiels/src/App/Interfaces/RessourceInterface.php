<?php

namespace Asnec\Referentiels\App\Interfaces;

interface RessourceInterface
{
    public function getAllRessources();
    public function getRessourceById($id);
    public function createRessource(array $data);
    public function updateRessource($id, array $data);
    public function deleteRessource($id);
} 