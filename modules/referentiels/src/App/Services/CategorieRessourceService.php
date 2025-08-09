<?php

namespace Asnec\Referentiels\App\Services;

use Asnec\Referentiels\App\Interfaces\CategorieRessourceInterface;
use Asnec\Referentiels\App\Models\CategorieRessource;
use Illuminate\Support\Str;

class CategorieRessourceService implements CategorieRessourceInterface
{
    public function getAllCategories()
    {
        return CategorieRessource::all();
    }

    public function getCategoryById($id)
    {
        return CategorieRessource::findOrFail($id);
    }

    public function createCategory(array $data)
    {
        $data['slug'] = Str::slug($data['name']);
        return CategorieRessource::create($data);
    }

    public function updateCategory($id, array $data)
    {
        $category = CategorieRessource::findOrFail($id);
        if (isset($data['name'])) {
            $data['slug'] = Str::slug($data['name']);
        }
        $category->update($data);
        return $category;
    }

    public function deleteCategory($id)
    {
        $category = CategorieRessource::findOrFail($id);
        return $category->delete();
    }
} 