<?php

namespace Asnec\Referentiels\App\Interfaces;

interface PathologieInterface
{
    public function getAllPathologies(int $id = null);

    public function getPathologieServices();
    public function createPathologie(array $data);
    public function updatePathologie(array $data, int $id);
    public function deletePathologie(int $id);
}
