<?php

namespace Asnec\Referentiels\App\Services;

use Asnec\Referentiels\App\Interfaces\RessourceInterface;
use Asnec\Referentiels\App\Models\Ressource;
use Illuminate\Support\Str;

class RessourceService implements RessourceInterface
{
    public function getAllRessources()
    {
        return Ressource::with('categorie_ressource')->get();
    }

    public function getRessourceById($id)
    {
        return Ressource::with('categorie_ressource')->findOrFail($id);
    }

    public function createRessource(array $data)
    {
        $data['slug'] = Str::slug($data['name']);
        return Ressource::create($data);
    }

    public function updateRessource($id, array $data)
    {
        $ressource = Ressource::findOrFail($id);
        if (isset($data['name'])) {
            $data['slug'] = Str::slug($data['name']);
        }
        $ressource->update($data);
        return $ressource;
    }

    public function deleteRessource($id)
    {
        $ressource = Ressource::findOrFail($id);
        return $ressource->delete();
    }
} 