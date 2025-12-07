<?php

namespace Asnec\Comptabilite\App\Services;

use Asnec\Comptabilite\App\Interfaces\ITaxeService;
use Asnec\Comptabilite\App\Models\Taxe;
use Illuminate\Support\Facades\DB;

class TaxeService implements ITaxeService
{
    /**
     * Récupère toutes les taxes avec filtres optionnels
     */
    public function all(array $filters = []): array
    {
        $query = Taxe::with(['entreprise', 'typeTaxe', 'parent', 'compteCollecte', 'compteDeduction', 'compteRefundCollecte']);

        // Filtre par entreprise
        if (isset($filters['entreprise_id'])) {
            $query->where('entreprise_id', $filters['entreprise_id']);
        }

        // Filtre par type de taxe
        if (isset($filters['type_taxe_id'])) {
            $query->where('type_taxe_id', $filters['type_taxe_id']);
        }

        // Filtre par recherche (code_taxe ou nom_taxe)
        if (isset($filters['search']) && !empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('code_taxe', 'like', "%{$search}%")
                  ->orWhere('nom_taxe', 'like', "%{$search}%");
            });
        }

        // Filtre par statut
        if (isset($filters['statut'])) {
            $query->where('statut', $filters['statut']);
        }

        // Filtre par périodicité
        if (isset($filters['periodicite'])) {
            $query->where('periodicite', $filters['periodicite']);
        }

        // Tri
        $sortBy = $filters['sort_by'] ?? 'nom_taxe';
        $sortOrder = $filters['sort_order'] ?? 'asc';
        $query->orderBy($sortBy, $sortOrder);

        return $query->get()->toArray();
    }

    /**
     * Récupère une taxe par son ID
     */
    public function show(int $id): ?object
    {
        return Taxe::with(['entreprise', 'typeTaxe', 'parent', 'compteCollecte', 'compteDeduction', 'compteRefundCollecte'])->find($id);
    }

    /**
     * Crée une nouvelle taxe
     */
    public function store(array $data): object
    {
        return DB::transaction(function () use ($data) {
            return Taxe::create($data);
        });
    }

    /**
     * Met à jour une taxe existante
     */
    public function update(int $id, array $data): object
    {
        return DB::transaction(function () use ($id, $data) {
            $taxe = Taxe::findOrFail($id);
            $taxe->update($data);
            return $taxe->fresh(['entreprise', 'typeTaxe', 'parent', 'compteCollecte', 'compteDeduction', 'compteRefundCollecte']);
        });
    }

    /**
     * Supprime une taxe
     */
    public function destroy(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $taxe = Taxe::findOrFail($id);
            return $taxe->delete();
        });
    }

    /**
     * Récupère uniquement les taxes actives
     */
    public function getActifs(): array
    {
        return Taxe::actif()
            ->with(['entreprise', 'typeTaxe', 'parent', 'compteCollecte', 'compteDeduction', 'compteRefundCollecte'])
            ->orderBy('nom_taxe')
            ->get()
            ->toArray();
    }

    /**
     * Récupère les taxes par entreprise
     */
    public function byEntreprise(int $entrepriseId): array
    {
        return Taxe::byEntreprise($entrepriseId)
            ->with(['typeTaxe', 'parent', 'compteCollecte', 'compteDeduction', 'compteRefundCollecte'])
            ->orderBy('nom_taxe')
            ->get()
            ->toArray();
    }

    /**
     * Récupère les taxes par type de taxe
     */
    public function byTypeTaxe(int $typeTaxeId): array
    {
        return Taxe::byTypeTaxe($typeTaxeId)
            ->with(['entreprise', 'parent', 'compteCollecte', 'compteDeduction', 'compteRefundCollecte'])
            ->orderBy('nom_taxe')
            ->get()
            ->toArray();
    }

    /**
     * Active ou désactive une taxe
     */
    public function toggleStatut(int $id): object
    {
        return DB::transaction(function () use ($id) {
            $taxe = Taxe::findOrFail($id);
            $newStatut = $taxe->statut === 'ACTIF' ? 'INACTIF' : 'ACTIF';
            $taxe->update(['statut' => $newStatut]);
            return $taxe->fresh(['entreprise', 'typeTaxe', 'parent', 'compteCollecte', 'compteDeduction', 'compteRefundCollecte']);
        });
    }
}

