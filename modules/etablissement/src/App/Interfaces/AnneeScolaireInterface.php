<?php

namespace Asnec\Etablissement\App\Interfaces;

interface AnneeScolaireInterface
{
    public function getAllAnneesScolaires(int $id = null);
    public function createAnneeScolaire(array $data);
    public function updateAnneeScolaire(array $data, int $id);
    public function deleteAnneeScolaire(int $id);
    public function getAnneesScolairesByDepartment(int $departmentId);
    public function getActiveAnneesScolaires();
}

