<?php

namespace Asnec\Comptabilite\App\Interfaces;

interface IRegimeTvaService
{
    public function all();
    public function find($id);
    public function create(array $data);
    public function update($id, array $data);
    public function delete($id);
    public function getActifs();
    public function getByCode($code);
    public function toggleActif($id);
}
