<?php

namespace Asnec\Referentiels\App\Interfaces;

interface ServiceInterface
{
    public function getAllServices(int $id = null);
    public function createService(array $data);
    public function updateService(array $data, int $id);
    public function getActiveServices();
    public function filterServices(array $filters = []);
    public function getServicesByCategory(int $categoryId);
    public function getServicesByDestination(bool $destineVente);
}