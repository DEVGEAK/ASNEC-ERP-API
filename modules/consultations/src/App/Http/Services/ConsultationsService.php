<?php

namespace Asnec\Consultations\App\Http\Services;

use Asnec\Consultations\App\Models\Consultations;
use Exception;

class ConsultationsService
{
    /**
     * Formate les données pour la création ou mise à jour
     */
    public function formatData(array $data): array
    {
        return [
            'name' => $data['name'] ?? null,
            'description' => $data['description'] ?? null,
            'status' => $data['status'] ?? 'active',
            'created_by' => $data['created_by'] ?? null,
            'updated_by' => $data['updated_by'] ?? null,
        ];
    }

    /**
     * Valide les données métier
     */
    public function validateBusinessRules(array $data): bool
    {
        // Ajouter ici les règles de validation métier
        return true;
    }
}
