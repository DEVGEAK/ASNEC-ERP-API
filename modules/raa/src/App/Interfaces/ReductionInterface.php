<?php

namespace Asnec\Raa\App\Interfaces;

interface ReductionInterface
{
    public function getAllReductions();
    public function createReduction(array $reduction, array $prestations): array;
    public function updateReduction(int $id, array $reduction, array $prestations): array;
    public function approvalReduction(int $id, ?string $motifAcceptation = null): array;
    public function rejectReduction(int $id, string $motifRefus): array;
    public function deleteReduction(int $id): bool;
}
