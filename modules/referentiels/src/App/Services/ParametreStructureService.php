<?php

namespace Asnec\Referentiels\App\Services;

use Asnec\Referentiels\App\Interfaces\IParametreStructureService;
use Asnec\Referentiels\App\Models\ParametreStructure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ParametreStructureService implements IParametreStructureService
{
    /**
     * Récupère tous les paramètres de structure avec filtres optionnels
     */
    public function getAllParametresStructure(array $filters = []): array
    {
        $query = ParametreStructure::query();

        // Recherche globale
        if (!empty($filters['search'])) {
            $query->search($filters['search']);
        }

        // Filtre par type
        if (!empty($filters['type_structure'])) {
            $query->ofType($filters['type_structure']);
        }

        // Filtre par ville
        if (!empty($filters['ville'])) {
            $query->inCity($filters['ville']);
        }

        // Filtre par statut actif
        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $query->where('is_active', (bool)$filters['is_active']);
        }

        // Filtre par structure principale
        if (isset($filters['is_principale']) && $filters['is_principale'] !== '') {
            $query->where('is_principale', (bool)$filters['is_principale']);
        }

        return $query->orderBy('nom_structure', 'asc')->get()->toArray();
    }

    /**
     * Récupère un paramètre de structure par son ID
     */
    public function getParametreStructureById(int $id): ?object
    {
        $parametre = ParametreStructure::find($id);
        
        return $parametre ? (object)$parametre->toArray() : null;
    }

    /**
     * Crée un nouveau paramètre de structure
     */
    public function createParametreStructure(array $data): object
    {
        DB::beginTransaction();
        try {
            // Si c'est une structure principale, désactiver les autres
            if (!empty($data['is_principale']) && $data['is_principale']) {
                ParametreStructure::where('is_principale', true)
                    ->update(['is_principale' => false]);
            }

            // Gérer l'upload du logo si présent
            if (!empty($data['logo']) && is_file($data['logo'])) {
                $logoPath = $data['logo']->store('logos/structures', 'public');
                $data['logo'] = $logoPath;
            }

            $parametre = ParametreStructure::create($data);

            DB::commit();
            return (object)$parametre->fresh()->toArray();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Met à jour un paramètre de structure
     */
    public function updateParametreStructure(int $id, array $data): object
    {
        DB::beginTransaction();
        try {
            $parametre = ParametreStructure::findOrFail($id);

            // Si c'est une structure principale, désactiver les autres
            if (!empty($data['is_principale']) && $data['is_principale']) {
                ParametreStructure::where('is_principale', true)
                    ->where('id', '!=', $id)
                    ->update(['is_principale' => false]);
            }

            // Gérer l'upload du logo si présent
            if (!empty($data['logo']) && is_file($data['logo'])) {
                // Supprimer l'ancien logo
                if ($parametre->logo) {
                    Storage::disk('public')->delete($parametre->logo);
                }

                $logoPath = $data['logo']->store('logos/structures', 'public');
                $data['logo'] = $logoPath;
            }

            $parametre->update($data);

            DB::commit();
            return (object)$parametre->fresh()->toArray();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Supprime un paramètre de structure
     */
    public function deleteParametreStructure(int $id): bool
    {
        DB::beginTransaction();
        try {
            $parametre = ParametreStructure::findOrFail($id);

            // Supprimer le logo si existant
            if ($parametre->logo) {
                Storage::disk('public')->delete($parametre->logo);
            }

            $parametre->delete();

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Récupère les options pour les formulaires
     */
    public function getOptions(): array
    {
        return [
            'types_structure' => [
                'entreprise' => 'Entreprise',
                'hopital' => 'Hôpital',
                'laboratoire' => 'Laboratoire',
                'clinique' => 'Clinique',
                'pharmacie' => 'Pharmacie',
                'autre' => 'Autre',
            ],
            'statuts_juridiques' => [
                'SARL' => 'SARL - Société à Responsabilité Limitée',
                'SA' => 'SA - Société Anonyme',
                'ETS' => 'ETS - Établissement',
                'SARLU' => 'SARLU - Société à Responsabilité Limitée Unipersonnelle',
                'autre' => 'Autre',
            ],
            'devises' => [
                'XAF' => 'XAF - Franc CFA',
                'EUR' => 'EUR - Euro',
                'USD' => 'USD - Dollar Américain',
                'GBP' => 'GBP - Livre Sterling',
            ],
            'langues' => [
                'fr' => 'Français',
                'en' => 'Anglais',
                'ar' => 'Arabe',
            ],
            'fuseaux_horaires' => [
                'Africa/Ndjamena' => 'Afrique/N\'Djamena (GMT+1)',
                'Africa/Douala' => 'Afrique/Douala (GMT+1)',
                'Africa/Lagos' => 'Afrique/Lagos (GMT+1)',
                'Europe/Paris' => 'Europe/Paris (GMT+1/+2)',
                'America/New_York' => 'Amérique/New York (GMT-5/-4)',
            ],
        ];
    }

    /**
     * Récupère la structure principale
     */
    public function getStructurePrincipale(): ?object
    {
        $parametre = ParametreStructure::principale()->first();
        
        return $parametre ? (object)$parametre->toArray() : null;
    }
}

