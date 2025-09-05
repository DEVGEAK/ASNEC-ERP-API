<?php

namespace Asnec\Budget\App\Interfaces;

interface VersionPlanComptableInterface
{
    public function getAllVersionPlanComptable(int $id = null);
    public function createVersionPlanComptable(array $data);
    public function updateVersionPlanComptable(array $data, int $id);
    public function getVersionPlanComptableByName(string $name);
    public function getVersionPlanComptableByCodeVersion(string $code);
    public function getVersionPlanComptableByCodeVersionSys(string $code);
    public function filterVersionPlanComptable(array $filters = []);
}