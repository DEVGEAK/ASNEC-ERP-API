<?php

namespace Asnec\Etablissement\App\Interfaces;

interface ClasseInterface
{
    public function getAllClasses(int $id = null);
    public function createClasse(array $data);
    public function updateClasse(array $data, int $id);
    public function deleteClasse(int $id);
    public function getClassesByDepartment(int $departmentId);
    public function getClassesByNiveau(int $niveauId);
    public function getActiveClasses();
    public function getElevesByClasse(int $classeId);
}

