<?php

namespace Asnec\Comptabilite\App\Interfaces;

use Asnec\Comptabilite\App\Models\Entreprise;
use Illuminate\Database\Eloquent\Collection;

interface IEntrepriseService
{
    public function getAllEntreprises(): Collection;
    public function getEntrepriseById(int $id): ?Entreprise;
    public function createEntreprise(array $data): Entreprise;
    public function updateEntreprise(int $id, array $data): ?Entreprise;
    public function deleteEntreprise(int $id): bool;
    public function getActives(): Collection;
    public function toggleActif(int $id): ?Entreprise;
}

