<?php

namespace Asnec\Comptabilite\App\Interfaces;

interface ITaxeService
{
    public function all(array $filters = []): array;
    public function show(int $id): ?object;
    public function store(array $data): object;
    public function update(int $id, array $data): object;
    public function destroy(int $id): bool;
    public function getActifs(): array;
    public function byEntreprise(int $entrepriseId): array;
    public function byTypeTaxe(int $typeTaxeId): array;
    public function toggleStatut(int $id): object;
}

