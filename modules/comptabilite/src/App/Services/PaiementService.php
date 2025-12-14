<?php

namespace Asnec\Comptabilite\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Comptabilite\App\Interfaces\PaiementInterface;
use Asnec\Comptabilite\App\Models\Paiement;
use Illuminate\Support\Facades\Log;

class PaiementService implements PaiementInterface
{
    use AuthUserTrait;

    /**
     * Récupérer les paiements avec pagination et filtres avancés
     *
     * @param array $filters
     * @param int $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getPaiementsWithFilters(array $filters = [], int $perPage = 20)
    {
        // Optimiser les relations chargées pour améliorer les performances
        $query = Paiement::with([
            'journal:id,code,libelle',
            'moyenPaiement:id,name,code', // Ajouter code pour plus d'infos
            'tiers:id,raison_sociale,type',
            'facture:id,numero_facture',
            'entreprise:id,raison_sociale',
            'createdBy:id,username,email',
            'ecrituresComptables.lignes.compte',
            'ecrituresComptables.journal',
        ]);

        // Recherche globale
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('ref', 'LIKE', "%{$search}%")
                  ->orWhere('montant', 'LIKE', "%{$search}%")
                  ->orWhereHas('tiers', function ($tiersQuery) use ($search) {
                      $tiersQuery->where('raison_sociale', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('journal', function ($journalQuery) use ($search) {
                      $journalQuery->where('code', 'LIKE', "%{$search}%")
                                   ->orWhere('libelle', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('moyenPaiement', function ($moyenQuery) use ($search) {
                      $moyenQuery->where('name', 'LIKE', "%{$search}%");
                  });
            });
        }

        // Filtre par type (entrant ou sortant)
        if (!empty($filters['type'])) {
            if (is_array($filters['type'])) {
                $query->whereIn('type', $filters['type']);
            } else {
                $query->where('type', $filters['type']);
            }
        }

        // Filtre par état
        if (!empty($filters['etat'])) {
            if (is_array($filters['etat'])) {
                $query->whereIn('etat', $filters['etat']);
            } else {
                $query->where('etat', $filters['etat']);
            }
        }

        // Filtre par mode de paiement
        if (!empty($filters['mode'])) {
            if (is_array($filters['mode'])) {
                $query->whereIn('mode', $filters['mode']);
            } else {
                $query->where('mode', $filters['mode']);
            }
        }

        // Filtre par journal
        if (!empty($filters['journal_id'])) {
            if (is_array($filters['journal_id'])) {
                $query->whereIn('journal_id', $filters['journal_id']);
            } else {
                $query->where('journal_id', $filters['journal_id']);
            }
        }

        // Filtre par moyen de paiement
        if (!empty($filters['moyen_paiement_id'])) {
            if (is_array($filters['moyen_paiement_id'])) {
                $query->whereIn('moyen_paiement_id', $filters['moyen_paiement_id']);
            } else {
                $query->where('moyen_paiement_id', $filters['moyen_paiement_id']);
            }
        }

        // Filtre par tiers
        if (!empty($filters['tiers_id'])) {
            if (is_array($filters['tiers_id'])) {
                $query->whereIn('tiers_id', $filters['tiers_id']);
            } else {
                $query->where('tiers_id', $filters['tiers_id']);
            }
        }

        // Filtre par facture
        if (!empty($filters['facture_id'])) {
            if (is_array($filters['facture_id'])) {
                $query->whereIn('facture_id', $filters['facture_id']);
            } else {
                $query->where('facture_id', $filters['facture_id']);
            }
        }

        // Filtre par entreprise
        if (!empty($filters['entreprise_id'])) {
            if (is_array($filters['entreprise_id'])) {
                $query->whereIn('entreprise_id', $filters['entreprise_id']);
            } else {
                $query->where('entreprise_id', $filters['entreprise_id']);
            }
        }

        // Filtre par montant (min et max)
        if (isset($filters['montant_min'])) {
            $query->where('montant', '>=', $filters['montant_min']);
        }
        if (isset($filters['montant_max'])) {
            $query->where('montant', '<=', $filters['montant_max']);
        }

        // Filtre par date de paiement
        if (!empty($filters['date_start'])) {
            $query->whereDate('date_paiement', '>=', $filters['date_start']);
        }
        if (!empty($filters['date_end'])) {
            $query->whereDate('date_paiement', '<=', $filters['date_end']);
        }

        // Tri par défaut : date de paiement décroissante
        $sortBy = $filters['sort_by'] ?? 'date_paiement';
        $sortOrder = $filters['sort_order'] ?? 'desc';
        
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        return $query->paginate($perPage);
    }

    /**
     * Récupérer un paiement spécifique par son ID
     *
     * @param int $id
     * @return \Asnec\Comptabilite\App\Models\Paiement
     */
    public function getPaiement(int $id)
    {
        // Charger toutes les relations nécessaires
        $paiement = Paiement::with([
            'journal:id,code,libelle,actif',
            'moyenPaiement:id,name,code',
            'tiers:id,raison_sociale,type,email,telephone',
            'facture:id,numero_facture,date_facture,montant_total,montant_ttc',
            'entreprise:id,raison_sociale',
            'createdBy:id,username,email',
            'updatedBy:id,username,email',
            'paiementPrestations.prestation:id,name,code',
            'ecrituresComptables.lignes.compte',
            'ecrituresComptables.journal',
        ])->findOrFail($id);

        return $paiement;
    }
}

