<?php

namespace Asnec\Raa\App\Services;

use Asnec\Raa\App\Interfaces\FactureInterface;
use Asnec\Raa\App\Models\Facture;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class FactureService implements FactureInterface
{
    /**
     * @var array
     */
    private array $relations = [
        "patient"=>[
            "personne",
            "current_type"=>[
                "assurances"=>[
                    "department",
                    "assurance_prestations.prestation"
                ]
            ]
        ],
        "facture_prestations.prestation.current_tarification",
        "prestations.current_tarification",
        "reception",
        "reductions.reduction_prestations",
        "paiments.paiementPrestations.prestation"
    ];

    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllFactures(int $id = null): mixed
    {
        try {
            $query = Facture::with($this->relations);

            if ($id) {
                return $query->findOrFail($id);
            }

            return $query->get();
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * Récupère les factures (devis) avec pagination et filtres
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     * @throws \Exception
     */
    public function getFacturesWithFilters(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        try {
            /** @var Builder $query */
            $query = Facture::with($this->relations);

            // Recherche globale
            if (!empty($filters['search'])) {
                $search = trim($filters['search']);
                $query->where(function (Builder $subQuery) use ($search) {
                    $subQuery
                        ->where('titre', 'like', '%' . $search . '%')
                        ->orWhere('note_public', 'like', '%' . $search . '%')
                        ->orWhere('note_privee', 'like', '%' . $search . '%')
                        ->orWhere('id', $search)
                        ->orWhereHas('tiers', function (Builder $relationQuery) use ($search) {
                            $relationQuery
                                ->where('raison_sociale', 'like', '%' . $search . '%')
                                ->orWhere('code_tiers', 'like', '%' . $search . '%')
                                ->orWhere('nom', 'like', '%' . $search . '%')
                                ->orWhere('prenom', 'like', '%' . $search . '%')
                                ->orWhere(DB::raw("CONCAT(COALESCE(nom, ''), ' ', COALESCE(prenom, ''))"), 'like', '%' . $search . '%');
                        })
                        ->orWhereHas('lead', function (Builder $relationQuery) use ($search) {
                            $relationQuery
                                ->where('nom_complet', 'like', '%' . $search . '%')
                                ->orWhere('entreprise', 'like', '%' . $search . '%')
                                ->orWhere('code_lead_sys', 'like', '%' . $search . '%');
                        })
                        ->orWhereHas('opportunite', function (Builder $relationQuery) use ($search) {
                            $relationQuery
                                ->where('nom_opportunite', 'like', '%' . $search . '%')
                                ->orWhere('code_opportunite', 'like', '%' . $search . '%');
                        });
                });
            }

            // Status (accepte string ou array)
            if (!empty($filters['status'])) {
                $statuses = is_array($filters['status']) ? $filters['status'] : [$filters['status']];
                $query->whereIn('status', $statuses);
            }

            // Type (proforma/facture)
            if (!empty($filters['type'])) {
                $types = is_array($filters['type']) ? $filters['type'] : [$filters['type']];
                $query->whereIn('type', $types);
            }

            // Taux applicable
            if (!empty($filters['taux_applicable'])) {
                $taux = is_array($filters['taux_applicable']) ? $filters['taux_applicable'] : [$filters['taux_applicable']];
                $query->whereIn('taux_applicable', $taux);
            }

            // Relations directes
            foreach (['tiers_id', 'lead_id', 'opportunite_id', 'reception_id', 'patient_id', 'mode_reglement_id', 'created_by', 'updated_by'] as $field) {
                if (!empty($filters[$field])) {
                    $query->where($field, $filters[$field]);
                }
            }

            // Filtre sur les montants
            if (!empty($filters['montant_min'])) {
                $query->where('montant_total', '>=', (float) $filters['montant_min']);
            }

            if (!empty($filters['montant_max'])) {
                $query->where('montant_total', '<=', (float) $filters['montant_max']);
            }

            // Filtre sur les dates de création
            if (!empty($filters['date_start'])) {
                $query->whereDate('created_at', '>=', $filters['date_start']);
            }

            if (!empty($filters['date_end'])) {
                $query->whereDate('created_at', '<=', $filters['date_end']);
            }

            // Filtre sur la date de proposition (domaine ventes)
            if (!empty($filters['proposition_start'])) {
                $query->whereDate('date_proposition', '>=', $filters['proposition_start']);
            }

            if (!empty($filters['proposition_end'])) {
                $query->whereDate('date_proposition', '<=', $filters['proposition_end']);
            }

            // Filtre par prestation
            if (!empty($filters['prestation_id'])) {
                $query->whereHas('facture_prestations', function (Builder $relationQuery) use ($filters) {
                    $relationQuery->where('prestation_id', $filters['prestation_id']);
                });
            }

            // Tri
            $allowedSortColumns = ['created_at', 'date_proposition', 'montant_total', 'status', 'type', 'titre'];
            $sortBy = $filters['sort_by'] ?? 'created_at';
            $sortBy = in_array($sortBy, $allowedSortColumns, true) ? $sortBy : 'created_at';

            $sortOrder = strtolower($filters['sort_order'] ?? 'desc');
            $sortOrder = $sortOrder === 'asc' ? 'asc' : 'desc';

            $perPage = max(5, min($perPage, 200));

            $paginator = $query
                ->orderBy($sortBy, $sortOrder)
                ->paginate($perPage);

            // Conserver les filtres dans la pagination
            return $paginator->appends(
                collect($filters)
                    ->filter(fn($value) => $value !== null && $value !== '' && $value !== [])
                    ->toArray()
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @return mixed
     */
    public function getFacturePartiellementPaye()
    {
        try {
            $query = Facture::with($this->relations)
                ->where('status', '=', 'partielle');
            return $query->get();
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @return mixed
     */
    public function getFactureEnAttentePaiement()
    {
        try {
            $query = Facture::with($this->relations)
                ->where('status', '=', 'EN_ATTENTE')
                ->orderBy("created_at", "desc");
            return $query->get();
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @return mixed
     */
    public function getFacturePaye()
    {
        try {
            $query = Facture::with($this->relations)
                ->where('status', '=', 'payée');
            return $query->get();
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @return mixed
     */
    public function getFactureARembourse()
    {
        try {
            $query = Facture::with($this->relations)
                ->where('status', '=', 'a rembourse');
            return $query->get();
        } catch (\Exception $e) {
            throw $e;
        }
    }
}
