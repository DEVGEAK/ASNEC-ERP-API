<?php

namespace Asnec\Etablissement\App\Interfaces;

interface InscriptionInterface
{
    public function getAllInscriptions(int $id = null);
    public function createInscription(array $data);
    public function updateInscription(array $data, int $id);
    public function showInscription(int $id);
}

