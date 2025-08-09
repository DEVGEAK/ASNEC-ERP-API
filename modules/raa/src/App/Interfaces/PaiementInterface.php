<?php

namespace Asnec\Raa\App\Interfaces;

interface PaiementInterface
{

    public function createPaiement(array $paiementData, array $prestations): array;
    /*public function updatePaiement(int $id, array $data);
    public function deletePaiement(int $id);
    public function searchPaiements(array $data);
    public function getAllPaiements(int $id = null);*/
}
