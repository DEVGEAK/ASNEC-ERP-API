<?php

namespace Asnec\Ventes\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Ventes\App\Interfaces\DevisInterface;
use Asnec\Raa\App\Models\Facture;
use Asnec\Raa\App\Models\FacturePrestation;
use Asnec\Comptabilite\App\Models\FacturePrestationTaxe;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class DevisService implements DevisInterface
{
    use AuthUserTrait;

    // Relations de base pour la liste
    public $listRelations = [
        'tiers',
        'lead',
        'modeReglement',
        'createdBy',
    ];

    // Relations complètes pour le détail
    public $detailRelations = [
        'tiers',
        'lead',
        'lead.sourceLead',
        'lead.secteurActivite',
        'opportunite',
        'modeReglement',
        'createdBy',
        'updatedBy',
        'facture_prestations',
        'facture_prestations.prestation',
        'facture_prestations.taxes',
        'facture_prestations.taxes.taxe',
        'facture_prestations.taxes.enfantsTaxes',
        'facture_prestations.taxes.enfantsTaxes.taxe',
    ];

    /**
     * Récupérer tous les devis ou un devis spécifique
     *
     * @param int|null $id
     * @return mixed
     */
    public function getAllDevis(int $id = null): mixed
    {
        $devis = Facture::where('type', 'proforma');

        if ($id) {
            $devis = $devis->with($this->detailRelations)->findOrFail($id);
            return $devis;
        }

        return $devis->with($this->listRelations)->get();
    }

    /**
     * Créer un nouveau devis
     *
     * @param array $data
     * @return mixed
     */
    public function createDevis(array $data): mixed
    {
        return DB::transaction(function () use ($data) {
            $devis = Facture::create(array_merge($data, [
                'type' => 'proforma',
                'created_by' => $this->getAuthenticatedUserId(),
            ]));

            return $devis;
        });
    }

    /**
     * Mettre à jour un devis
     *
     * @param array $data
     * @param int $id
     * @return mixed
     */
    public function updateDevis(array $data, int $id): mixed
    {
        return DB::transaction(function () use ($data, $id) {
            $devis = Facture::where('type', 'proforma')->findOrFail($id);

            $prestations = $data['prestations'] ?? null;
            unset($data['prestations']);

            $devis->update(array_merge($data, [
                'updated_by' => $this->getAuthenticatedUserId(),
            ]));

            if ($prestations !== null) {
                // Supprimer les anciennes prestations (soft-delete)
                $devis->facture_prestations()->delete();

                // Créer les nouvelles prestations avec leurs taxes
                foreach ($prestations as $prestationData) {
                    $fp = FacturePrestation::create([
                        'facture_id' => $devis->id,
                        'prestation_id' => $prestationData['prestation_id'],
                        'quantity' => $prestationData['quantity'] ?? 1,
                        'montant_prestation' => $prestationData['montant_prestation'] ?? 0,
                        'contenu' => $prestationData['contenu'] ?? null,
                        'created_by' => $this->getAuthenticatedUserId(),
                    ]);

                    $this->addTaxesFromCategorie($fp);
                }

                // Recalculer les montants sur la facture
                $this->recalculerMontants($devis);
            }

            return $devis->fresh($this->detailRelations);
        });
    }

    /**
     * Recalcule et met à jour les montants (HT, taxes, TTC, à payer, restant) sur la facture
     */
    private function recalculerMontants(Facture $devis): void
    {
        $fps = FacturePrestation::where('facture_id', $devis->id)->get();

        $montantHT  = 0.0;
        $montantTVA = 0.0;

        foreach ($fps as $fp) {
            $montantHT += (float) $fp->montant_prestation * (int) $fp->quantity;

            $montantTVA += (float) FacturePrestationTaxe::where('facture_prestation_id', $fp->id)
                ->sum('montant_taxe');
        }

        $montantTotal    = $montantHT + $montantTVA;
        $montantReduction = (float) ($devis->montant_reduction ?? 0);
        $montantAPayer   = $montantTotal - $montantReduction;
        $montantRestant  = $montantAPayer - (float) ($devis->montant_paye ?? 0);

        $devis->update([
            'montant_ht'      => round($montantHT, 2),
            'montant_tva'     => round($montantTVA, 2),
            'montant_ttc'     => round($montantTotal, 2),
            'montant_total'   => round($montantTotal, 2),
            'montant_a_payer' => round($montantAPayer, 2),
            'montant_restant' => round(max($montantRestant, 0), 2),
        ]);
    }

    /**
     * Ajoute les taxes à une ligne de prestation selon la catégorie de prestation
     */
    private function addTaxesFromCategorie(FacturePrestation $fp): void
    {
        $prestation = \Asnec\Referentiels\App\Models\Prestation::with('categoriePrestation.taxes.enfants')
            ->find($fp->prestation_id);

        if (!$prestation || !$prestation->categoriePrestation) {
            return;
        }

        $montantLigne = (float) $fp->montant_prestation * (int) $fp->quantity;

        foreach ($prestation->categoriePrestation->taxes as $taxe) {
            $montantParent = ($montantLigne * (float) $taxe->taux) / 100;

            $taxeParente = FacturePrestationTaxe::create([
                'facture_prestation_id' => $fp->id,
                'taxe_id' => $taxe->id,
                'montant_taxe' => $montantParent,
                'taux' => $taxe->taux,
                'is_parent' => true,
                'parent_taxe_id' => null,
                'created_by' => Auth::id(),
            ]);

            foreach ($taxe->enfants as $enfant) {
                $tauxSurParent = $enfant->taux_applicable_parent ?? $enfant->taux;
                FacturePrestationTaxe::create([
                    'facture_prestation_id' => $fp->id,
                    'taxe_id' => $enfant->id,
                    'montant_taxe' => ($montantParent * (float) $tauxSurParent) / 100,
                    'taux' => $tauxSurParent,
                    'is_parent' => false,
                    'parent_taxe_id' => $taxeParente->id,
                    'created_by' => Auth::id(),
                ]);
            }
        }
    }

    /**
     * Récupérer les devis par statut
     *
     * @param string $status
     * @return Collection
     */
    public function getDevisByStatus(string $status): Collection
    {
        try {
            // Normaliser le statut (enlever les espaces, convertir en minuscules)
            $statut = strtolower(trim(str_replace(' ', '_', $status)));
            return Facture::with($this->listRelations)
                ->where('type', 'proforma')
                ->where('statut_envoie_devis', $statut)
                ->orderBy('created_at', 'desc')
                ->get();
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des devis par statut: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Récupérer les devis en attente
     *
     * @return Collection
     */
    public function getDevisEnAttente(): Collection
    {
        return $this->getDevisByStatus('en attente');
    }

    /**
     * Récupérer les devis validés
     *
     * @return Collection
     */
    public function getDevisValides(): Collection
    {
        return $this->getDevisByStatus('validee');
    }

    /**
     * Filtrer les devis selon plusieurs critères
     *
     * @param array $filters
     * @return Collection
     */
    public function filterDevis(array $filters = []): Collection
    {
        try {
            $query = Facture::with($this->listRelations)->where('type', 'proforma');

            // Filtrer par statut (mapper vers statut_envoie_devis pour les devis)
            // Le frontend envoie 'status' mais la colonne réelle est 'statut_envoie_devis' pour les devis
            if (isset($filters['status']) && !empty($filters['status'])) {
                if (is_array($filters['status'])) {
                    // Normaliser les valeurs (enlever les espaces, convertir en minuscules)
                    $statuts = array_map(function($s) {
                        return strtolower(trim(str_replace(' ', '_', $s)));
                    }, $filters['status']);
                    $query->whereIn('statut_envoie_devis', $statuts);
                } else {
                    $statut = strtolower(trim(str_replace(' ', '_', $filters['status'])));
                    $query->where('statut_envoie_devis', $statut);
                }
            }

            // Filtrer par tiers
            if (isset($filters['tiers_id']) && !empty($filters['tiers_id'])) {
                $query->where('tiers_id', $filters['tiers_id']);
            }

            // Filtrer par lead
            if (isset($filters['lead_id']) && !empty($filters['lead_id'])) {
                $query->where('lead_id', $filters['lead_id']);
            }

            // Filtrer par opportunité
            if (isset($filters['opportunite_id']) && !empty($filters['opportunite_id'])) {
                $query->where('opportunite_id', $filters['opportunite_id']);
            }

            // Filtrer par mode de règlement
            if (isset($filters['mode_reglement_id']) && !empty($filters['mode_reglement_id'])) {
                $query->where('mode_reglement_id', $filters['mode_reglement_id']);
            }

            // Filtrer par date de proposition
            if (isset($filters['date_proposition_debut']) && !empty($filters['date_proposition_debut'])) {
                $query->whereDate('date_proposition', '>=', $filters['date_proposition_debut']);
            }

            if (isset($filters['date_proposition_fin']) && !empty($filters['date_proposition_fin'])) {
                $query->whereDate('date_proposition', '<=', $filters['date_proposition_fin']);
            }

            // Recherche textuelle
            if (isset($filters['search']) && !empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function($q) use ($search) {
                    $q->where('code', 'LIKE', "%{$search}%")
                      ->orWhere('titre', 'LIKE', "%{$search}%")
                      ->orWhere('note_public', 'LIKE', "%{$search}%")
                      ->orWhereHas('tiers', function($q) use ($search) {
                          $q->where('raison_sociale', 'LIKE', "%{$search}%");
                      })
                      ->orWhereHas('lead', function($q) use ($search) {
                          $q->where('nom_complet', 'LIKE', "%{$search}%")
                            ->orWhere('entreprise', 'LIKE', "%{$search}%");
                      });
                });
            }

            return $query->orderBy('created_at', 'desc')->get();
        } catch (\Exception $e) {
            Log::error('Erreur lors du filtrage des devis: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Récupérer les devis avec pagination et filtres avancés
     *
     * @param array $filters
     * @param int $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getDevisWithFilters(array $filters = [], int $perPage = 20): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        try {
            $query = Facture::with($this->listRelations)->where('type', 'proforma');

            // Filtrer par statut (mapper vers statut_envoie_devis pour les devis)
            // Le frontend envoie 'status' mais la colonne réelle est 'statut_envoie_devis' pour les devis
            if (isset($filters['status']) && !empty($filters['status'])) {
                if (is_array($filters['status'])) {
                    // Normaliser les valeurs (enlever les espaces, convertir en minuscules)
                    $statuts = array_map(function($s) {
                        return strtolower(trim(str_replace(' ', '_', $s)));
                    }, $filters['status']);
                    $query->whereIn('statut_envoie_devis', $statuts);
                } else {
                    $statut = strtolower(trim(str_replace(' ', '_', $filters['status'])));
                    $query->where('statut_envoie_devis', $statut);
                }
            }

            // Filtrer par tiers
            if (isset($filters['tiers_id']) && !empty($filters['tiers_id'])) {
                $query->where('tiers_id', $filters['tiers_id']);
            }

            // Filtrer par lead
            if (isset($filters['lead_id']) && !empty($filters['lead_id'])) {
                $query->where('lead_id', $filters['lead_id']);
            }

            // Filtrer par opportunité
            if (isset($filters['opportunite_id']) && !empty($filters['opportunite_id'])) {
                $query->where('opportunite_id', $filters['opportunite_id']);
            }

            // Filtrer par mode de règlement
            if (isset($filters['mode_reglement_id']) && !empty($filters['mode_reglement_id'])) {
                $query->where('mode_reglement_id', $filters['mode_reglement_id']);
            }

            // Filtrer par date de proposition
            if (isset($filters['date_proposition_debut']) && !empty($filters['date_proposition_debut'])) {
                $query->whereDate('date_proposition', '>=', $filters['date_proposition_debut']);
            }

            if (isset($filters['date_proposition_fin']) && !empty($filters['date_proposition_fin'])) {
                $query->whereDate('date_proposition', '<=', $filters['date_proposition_fin']);
            }

            // Recherche textuelle
            if (isset($filters['search']) && !empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function($q) use ($search) {
                    $q->where('code', 'LIKE', "%{$search}%")
                      ->orWhere('titre', 'LIKE', "%{$search}%")
                      ->orWhere('note_public', 'LIKE', "%{$search}%")
                      ->orWhereHas('tiers', function($q) use ($search) {
                          $q->where('raison_sociale', 'LIKE', "%{$search}%");
                      })
                      ->orWhereHas('lead', function($q) use ($search) {
                          $q->where('nom_complet', 'LIKE', "%{$search}%")
                            ->orWhere('entreprise', 'LIKE', "%{$search}%");
                      });
                });
            }

            // Tri par défaut
            $sortBy = $filters['sort_by'] ?? 'created_at';
            $sortOrder = $filters['sort_order'] ?? 'desc';
            $query->orderBy($sortBy, $sortOrder);

            // Pagination
            return $query->paginate($perPage);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des devis paginés: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Confirmer un devis (passer en statut "commandee" et créer une commande)
     *
     * @param int $id
     * @return mixed
     */
    public function confirmerDevis(int $id): mixed
    {
        return DB::transaction(function () use ($id) {
            // Récupérer le devis avec ses prestations
            $devis = Facture::where('type', 'proforma')
                ->where('id', $id)
                ->with(['facture_prestations'])
                ->firstOrFail();

            // Vérifier que le devis est déjà envoyé
            if ($devis->statut_envoie_devis !== 'envoyee') {
                throw new \Exception('Seuls les devis envoyés peuvent être confirmés');
            }

            // Mettre à jour le statut du devis
            $devis->update([
                'statut_envoie_devis' => 'commandee',
                'updated_by' => $this->getAuthenticatedUserId(),
            ]);

            // Créer une commande automatiquement
            $commande = \Asnec\Stocks\App\Models\Commande::create([
                'statut' => 'BROUILLON',
                'statut_livraison' => 'EN_ATTENTE',
                'etat' => 'EN_ATTENTE',
                'description' => 'Commande générée automatiquement depuis le devis ' . $devis->code,
                'date_commande' => now(),
                'tiers_id' => $devis->tiers_id,
                'facture_id' => $devis->id,
                'created_by' => $this->getAuthenticatedUserId(),
            ]);

            // Ajouter les prestations du devis à la commande
            foreach ($devis->facture_prestations as $prestation) {
                \Asnec\Stocks\App\Models\CommandePrestation::create([
                    'commande_id' => $commande->id,
                    'prestation_id' => $prestation->prestation_id,
                    'quantite_commandee' => $prestation->quantity ?? 1,
                    'quantite_recu' => 0,
                    'prix_unitaire' => $prestation->montant_prestation,
                    'unite_mesure' => '-',
                    'livraison_partielle' => false,
                ]);
            }

            Log::info("Devis #{$id} confirmé et commande #{$commande->id} créée automatiquement");

            return $devis->fresh(['facture_prestations', 'tiers', 'lead', 'modeReglement', 'createdBy', 'updatedBy']);
        });
    }
}
