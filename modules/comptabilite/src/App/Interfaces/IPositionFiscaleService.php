<?php

namespace Asnec\Comptabilite\App\Interfaces;

interface IPositionFiscaleService
{
    public function all();
    public function find($id);
    public function create(array $data);
    public function update($id, array $data);
    public function delete($id);
    public function getActives();
    public function getByEntreprise($entrepriseId);
    public function getByType($type);
    public function toggleActif($id);
}
