<?php

namespace Asnec\Referentiels\App\Interfaces;

interface CategoryBienServiceInterface
{
    public function getAllCategories(int $id = null);
    public function createCategory(array $data);
    public function updateCategory(array $data, int $id);
    public function getActiveCategories();
    public function filterCategories(array $filters = []);
    public function getCategoriesByType(string $type);
    public function getCategoriesByParent(int $parentId = null);
    public function getCategoriesByPrestation(int $prestationId);
}