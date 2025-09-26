<?php

namespace Asnec\Referentiels\App\Http\Services;

class PermissionFormatter
{
    public function restructurePermissions($permissions): array
    {
        $restructured = [];
        $parentMap = [];

        // Première passe : identifier les parents et créer la structure de base
        foreach ($permissions as $permission) {
            if ($permission['parent'] === null) {
                $parentMap[$permission['id']] = [
                    'name' => $permission['name'],
                    'permissions' => []
                ];
            }
        }

        // Deuxième passe : ajouter les enfants à leurs parents respectifs
        foreach ($permissions as $permission) {
            if ($permission['parent'] !== null && isset($parentMap[$permission['parent']])) {
                $parentMap[$permission['parent']]['permissions'][] = [
                    'id' => $permission['id'],
                    'name' => $permission['name'],
                    'slug' => $permission['slug'],
                    'status' => $permission['status'],
                ];
            }
        }

        // Convertir la map en tableau final
        foreach ($parentMap as $parent) {
            $restructured[] = $parent;
        }

        return $restructured;
    }
}