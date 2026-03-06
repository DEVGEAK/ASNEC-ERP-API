<?php

namespace Asnec\Comptabilite\App\Services\Facture;

use Asnec\Comptabilite\App\Interfaces\Facture\IFactureService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureValidationWorkflowService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFacturePaiementService;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Facturation\App\Interfaces\IFacturationCalculService;
use Asnec\Facturation\App\Interfaces\IFacturationConversionService;
use Asnec\Facturation\App\Interfaces\IFacturationCreationService;
use Asnec\Facturation\App\Interfaces\IFacturationEnvoiService;
use Asnec\Facturation\App\Interfaces\IFacturationModificationService;
use Asnec\Facturation\App\Interfaces\IFacturationPrestationService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class FactureService implements IFactureService
{
    protected IFacturationCreationService $creationService;
    protected IFacturationModificationService $modificationService;
    protected IFactureValidationWorkflowService $etatService;
    protected IFacturationEnvoiService $envoiService;
    protected IFacturationPrestationService $prestationService;
    protected IFacturationCalculService $calculService;
    protected IFacturationConversionService $conversionService;
    protected IFacturePaiementService $paiementService;

    public function __construct(
        IFacturationCreationService $creationService,
        IFacturationModificationService $modificationService,
        IFactureValidationWorkflowService $etatService,
        IFacturationEnvoiService $envoiService,
        IFacturationPrestationService $prestationService,
        IFacturationCalculService $calculService,
        IFacturationConversionService $conversionService,
        IFacturePaiementService $paiementService
    ) {
        $this->creationService = $creationService;
        $this->modificationService = $modificationService;
        $this->etatService = $etatService;
        $this->envoiService = $envoiService;
        $this->prestationService = $prestationService;
        $this->calculService = $calculService;
        $this->conversionService = $conversionService;
        $this->paiementService = $paiementService;
    }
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
        "facture_prestations.prestation.categoriePrestation.compteAchatPlanComptable",
        "facture_prestations.prestation.categoriePrestation.compteVentePlanComptable",
        "facture_prestations.compteComptable",
        "facture_prestations.taxes.taxe",
        "facture_prestations.taxes.enfantsTaxes.taxe",
        "prestations.current_tarification",
        "reception",
        "reductions.reduction_prestations",
        "paiments.paiementPrestations.prestation",
        "paiments.ecrituresComptables.lignes.compte",
        "paiments.ecrituresComptables.journal",
        "tiers.ville.pays",
        "tiers.contactPrincipal",
        "tiers.contacts",
        "lead",
        "opportunite",
        "modeReglement",
        "conditionReglement",
        "moyenPaiement",
        "createdBy",
        "updatedBy",
        "ecrituresComptables.lignes.compte",
        "ecrituresComptables.journal",
        "ecritureComptable.lignes.compte",
        "ecritureComptable.journal"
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
                // Inclure les factures soft-deleted pour permettre l'accès à l'historique
                return $query->withTrashed()->findOrFail($id);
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
            // Charger les relations de manière sécurisée pour éviter les erreurs
            $query = Facture::query();
            
            // Charger les relations essentielles seulement pour éviter les erreurs
            // On charge les relations sans spécifier de colonnes pour éviter les erreurs de colonnes manquantes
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
            
            // Charger les relations essentielles
            $query->with($essentialRelations);

            // Nombre d'avoirs totaux déjà émis sur cette facture (pour masquer "Créer un avoir" si > 0)
            $query->withCount(['avoirs as avoir_total_count' => function ($q) {
                $q->where('type_avoir', 'avoir_total');
            }]);

            // Recherche globale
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

            // Filtres sur les nouveaux champs de statut séparés
            // etat_validation_interne
            if (!empty($filters['etat_validation_interne'])) {
                $etats = is_array($filters['etat_validation_interne']) ? $filters['etat_validation_interne'] : [$filters['etat_validation_interne']];
                $query->whereIn('etat_validation_interne', $etats);
            }
            
            // statut_envoie_devis
            if (!empty($filters['statut_envoie_devis'])) {
                $statuts = is_array($filters['statut_envoie_devis']) ? $filters['statut_envoie_devis'] : [$filters['statut_envoie_devis']];
                $query->whereIn('statut_envoie_devis', $statuts);
            }
            
            // etat_validation_externe
            if (!empty($filters['etat_validation_externe'])) {
                $etats = is_array($filters['etat_validation_externe']) ? $filters['etat_validation_externe'] : [$filters['etat_validation_externe']];
                $query->whereIn('etat_validation_externe', $etats);
            }
            
            // statut_envoie_facture
            if (!empty($filters['statut_envoie_facture'])) {
                $statuts = is_array($filters['statut_envoie_facture']) ? $filters['statut_envoie_facture'] : [$filters['statut_envoie_facture']];
                $query->whereIn('statut_envoie_facture', $statuts);
            }
            
            // etat_paiement
            if (!empty($filters['etat_paiement'])) {
                $etats = is_array($filters['etat_paiement']) ? $filters['etat_paiement'] : [$filters['etat_paiement']];
                $query->whereIn('etat_paiement', $etats);
            }

            // Type (proforma/facture)
            if (!empty($filters['type'])) {
                $types = is_array($filters['type']) ? $filters['type'] : [$filters['type']];
                $query->whereIn('type', $types);
            }

            // Tag (client/fournisseur) - Filtrage direct sur la colonne tag
            // Pour les devis (proforma), si tag='client' est demandé, on cherche aussi les devis avec tag=null
            // car certains devis anciens peuvent ne pas avoir de tag défini
            if (!empty($filters['tag'])) {
                if ($filters['tag'] === 'client' && !empty($filters['type']) && $filters['type'] === 'proforma') {
                    // Pour les devis clients, inclure aussi ceux avec tag=null (anciens devis)
                    $query->where(function($q) use ($filters) {
                        $q->where('tag', $filters['tag'])
                          ->orWhereNull('tag');
                    });
                } else {
                $query->where('tag', $filters['tag']);
                }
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
                $query->where(function($q) use ($filters) {
                    $q->where('montant_total', '>=', (float) $filters['montant_min'])
                      ->orWhere('montant_ttc', '>=', (float) $filters['montant_min']);
                });
            }

            if (!empty($filters['montant_max'])) {
                $query->where(function($q) use ($filters) {
                    $q->where('montant_total', '<=', (float) $filters['montant_max'])
                      ->orWhere('montant_ttc', '<=', (float) $filters['montant_max']);
                });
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

            // Filtre sur la date de facture
            if (!empty($filters['date_facture_start'])) {
                $query->whereDate('date_facture', '>=', $filters['date_facture_start']);
            }

            if (!empty($filters['date_facture_end'])) {
                $query->whereDate('date_facture', '<=', $filters['date_facture_end']);
            }

            // Filtre par prestation
            if (!empty($filters['prestation_id'])) {
                $query->whereHas('facture_prestations', function (Builder $relationQuery) use ($filters) {
                    $relationQuery->where('prestation_id', $filters['prestation_id']);
                });
            }

            // Tri
            $allowedSortColumns = ['created_at', 'date_proposition', 'date_facture', 'montant_total', 'montant_ttc', 'etat_validation_interne', 'statut_envoie_devis', 'etat_validation_externe', 'statut_envoie_facture', 'etat_paiement', 'type', 'titre'];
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
            // Logger l'erreur avec plus de détails
            \Log::error('Erreur dans getFacturesWithFilters', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
                'filters' => $filters,
                'perPage' => $perPage
            ]);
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
                ->where('status', '=', 'PARTIELLE');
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
                ->where('status', '=', 'PAYEE');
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
                ->where('status', '=', 'A_REMBOURSE');
            return $query->get();
        } catch (\Exception $e) {
            throw $e;
        }
    }

    // ============================================
    // MÉTHODES GÉNÉRIQUES (DEVIS + FACTURES)
    // ============================================

    /**
     * Créer un nouveau document (devis ou facture)
     */
    public function create(array $data)
    {
        $type = $data['type'] ?? 'proforma';
        if (!in_array($type, ['proforma', 'facture'])) {
            throw new \InvalidArgumentException("Type invalide: {$type}. Doit être 'proforma' ou 'facture'");
        }
        return $this->creationService->create($data, $type);
    }

    /**
     * Mettre à jour un document existant
     */
    public function update(int $id, array $data)
    {
        return $this->modificationService->update($id, $data);
    }

    /**
     * Supprimer un document (soft delete)
     */
    public function delete(int $id): bool
    {
        return $this->modificationService->delete($id);
    }

    /**
     * Récupérer un document par son ID
     * Inclut les factures soft-deleted pour permettre l'accès à l'historique
     */
    public function get(int $id)
    {
        return Facture::withTrashed()->with($this->relations)->findOrFail($id);
    }

    /**
     * Récupérer tous les documents avec filtres et pagination
     */
    public function getAll(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->getFacturesWithFilters($filters, $perPage);
    }

    // ============================================
    // GESTION DES PRESTATIONS
    // ============================================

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

    // ============================================
    // GESTION DES ÉTATS
    // ============================================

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

    // ============================================
    // ENVOI
    // ============================================

    public function envoyerDevis(int $id, int $userId, array $options = [])
    {
        return $this->envoiService->envoyerDevis($id, $userId, $options);
    }

    public function envoyerFacture(int $id, int $userId, array $options = [])
    {
        return $this->envoiService->envoyerFacture($id, $userId, $options);
    }

    // ============================================
    // CALCULS
    // ============================================

    public function recalculateMontants(int $id)
    {
        return $this->calculService->recalculateMontants($id);
    }

    public function updateEtatPaiement(int $id)
    {
        return $this->calculService->updateEtatPaiement($id);
    }

    // ============================================
    // CONVERSION
    // ============================================

    public function convertToFacture(int $devisId, array $options = [])
    {
        return $this->conversionService->convertToFacture($devisId, $options);
    }

    public function duplicate(int $factureId, array $overrides = [])
    {
        return $this->creationService->duplicate($factureId, $overrides);
    }

    // ============================================
    // RECHERCHE PAR CONTEXTE
    // ============================================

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

