<?php

namespace Asnec\Referentiels\App\Interfaces;

interface CategoryArticleInterface
{
    public function getAllCategories(int $id = null);
    public function createCategory(array $data);
    public function updateCategory(array $data, int $id);
    public function getActiveCategories();
    public function filterCategories(array $filters = []);
}