<?php

namespace Asnec\Referentiels\App\Interfaces;

interface SecteurActiviteTiersInterface
{
    public function getAllSecteurActiviteTiers();
    public function getSecteurActiviteTiers(int $id);
    public function createSecteurActiviteTiers(array $data);
    public function updateSecteurActiviteTiers(array $data, int $id);
    public function deleteSecteurActiviteTiers(int $id);
}

