<?php

namespace Asnec\Comptabilite\App\Interfaces;

interface IPlanComptableInstanceService
{
    public function getAllPlanComptableInstance(int $id = null);
    public function createPlanComptableInstance(array $data);
    public function updatePlanComptableInstance(array $data, int $id);
    public function getPlanComptableInstanceByNiveau(int $niveau);
    public function getPlanComptableInstanceByCode(string $code);
    public function getPlanComptableInstanceByCodePlanComptable(string $codePlanComptable);
    public function getPlanComptableInstanceByCodePlanComptableSys(string $codePlanComptableSys);
    public function getPlanComptableInstanceByModele(int $modeleId);
    public function getParents();
    public function getChildren();
    public function filterPlanComptableInstance(array $filters = []);
}

