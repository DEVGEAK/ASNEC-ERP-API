<?php

namespace Asnec\Ventes\App\Interfaces;

interface DevisInterface
{
    public function getAllDevis(int $id = null);
    public function createDevis(array $data);
    public function updateDevis(array $data, int $id);
    public function getDevisByStatus(string $status);
    public function getDevisEnAttente();
    public function getDevisValides();
    public function filterDevis(array $filters = []);
    public function getDevisWithFilters(array $filters = [], int $perPage = 20);
    public function confirmerDevis(int $id);
}
