<?php

namespace Asnec\Comptabilite\App\Interfaces;

interface IPlanComptableService
{
    public function getAllPlanComptable(int $id = null);
    public function createPlanComptable(array $data);
    public function updatePlanComptable(array $data, int $id);
    public function getPlanComptableByNiveau(int $niveau);
    public function getPlanComptableByCode(string $code);
    public function getPlanComptableByCodePlanComptable(string $codePlanComptable);
    public function getPlanComptableByCodePlanComptableSys(string $codePlanComptableSys);
    public function getParents();
    public function getChildren();
    public function filterPlanComptable(array $filters = []);
}

