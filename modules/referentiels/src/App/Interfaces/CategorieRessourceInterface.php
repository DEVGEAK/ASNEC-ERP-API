<?php

namespace Asnec\Referentiels\App\Interfaces;

interface CategorieRessourceInterface
{
    public function getAllCategories();
    public function getCategoryById($id);
    public function createCategory(array $data);
    public function updateCategory($id, array $data);
    public function deleteCategory($id);
} 