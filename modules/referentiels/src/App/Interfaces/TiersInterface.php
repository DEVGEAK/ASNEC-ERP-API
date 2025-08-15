<?php

namespace Asnec\Referentiels\App\Interfaces;

interface TiersInterface
{
    public function getAllTiers(int $id = null);
    public function createTiers(array $data);
    public function updateTiers(array $data, int $id);
    public function getTiersByType(string $type);
    public function getActiveTiers();
    public function getClients();
    public function getProspects();
    public function getFournisseurs();
    public function filterTiers(array $filters = []);
}