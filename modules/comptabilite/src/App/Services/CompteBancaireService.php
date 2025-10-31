<?php

namespace Asnec\Comptabilite\App\Services;

use Asnec\Comptabilite\App\Interfaces\ICompteBancaireService;
use Asnec\Comptabilite\App\Models\CompteBancaire;
use Illuminate\Support\Facades\DB;

class CompteBancaireService implements ICompteBancaireService
{
    /**
     * Récupère tous les comptes bancaires avec filtres optionnels
     */
    public function all(array $filters = []): array
    {
        $query = CompteBancaire::with(['entreprise', 'banque', 'devise', 'compteComptable', 'journal']);

        // Filtre par recherche
        if (isset($filters['search']) && !empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('libelle_compte', 'like', "%{$search}%")
                  ->orWhere('numero_compte', 'like', "%{$search}%")
                  ->orWhere('iban', 'like', "%{$search}%");
            });
        }

        // Filtre par statut actif
        if (isset($filters['est_actif'])) {
            $query->where('est_actif', (bool)$filters['est_actif']);
        }

        // Filtre par entreprise
        if (isset($filters['entreprise_id'])) {
            $query->where('entreprise_id', $filters['entreprise_id']);
        }

        // Filtre par banque
        if (isset($filters['banque_id'])) {
            $query->where('banque_id', $filters['banque_id']);
        }

        // Filtre par type
        if (isset($filters['type_compte'])) {
            $query->where('type_compte', $filters['type_compte']);
        }

        // Tri
        $sortBy = $filters['sort_by'] ?? 'date_ouverture';
        $sortOrder = $filters['sort_order'] ?? 'desc';
        $query->orderBy($sortBy, $sortOrder);

        return $query->get()->toArray();
    }

    /**
     * Récupère un compte bancaire par son ID
     */
    public function show(int $id): ?object
    {
        return CompteBancaire::with(['entreprise', 'banque', 'devise', 'compteComptable', 'journal'])->find($id);
    }

    /**
     * Crée un nouveau compte bancaire
     */
    public function store(array $data): object
    {
        return DB::transaction(function () use ($data) {
            return CompteBancaire::create($data);
        });
    }

    /**
     * Met à jour un compte bancaire existant
     */
    public function update(int $id, array $data): object
    {
        return DB::transaction(function () use ($id, $data) {
            $compte = CompteBancaire::findOrFail($id);
            $compte->update($data);
            return $compte->fresh(['entreprise', 'banque', 'devise', 'compteComptable', 'journal']);
        });
    }

    /**
     * Supprime un compte bancaire
     */
    public function destroy(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $compte = CompteBancaire::findOrFail($id);
            return $compte->delete();
        });
    }

    /**
     * Récupère uniquement les comptes bancaires actifs
     */
    public function getActives(): array
    {
        return CompteBancaire::actif()
            ->with(['entreprise', 'banque', 'devise', 'compteComptable', 'journal'])
            ->orderBy('libelle_compte')
            ->get()
            ->toArray();
    }

    /**
     * Active ou désactive un compte bancaire
     */
    public function toggleActif(int $id): object
    {
        return DB::transaction(function () use ($id) {
            $compte = CompteBancaire::findOrFail($id);
            $compte->update(['est_actif' => !$compte->est_actif]);
            return $compte->fresh(['entreprise', 'banque', 'devise', 'compteComptable', 'journal']);
        });
    }
}
