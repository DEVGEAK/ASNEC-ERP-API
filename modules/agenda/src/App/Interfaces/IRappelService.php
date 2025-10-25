<?php

namespace Asnec\Agenda\App\Interfaces;

interface IRappelService
{
    public function getRappelsByEvenement(int $evenementId);
    public function createRappel(int $evenementId, array $data);
    public function updateRappel(int $id, array $data);
    public function deleteRappel(int $id);
    public function getRappelsAEnvoyer();
    public function marquerRappelEnvoye(int $id);
}

