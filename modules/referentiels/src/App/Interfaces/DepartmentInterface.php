<?php

namespace Asnec\Referentiels\App\Interfaces;

interface DepartmentInterface
{
    public function getAllDepartments(int $id = null);
    public function createDepartment(array $data);
    public function updateDepartment(array $data, int $id);
    public function getAllAssureurs();
    public function getAllPartenairesPrescripteurs();
    public function getDepartmentModuleAcceuil();
    public function getDepartmentsByType(string $type);
    public function toggleStatusSystem(int $id);
}
