<?php

namespace Asnec\Comptabilite\App\Services;

use Asnec\Comptabilite\App\Interfaces\IBanqueService;
use Asnec\Comptabilite\App\Models\Banque;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BanqueService implements IBanqueService
{
    /**
     * Récupère toutes les banques avec filtres optionnels
     */
    public function all(array $filters = []): array
    {
        $query = Banque::with('pays');

        // Filtre par recherche (code_banque, nom_banque, sigle)
        if (isset($filters['search']) && !empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('code_banque', 'like', "%{$search}%")
                  ->orWhere('nom_banque', 'like', "%{$search}%")
                  ->orWhere('sigle', 'like', "%{$search}%");
            });
        }

        // Filtre par statut actif
        if (isset($filters['est_active'])) {
            $query->where('est_active', (bool)$filters['est_active']);
        }

        // Filtre par pays
        if (isset($filters['pays_id'])) {
            $query->where('pays_id', $filters['pays_id']);
        }

        // Tri
        $sortBy = $filters['sort_by'] ?? 'ordre_affichage';
        $sortOrder = $filters['sort_order'] ?? 'asc';
        $query->orderBy($sortBy, $sortOrder);

        return $query->get()->toArray();
    }

    /**
     * Récupère une banque par son ID
     */
    public function show(int $id): ?object
    {
        return Banque::with('pays')->find($id);
    }

    /**
     * Crée une nouvelle banque
     */
    public function store(array $data): object
    {
        return DB::transaction(function () use ($data) {
            // Générer l'identifiant unique
            if (empty($data['identifiant'])) {
                $data['identifiant'] = $this->generateIdentifiant();
            }

            // Générer automatiquement le code_banque s'il n'est pas fourni
            if (empty($data['code_banque'])) {
                $data['code_banque'] = $this->generateCodeBanque($data['nom_banque'] ?? '');
            }

            // Définir date_creation si non fournie
            if (empty($data['date_creation'])) {
                $data['date_creation'] = now();
            }

            return Banque::create($data);
        });
    }

    /**
     * Met à jour une banque existante
     */
    public function update(int $id, array $data): object
    {
        return DB::transaction(function () use ($id, $data) {
            $banque = Banque::findOrFail($id);
            $banque->update($data);
            return $banque->fresh('pays');
        });
    }

    /**
     * Supprime une banque
     */
    public function destroy(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $banque = Banque::findOrFail($id);
            return $banque->delete();
        });
    }

    /**
     * Récupère uniquement les banques actives
     */
    public function getActives(): array
    {
        return Banque::actif()
            ->with('pays')
            ->orderBy('ordre_affichage')
            ->orderBy('nom_banque')
            ->get()
            ->toArray();
    }

    /**
     * Active ou désactive une banque
     */
    public function toggleActif(int $id): object
    {
        return DB::transaction(function () use ($id) {
            $banque = Banque::findOrFail($id);
            $banque->update(['est_active' => !$banque->est_active]);
            return $banque->fresh('pays');
        });
    }

    /**
     * Génère un identifiant unique
     */
    private function generateIdentifiant(): string
    {
        do {
            $identifiant = 'BAN-' . strtoupper(Str::random(8));
        } while (Banque::where('identifiant', $identifiant)->exists());

        return $identifiant;
    }

    /**
     * Génère un code banque basé sur le nom de la banque
     */
    private function generateCodeBanque(string $nomBanque): string
    {
        if (empty($nomBanque)) {
            // Si pas de nom, générer un code aléatoire
            do {
                $code = 'BNK' . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
            } while (Banque::where('code_banque', $code)->exists());
            return $code;
        }

        // Extraire les initiales du nom de la banque
        $words = explode(' ', strtoupper($nomBanque));
        $initials = '';
        
        foreach ($words as $word) {
            if (!empty($word) && preg_match('/[A-Z]/', $word[0])) {
                $initials .= $word[0];
            }
            if (strlen($initials) >= 6) break; // Maximum 6 caractères
        }

        // Si on a au moins 3 initiales, les utiliser, sinon prendre les 6 premiers caractères du nom
        if (strlen($initials) >= 3) {
            $baseCode = substr($initials, 0, 6);
        } else {
            // Prendre les premiers caractères du nom (en majuscules, sans espaces)
            $baseCode = strtoupper(preg_replace('/[^A-Z0-9]/', '', substr($nomBanque, 0, 6)));
            if (strlen($baseCode) < 3) {
                $baseCode = str_pad($baseCode, 6, 'X', STR_PAD_RIGHT);
            }
        }

        // Vérifier l'unicité et ajouter un numéro si nécessaire
        $code = $baseCode;
        $counter = 1;
        
        while (Banque::where('code_banque', $code)->exists()) {
            $suffix = str_pad($counter, 3, '0', STR_PAD_LEFT);
            // Garder les 3 premiers caractères et ajouter le suffixe
            $code = substr($baseCode, 0, 3) . $suffix;
            $counter++;
            
            if ($counter > 999) {
                // Si trop de collisions, générer un code aléatoire
                do {
                    $code = 'BNK' . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
                } while (Banque::where('code_banque', $code)->exists());
                break;
            }
        }

        return $code;
    }
}
