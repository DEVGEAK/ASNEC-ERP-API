<?php

namespace Asnec\Comptabilite\App\Services;

use Asnec\Comptabilite\App\Interfaces\ICaisseService;
use Asnec\Comptabilite\App\Models\Caisse;
use Illuminate\Support\Facades\DB;

class CaisseService implements ICaisseService
{
    /**
     * Récupère toutes les caisses avec filtres optionnels
     */
    public function all(array $filters = []): array
    {
        $query = Caisse::with(['entreprise', 'devise', 'compteComptable', 'journal', 'responsable', 'creePar']);

        // Filtre par recherche
        if (isset($filters['search']) && !empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('libelle_caisse', 'like', "%{$search}%")
                  ->orWhere('code_caisse', 'like', "%{$search}%")
                  ->orWhere('localisation', 'like', "%{$search}%");
            });
        }

        // Filtre par statut actif
        if (isset($filters['est_active'])) {
            $query->where('est_active', (bool)$filters['est_active']);
        }

        // Filtre par entreprise
        if (isset($filters['entreprise_id'])) {
            $query->where('entreprise_id', $filters['entreprise_id']);
        }

        // Filtre par type
        if (isset($filters['type_caisse'])) {
            $query->where('type_caisse', $filters['type_caisse']);
        }

        // Filtre par responsable
        if (isset($filters['responsable_id'])) {
            $query->where('responsable_id', $filters['responsable_id']);
        }

        // Tri
        $sortBy = $filters['sort_by'] ?? 'libelle_caisse';
        $sortOrder = $filters['sort_order'] ?? 'asc';
        $query->orderBy($sortBy, $sortOrder);

        return $query->get()->toArray();
    }

    /**
     * Récupère une caisse par son ID
     */
    public function show(int $id): ?object
    {
        return Caisse::with(['entreprise', 'devise', 'compteComptable', 'journal', 'responsable', 'creePar'])->find($id);
    }

    /**
     * Crée une nouvelle caisse
     */
    public function store(array $data): object
    {
        return DB::transaction(function () use ($data) {
            return Caisse::create($data);
        });
    }

    /**
     * Met à jour une caisse existante
     */
    public function update(int $id, array $data): object
    {
        return DB::transaction(function () use ($id, $data) {
            $caisse = Caisse::findOrFail($id);
            $caisse->update($data);
            return $caisse->fresh(['entreprise', 'devise', 'compteComptable', 'journal', 'responsable', 'creePar']);
        });
    }

    /**
     * Supprime une caisse
     */
    public function destroy(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $caisse = Caisse::findOrFail($id);
            return $caisse->delete();
        });
    }

    /**
     * Récupère uniquement les caisses actives
     */
    public function getActives(): array
    {
        return Caisse::actif()
            ->with(['entreprise', 'devise', 'compteComptable', 'journal', 'responsable'])
            ->orderBy('libelle_caisse')
            ->get()
            ->toArray();
    }

    /**
     * Active ou désactive une caisse
     */
    public function toggleActif(int $id): object
    {
        return DB::transaction(function () use ($id) {
            $caisse = Caisse::findOrFail($id);
            $caisse->update(['est_active' => !$caisse->est_active]);
            return $caisse->fresh(['entreprise', 'devise', 'compteComptable', 'journal', 'responsable']);
        });
    }

    /**
     * Récupère les types de caisses disponibles
     */
    public function getTypes(): array
    {
        return [
            'principale' => 'Principale',
            'secondaire' => 'Secondaire',
            'petite_caisse' => 'Petite caisse',
        ];
    }
}

