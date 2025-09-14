<?php

namespace Asnec\Budget\App\Interfaces;

use Illuminate\Database\Eloquent\Collection;

interface ExercicesInterface
{
    public function getAllExercices(int $id = null): mixed;
    public function createExercices(array $data): mixed;
    public function updateExercices(array $data, int $id): mixed;
    public function deleteExercices(int $id): mixed;
    public function filterExercices(array $filters = []): Collection;
    public function getStats(int $id): array;
}