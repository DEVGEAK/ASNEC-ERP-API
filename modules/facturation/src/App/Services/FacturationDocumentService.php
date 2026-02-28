<?php

namespace Asnec\Facturation\App\Services;

use Asnec\Comptabilite\App\Interfaces\Facture\IFactureEtatService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFacturePaiementService;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Facturation\App\Interfaces\IFacturationCalculService;
use Asnec\Facturation\App\Interfaces\IFacturationConversionService;
use Asnec\Facturation\App\Interfaces\IFacturationCreationService;
use Asnec\Facturation\App\Interfaces\IFacturationDocumentService;
use Asnec\Facturation\App\Interfaces\IFacturationEnvoiService;
use Asnec\Facturation\App\Interfaces\IFacturationModificationService;
use Asnec\Facturation\App\Interfaces\IFacturationPrestationService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class FacturationDocumentService implements IFacturationDocumentService
{
    private array $relations = [
        'patient' => [
            'personne',
            'current_type' => [
                'assurances' => [
                    'department',
                    'assurance_prestations.prestation',
                ],
            ],
        ],
        'facture_prestations.prestation.current_tarification',
        'facture_prestations.prestation.categoriePrestation.compteAchatPlanComptable',
        'facture_prestations.compteComptable',
        'facture_prestations.taxes.taxe',
        'facture_prestations.taxes.enfantsTaxes.taxe',
        'prestations.current_tarification',
        'reception',
        'reductions.reduction_prestations',
        'paiments.paiementPrestations.prestation',
        'tiers.ville.pays',
        'tiers.contactPrincipal',
        'tiers.contacts',
        'lead',
        'opportunite',
        'modeReglement',
        'conditionReglement',
        'moyenPaiement',
        'createdBy',
        'updatedBy',
        'ecrituresComptables.lignes.compte',
        'ecrituresComptables.journal',
        'ecritureComptable.lignes.compte',
        'ecritureComptable.journal',
    ];

    public function __construct(
        protected IFacturationCreationService $creationService,
        protected IFacturationModificationService $modificationService,
        protected IFactureEtatService $etatService,
        protected IFacturationEnvoiService $envoiService,
        protected IFacturationPrestationService $prestationService,
        protected IFacturationCalculService $calculService,
        protected IFacturationConversionService $conversionService,
        protected IFacturePaiementService $paiementService
    ) {
    }

    public function getAllFactures(int $id = null): mixed
    {
        $query = Facture::with($this->relations);

        if ($id) {
            return $query->withTrashed()->findOrFail($id);
        }

        return $query->get();
    }

    public function getFacturesWithFilters(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        try {
            $query = Facture::query();

            $essentialRelations = [
                'tiers',
                'tiers.ville',
                'tiers.ville.pays',
                'lead',
                'facture_prestations',
                'facture_prestations.prestation',
                'modeReglement',
                'conditionReglement',
                'moyenPaiement',
                'createdBy',
                'updatedBy',
            ];

            $query->with($essentialRelations);

            if (!empty($filters['search'])) {
                $search = trim($filters['search']);
                $query->where(function (Builder $subQuery) use ($search) {
                    $subQuery
                        ->where('titre', 'like', '%' . $search . '%')
                        ->orWhere('note_public', 'like', '%' . $search . '%')
                        ->orWhere('note_privee', 'like', '%' . $search . '%')
                        ->orWhere('code', 'like', '%' . $search . '%')
                        ->orWhere('numero_facture', 'like', '%' . $search . '%')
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

            foreach (['etat_validation_interne', 'statut_envoie_devis', 'etat_validation_externe', 'statut_envoie_facture', 'etat_paiement', 'type', 'taux_applicable'] as $field) {
                if (!empty($filters[$field])) {
                    $values = is_array($filters[$field]) ? $filters[$field] : [$filters[$field]];
                    $query->whereIn($field, $values);
                }
            }

            if (!empty($filters['tag'])) {
                if ($filters['tag'] === 'client' && !empty($filters['type']) && $filters['type'] === 'proforma') {
                    $query->where(function ($tagQuery) use ($filters) {
                        $tagQuery->where('tag', $filters['tag'])
                            ->orWhereNull('tag');
                    });
                } else {
                    $query->where('tag', $filters['tag']);
                }
            }

            foreach (['tiers_id', 'lead_id', 'opportunite_id', 'reception_id', 'patient_id', 'mode_reglement_id', 'created_by', 'updated_by'] as $field) {
                if (!empty($filters[$field])) {
                    $query->where($field, $filters[$field]);
                }
            }

            if (!empty($filters['montant_min'])) {
                $query->where(function ($amountQuery) use ($filters) {
                    $amountQuery->where('montant_total', '>=', (float) $filters['montant_min'])
                        ->orWhere('montant_ttc', '>=', (float) $filters['montant_min']);
                });
            }

            if (!empty($filters['montant_max'])) {
                $query->where(function ($amountQuery) use ($filters) {
                    $amountQuery->where('montant_total', '<=', (float) $filters['montant_max'])
                        ->orWhere('montant_ttc', '<=', (float) $filters['montant_max']);
                });
            }

            foreach ([
                'date_start' => 'created_at',
                'date_end' => 'created_at',
                'proposition_start' => 'date_proposition',
                'proposition_end' => 'date_proposition',
                'date_facture_start' => 'date_facture',
                'date_facture_end' => 'date_facture',
            ] as $filter => $column) {
                if (!empty($filters[$filter])) {
                    $operator = str_ends_with($filter, '_end') ? '<=' : '>=';
                    $query->whereDate($column, $operator, $filters[$filter]);
                }
            }

            if (!empty($filters['prestation_id'])) {
                $query->whereHas('facture_prestations', function (Builder $relationQuery) use ($filters) {
                    $relationQuery->where('prestation_id', $filters['prestation_id']);
                });
            }

            $allowedSortColumns = [
                'created_at',
                'date_proposition',
                'date_facture',
                'montant_total',
                'montant_ttc',
                'etat_validation_interne',
                'statut_envoie_devis',
                'etat_validation_externe',
                'statut_envoie_facture',
                'etat_paiement',
                'type',
                'titre',
            ];

            $sortBy = $filters['sort_by'] ?? 'created_at';
            $sortBy = in_array($sortBy, $allowedSortColumns, true) ? $sortBy : 'created_at';
            $sortOrder = strtolower($filters['sort_order'] ?? 'desc');
            $sortOrder = $sortOrder === 'asc' ? 'asc' : 'desc';
            $perPage = max(5, min($perPage, 200));

            return $query
                ->orderBy($sortBy, $sortOrder)
                ->paginate($perPage)
                ->appends(
                    collect($filters)
                        ->filter(fn ($value) => $value !== null && $value !== '' && $value !== [])
                        ->toArray()
                );
        } catch (\Exception $e) {
            \Log::error('Erreur dans getFacturesWithFilters', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
                'filters' => $filters,
                'perPage' => $perPage,
            ]);
            throw $e;
        }
    }

    public function getFacturePartiellementPaye()
    {
        return Facture::with($this->relations)
            ->where('status', '=', 'PARTIELLE')
            ->get();
    }

    public function getFactureEnAttentePaiement()
    {
        return Facture::with($this->relations)
            ->where('status', '=', 'EN_ATTENTE')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getFacturePaye()
    {
        return Facture::with($this->relations)
            ->where('status', '=', 'PAYEE')
            ->get();
    }

    public function getFactureARembourse()
    {
        return Facture::with($this->relations)
            ->where('status', '=', 'A_REMBOURSE')
            ->get();
    }

    public function create(array $data)
    {
        $type = $data['type'] ?? 'proforma';

        if (!in_array($type, ['proforma', 'facture'], true)) {
            throw new \InvalidArgumentException("Type invalide: {$type}. Doit etre 'proforma' ou 'facture'");
        }

        return $this->creationService->create($data, $type);
    }

    public function update(int $id, array $data)
    {
        return $this->modificationService->update($id, $data);
    }

    public function delete(int $id): bool
    {
        return $this->modificationService->delete($id);
    }

    public function get(int $id)
    {
        return Facture::withTrashed()->with($this->relations)->findOrFail($id);
    }

    public function getAll(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->getFacturesWithFilters($filters, $perPage);
    }

    public function addPrestation(int $factureId, array $prestationData)
    {
        return $this->prestationService->addPrestation($factureId, $prestationData);
    }

    public function updatePrestation(int $prestationId, array $data)
    {
        return $this->prestationService->updatePrestation($prestationId, $data);
    }

    public function removePrestation(int $prestationId): bool
    {
        return $this->prestationService->removePrestation($prestationId);
    }

    public function validateInterne(int $id, int $userId)
    {
        return $this->etatService->validateInterne($id, $userId);
    }

    public function validateExterne(int $id, string $etat, int $userId)
    {
        return $this->etatService->validateExterne($id, $etat, $userId);
    }

    public function annuler(int $id, int $userId, ?string $raison = null)
    {
        return $this->etatService->annuler($id, $userId, $raison);
    }

    public function archiver(int $id, int $userId)
    {
        return $this->etatService->archiver($id, $userId);
    }

    public function envoyerDevis(int $id, int $userId, array $options = [])
    {
        return $this->envoiService->envoyerDevis($id, $userId, $options);
    }

    public function envoyerFacture(int $id, int $userId, array $options = [])
    {
        return $this->envoiService->envoyerFacture($id, $userId, $options);
    }

    public function recalculateMontants(int $id)
    {
        return $this->calculService->recalculateMontants($id);
    }

    public function updateEtatPaiement(int $id)
    {
        return $this->calculService->updateEtatPaiement($id);
    }

    public function convertToFacture(int $devisId, array $options = [])
    {
        return $this->conversionService->convertToFacture($devisId, $options);
    }

    public function duplicate(int $factureId, array $overrides = [])
    {
        return $this->creationService->duplicate($factureId, $overrides);
    }

    public function getByContext(string $context, int $contextId)
    {
        $query = Facture::with($this->relations);

        switch ($context) {
            case 'opportunite':
                $query->where('opportunite_id', $contextId);
                break;
            case 'tiers':
                $query->where('tiers_id', $contextId);
                break;
            case 'lead':
                $query->where('lead_id', $contextId);
                break;
            default:
                throw new \InvalidArgumentException("Contexte invalide: {$context}");
        }

        return $query->orderBy('created_at', 'desc')->get();
    }

    public function getByOpportunite(int $opportuniteId)
    {
        return $this->getByContext('opportunite', $opportuniteId);
    }

    public function getByTiers(int $tiersId)
    {
        return $this->getByContext('tiers', $tiersId);
    }

    public function getByLead(int $leadId)
    {
        return $this->getByContext('lead', $leadId);
    }
}
