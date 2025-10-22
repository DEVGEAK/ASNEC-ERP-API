<?php

namespace Asnec\Referentiels\App\Interfaces;

interface TypeActiviteTiersInterface
{
    public function getAllTypeActiviteTiers();
    public function getTypeActiviteTiers(int $id);
    public function createTypeActiviteTiers(array $data);
    public function updateTypeActiviteTiers(array $data, int $id);
    public function deleteTypeActiviteTiers(int $id);
}

