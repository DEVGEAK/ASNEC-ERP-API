<?php

namespace Asnec\Etablissement\App\Interfaces;

interface EleveInterface
{
    public function getAllEleves(int $id = null);
    public function showEleve(int $id);
}

