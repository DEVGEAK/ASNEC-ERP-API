<?php

namespace Asnec\Crm\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Crm\App\Interfaces\TiersInterface;
use Asnec\Crm\App\Models\Tiers;
use Asnec\Crm\App\Models\StatutTiers;
use Asnec\Crm\App\Models\Lead;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TiersService implements TiersInterface
{
    use AuthUserTrait;

    public $relations = ['created_by', 'updated_by', 'statutsActifs', 'statutActuel', 'contactsActifs', 'contactPrincipal'];

    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllTiers(int $id = null): mixed
    {
        $tiers = Tiers::with($this->relations);
        if ($id) {
            $tiers = $tiers->findOrFail($id);
            // Charger les relations supplémentaires
            $tiers->loadMissing(['ville', 'sourceLead', 'secteurActivite']);
            return $tiers;
        }
        return $tiers->get();
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function createTiers(array $data): mixed
    {
        return DB::transaction(function () use ($data) {
            $tiers = Tiers::create(array_merge($data, [
                'created_by' => $this->getAuthenticatedUserId(),
            ]));

            // Créer le statut initial dans la table statut_tiers
            $this->createStatutTiers($tiers->id, $data['type'], now(), false);

            return $tiers;
        });
    }

    public function ensureClientFromLead(Lead $lead): Tiers
    {
        $tiers = $this->findExistingTiersForLead($lead);

        if ($tiers) {
            $tiers = $this->updateExistingTiersFromLead($tiers, $lead);

            if (!$tiers->hasStatutActif('CLIENT')) {
                $result = $this->convertirTiers(
                    $tiers->id,
                    'CLIENT',
                    'Conversion automatique depuis le lead #' . $lead->id
                );

                $tiers = $result['tiers'];
            }
        } else {
            $payload = $this->buildClientTiersPayloadFromLead($lead);
            $tiers = $this->createTiers($payload);
        }

        $this->attachLeadToTiersIfPossible($lead, $tiers);

        return $tiers->fresh($this->relations);
    }

    protected function findExistingTiersForLead(Lead $lead): ?Tiers
    {
        if (Schema::hasColumn('leads', 'tiers_id')) {
            $leadTiersId = $lead->getAttribute('tiers_id');
            if ($leadTiersId) {
                $tiers = Tiers::with($this->relations)->find($leadTiersId);
                if ($tiers) {
                    return $tiers;
                }
            }
        }

        if ($lead->email) {
            $tiers = Tiers::with($this->relations)
                ->where('email', $lead->email)
                ->first();
            if ($tiers) {
                return $tiers;
            }
        }

        if ($lead->telephone) {
            $tiers = Tiers::with($this->relations)
                ->where('telephone', $lead->telephone)
                ->first();
            if ($tiers) {
                return $tiers;
            }
        }

        $referenceRaisonSociale = $lead->entreprise ?: $lead->nom_complet;
        if ($referenceRaisonSociale) {
            $tiers = Tiers::with($this->relations)
                ->where('raison_sociale', $referenceRaisonSociale)
                ->first();
            if ($tiers) {
                return $tiers;
            }
        }

        return null;
    }

    protected function buildClientTiersPayloadFromLead(Lead $lead): array
    {
        $raisonSociale = $lead->entreprise
            ?: $lead->nom_complet
            ?: ($lead->email ?? 'Client ' . $lead->id);

        $typePersonne = $lead->type === 'Particulier' ? 'PHYSIQUE' : 'MORALE';
        $primaryType = $this->resolveClientPrimaryType();

        $payload = [
            'raison_sociale' => $raisonSociale,
            'type' => $primaryType,
            'code_tiers' => Tiers::generateCode('CLIENT'),
        ];

        if (Schema::hasColumn('tiers', 'type_tiers')) {
            $payload['type_tiers'] = 'CLIENT';
        }

        if (Schema::hasColumn('tiers', 'type_personne')) {
            $payload['type_personne'] = $typePersonne;
        }

        if (Schema::hasColumn('tiers', 'email') && $lead->email) {
            $payload['email'] = $lead->email;
        }

        if (Schema::hasColumn('tiers', 'telephone')) {
            $payload['telephone'] = $lead->telephone ?: 'NON RENSEIGNE';
        }

        if (Schema::hasColumn('tiers', 'adresse')) {
            $payload['adresse'] = $lead->getAttribute('adresse') ?: 'Adresse non renseignée';
        }

        if (Schema::hasColumn('tiers', 'code_postal')) {
            $payload['code_postal'] = $lead->getAttribute('code_postal') ?: '00000';
        }

        if (Schema::hasColumn('tiers', 'ville') && $lead->getAttribute('ville')) {
            $payload['ville'] = $lead->getAttribute('ville');
        }

        if (Schema::hasColumn('tiers', 'pays') && $lead->getAttribute('pays')) {
            $payload['pays'] = $lead->getAttribute('pays');
        }

        if (Schema::hasColumn('tiers', 'source_leads_id') && $lead->source_leads_id) {
            $payload['source_leads_id'] = $lead->source_leads_id;
        }

        if (Schema::hasColumn('tiers', 'secteur_activite_id') && $lead->secteur_activite_id) {
            $payload['secteur_activite_id'] = $lead->secteur_activite_id;
        }

        if (Schema::hasColumn('tiers', 'taille') && $lead->taille) {
            $payload['taille'] = $lead->taille;
        }

        if (Schema::hasColumn('tiers', 'notes')) {
            $note = 'Créé automatiquement depuis le lead #' . $lead->id;
            if ($lead->note_interne) {
                $note .= PHP_EOL . $lead->note_interne;
            }
            $payload['notes'] = $note;
        }

        if (Schema::hasColumn('tiers', 'actif')) {
            $payload['actif'] = true;
        }

        if (Schema::hasColumn('tiers', 'statut')) {
            $payload['statut'] = 'CONVERTI';
        }

        if (Schema::hasColumn('tiers', 'date_premier_contact')) {
            $payload['date_premier_contact'] = $lead->date_derniere_interaction;
        }

        if (Schema::hasColumn('tiers', 'date_derniere_action')) {
            $payload['date_derniere_action'] = now();
        }

        return $payload;
    }

    protected function updateExistingTiersFromLead(Tiers $tiers, Lead $lead): Tiers
    {
        $updates = [];
        $primaryType = $this->resolveClientPrimaryType();

        if (Schema::hasColumn('tiers', 'email') && !$tiers->email && $lead->email) {
            $updates['email'] = $lead->email;
        }

        if (Schema::hasColumn('tiers', 'telephone') && !$tiers->telephone && $lead->telephone) {
            $updates['telephone'] = $lead->telephone;
        }

        if (Schema::hasColumn('tiers', 'source_leads_id') && !$tiers->source_leads_id && $lead->source_leads_id) {
            $updates['source_leads_id'] = $lead->source_leads_id;
        }

        if (Schema::hasColumn('tiers', 'secteur_activite_id') && !$tiers->secteur_activite_id && $lead->secteur_activite_id) {
            $updates['secteur_activite_id'] = $lead->secteur_activite_id;
        }

        if (Schema::hasColumn('tiers', 'taille') && !$tiers->taille && $lead->taille) {
            $updates['taille'] = $lead->taille;
        }

        if (Schema::hasColumn('tiers', 'type') && $tiers->type !== $primaryType) {
            $updates['type'] = $primaryType;
        }

        if (Schema::hasColumn('tiers', 'type_tiers') && $tiers->type_tiers !== 'CLIENT') {
            $updates['type_tiers'] = 'CLIENT';
        }

        if (Schema::hasColumn('tiers', 'type_personne') && !$tiers->type_personne) {
            $updates['type_personne'] = $lead->type === 'Particulier' ? 'PHYSIQUE' : 'MORALE';
        }

        if (Schema::hasColumn('tiers', 'notes') && $lead->note_interne) {
            $notes = $tiers->notes ?? '';
            $ajout = 'Notes lead #' . $lead->id . ' : ' . $lead->note_interne;
            if (!str_contains($notes, $ajout)) {
                $updates['notes'] = trim($notes . PHP_EOL . $ajout);
            }
        }

        if (Schema::hasColumn('tiers', 'date_derniere_action')) {
            $updates['date_derniere_action'] = now();
        }

        if (!empty($updates)) {
            $this->updateTiers($updates, $tiers->id);
            $tiers = $tiers->fresh($this->relations);
        }

        return $tiers;
    }

    protected function attachLeadToTiersIfPossible(Lead $lead, Tiers $tiers): void
    {
        if (!Schema::hasColumn('leads', 'tiers_id')) {
            return;
        }

        $current = $lead->getAttribute('tiers_id');
        if ((int) $current === (int) $tiers->id) {
            return;
        }

        $lead->setAttribute('tiers_id', $tiers->id);
        $lead->saveQuietly();
    }

    /**
     * @param array $data
     * @param int $id
     * @return mixed
     */
    public function updateTiers(array $data, int $id): mixed
    {
        $tiers = Tiers::findOrFail($id);
        $tiers->update(array_merge($data, [
            'updated_by' => $this->getAuthenticatedUserId(),
            //'slug' => isset($data['raison_sociale']) ? Str::slug($data['raison_sociale']) : $tiers->slug,
        ]));
        return $tiers;
    }

    /**
     * @param string $type
     * @return Collection
     */
    public function getTiersByType(string $type): Collection
    {
        try {
            return Tiers::with($this->relations)
                ->byType($type)
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @return Collection
     */
    public function getActiveTiers(): Collection
    {
        try {
            return Tiers::with($this->relations)
                ->actifs()
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @return Collection
     */
    public function getClients(): Collection
    {
        try {
            return Tiers::with($this->relations)
                ->clients()
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @return Collection
     */
    public function getProspects(): Collection
    {
        try {
            return Tiers::with($this->relations)
                ->prospects()
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @return Collection
     */
    public function getFournisseurs(): Collection
    {
        try {
            return Tiers::with($this->relations)
                ->fournisseurs()
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Filtrer les tiers selon plusieurs critères
     * @param array $filters
     * @return Collection
     */
    public function filterTiers(array $filters = []): Collection
    {
        try {
            $query = Tiers::with($this->relations);

            // Filtrer par statut actif
            if (isset($filters['actif']) && $filters['actif'] !== null) {
                $query->where('actif', (bool)$filters['actif']);
            }

            // Filtrer par type
            if (isset($filters['type']) && !empty($filters['type'])) {
                $query->byType($filters['type']);
            }

            // Filtrer par type_tiers (CLIENT/FOURNISSEUR)
            if (isset($filters['type_tiers']) && !empty($filters['type_tiers'])) {
                $query->where('type_tiers', $filters['type_tiers']);
            }

            // Filtrer par type de personne
            if (isset($filters['type_personne']) && !empty($filters['type_personne'])) {
                $query->byTypePersonne($filters['type_personne']);
            }

            // Filtrer par statut
            if (isset($filters['statut']) && !empty($filters['statut'])) {
                $query->byStatut($filters['statut']);
            }

            // Filtrer par secteur d'activité
            if (isset($filters['secteur_activite_id']) && !empty($filters['secteur_activite_id'])) {
                $query->where('secteur_activite_id', $filters['secteur_activite_id']);
            }

            // Filtrer par source
            if (isset($filters['source_leads_id']) && !empty($filters['source_leads_id'])) {
                $query->where('source_leads_id', $filters['source_leads_id']);
            }

            // Filtrer par ville
            if (isset($filters['ville_id']) && !empty($filters['ville_id'])) {
                $query->where('ville_id', $filters['ville_id']);
            }

            // Recherche textuelle
            if (isset($filters['search']) && !empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function($q) use ($search) {
                    $q->where('raison_sociale', 'LIKE', "%{$search}%")
                      ->orWhere('code_tiers', 'LIKE', "%{$search}%")
                      ->orWhere('email', 'LIKE', "%{$search}%")
                      ->orWhere('telephone', 'LIKE', "%{$search}%")
                      ->orWhere('nom', 'LIKE', "%{$search}%")
                      ->orWhere('prenom', 'LIKE', "%{$search}%");
                });
            }

            return $query->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Récupérer les tiers avec pagination et filtres avancés
     * @param array $filters
     * @param int $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getTiersWithFilters(array $filters = [], int $perPage = 20): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        try {
            $query = Tiers::with($this->relations);

            // Filtrer par statut actif
            if (isset($filters['actif']) && $filters['actif'] !== null) {
                $query->where('actif', (bool)$filters['actif']);
            }

            // Filtrer par type
            if (isset($filters['type']) && !empty($filters['type'])) {
                if (is_array($filters['type'])) {
                    $query->whereIn('type', $filters['type']);
                } else {
                    $query->byType($filters['type']);
                }
            }

            // Filtrer par type_tiers (CLIENT/FOURNISSEUR)
            if (isset($filters['type_tiers']) && !empty($filters['type_tiers'])) {
                if (is_array($filters['type_tiers'])) {
                    $query->whereIn('type_tiers', $filters['type_tiers']);
                } else {
                    $query->where('type_tiers', $filters['type_tiers']);
                }
            }

            // Filtrer par type de personne
            if (isset($filters['type_personne']) && !empty($filters['type_personne'])) {
                if (is_array($filters['type_personne'])) {
                    $query->whereIn('type', ['Particulier', 'Entreprise', 'Organisation']); // Adapter selon votre logique
                } else {
                    $query->byTypePersonne($filters['type_personne']);
                }
            }

            // Filtrer par statut
            if (isset($filters['statut']) && !empty($filters['statut'])) {
                if (is_array($filters['statut'])) {
                    $query->whereIn('statut', $filters['statut']);
                } else {
                    $query->byStatut($filters['statut']);
                }
            }

            // Filtrer par secteur d'activité
            if (isset($filters['secteur_activite_id']) && !empty($filters['secteur_activite_id'])) {
                $query->where('secteur_activite_id', $filters['secteur_activite_id']);
            }

            // Filtrer par source
            if (isset($filters['source_leads_id']) && !empty($filters['source_leads_id'])) {
                $query->where('source_leads_id', $filters['source_leads_id']);
            }

            // Filtrer par ville
            if (isset($filters['ville_id']) && !empty($filters['ville_id'])) {
                $query->where('ville_id', $filters['ville_id']);
            }

            // Recherche textuelle
            if (isset($filters['search']) && !empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function($q) use ($search) {
                    $q->where('raison_sociale', 'LIKE', "%{$search}%")
                      ->orWhere('code_tiers', 'LIKE', "%{$search}%")
                      ->orWhere('email', 'LIKE', "%{$search}%")
                      ->orWhere('telephone', 'LIKE', "%{$search}%")
                      ->orWhere('nom', 'LIKE', "%{$search}%")
                      ->orWhere('prenom', 'LIKE', "%{$search}%");
                });
            }

            // Tri par défaut
            $sortBy = $filters['sort_by'] ?? 'created_at';
            $sortOrder = $filters['sort_order'] ?? 'desc';
            $query->orderBy($sortBy, $sortOrder);

            // Pagination
            return $query->paginate($perPage);
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Créer un nouveau statut pour un tiers
     */
    public function createStatutTiers(int $tiersId, string $type, $dateDevenir, bool $isConversion = false, ?string $notes = null): StatutTiers
    {
        return StatutTiers::create([
            'tiers_id' => $tiersId,
            'type' => $type,
            'date_devenir' => $dateDevenir,
            'date_conversation' => $isConversion ? now() : null,
            'notes_conversion' => $notes,
            'etat' => true,
            'created_by' => $this->getAuthenticatedUserId(),
        ]);
    }

    /**
     * Convertir un tiers (prospect -> client, client -> fournisseur, etc.)
     */
    public function convertirTiers(int $tiersId, string $nouveauType, ?string $notes = null): array
    {
        return DB::transaction(function () use ($tiersId, $nouveauType, $notes) {
            $tiers = Tiers::findOrFail($tiersId);

            // Vérifier si le tiers a déjà ce statut actif
            if ($tiers->hasStatutActif($nouveauType)) {
                throw new \Exception("Le tiers a déjà le statut {$nouveauType} actif.");
            }

            // Capturer le type initial pour le message de retour
            $typeInitial = $tiers->type;
            $statutDesactive = null;

            // Si c'est un prospect qui devient client ou fournisseur, désactiver le statut prospect
            if ($typeInitial === 'PROSPECT' && in_array($nouveauType, ['CLIENT', 'FOURNISSEUR'])) {
                $this->desactiverStatutSansRecalcul($tiersId, 'PROSPECT');
                $statutDesactive = 'PROSPECT';
            }

            // Créer le nouveau statut
            $nouveauStatut = $this->createStatutTiers(
                $tiersId,
                $nouveauType,
                now(),
                true,
                $notes
            );

            // Mettre à jour le type principal du tiers selon la priorité :
            // FOURNISSEUR > CLIENT > PROSPECT
            $typesActifs = $tiers->getTypesStatutsActifs();
            $typesActifs[] = $nouveauType;
            $typesActifs = array_unique($typesActifs);

            if (in_array('FOURNISSEUR', $typesActifs)) {
                $tiers->update(['type' => 'FOURNISSEUR']);
            } elseif (in_array('CLIENT', $typesActifs)) {
                $tiers->update(['type' => 'CLIENT']);
            } else {
                $tiers->update(['type' => 'PROSPECT']);
            }

            return [
                'tiers' => $tiers->fresh($this->relations),
                'nouveau_statut' => $nouveauStatut,
                'message' => "Conversion réussie : {$tiers->raison_sociale} est maintenant {$nouveauType}",
                'statut_desactive' => $statutDesactive
            ];
        });
    }

    /**
     * Désactiver un statut spécifique d'un tiers
     */
    public function desactiverStatut(int $tiersId, string $type): bool
    {
        return DB::transaction(function () use ($tiersId, $type) {
            $statut = StatutTiers::where('tiers_id', $tiersId)
                                ->where('type', $type)
                                ->where('etat', true)
                                ->first();

            if (!$statut) {
                throw new \Exception("Aucun statut {$type} actif trouvé pour ce tiers.");
            }

            $statut->update([
                'etat' => false,
                'updated_by' => $this->getAuthenticatedUserId()
            ]);

            // Recalculer le type principal du tiers
            $tiers = Tiers::findOrFail($tiersId);
            $typesActifs = $tiers->getTypesStatutsActifs();

            if (empty($typesActifs)) {
                // Si aucun statut actif, remettre en prospect
                $tiers->update(['type' => 'PROSPECT']);
            } else {
                // Prendre le type avec la priorité la plus élevée
                if (in_array('FOURNISSEUR', $typesActifs)) {
                    $tiers->update(['type' => 'FOURNISSEUR']);
                } elseif (in_array('CLIENT', $typesActifs)) {
                    $tiers->update(['type' => 'CLIENT']);
                } else {
                    $tiers->update(['type' => 'PROSPECT']);
                }
            }

            return true;
        });
    }

    /**
     * Désactiver un statut sans recalculer le type principal (pour usage interne)
     */
    private function desactiverStatutSansRecalcul(int $tiersId, string $type): bool
    {
        $statut = StatutTiers::where('tiers_id', $tiersId)
                            ->where('type', $type)
                            ->where('etat', true)
                            ->first();

        if ($statut) {
            $statut->update([
                'etat' => false,
                'updated_by' => $this->getAuthenticatedUserId()
            ]);
            return true;
        }

        return false;
    }

    /**
     * Obtenir l'historique des statuts d'un tiers
     */
    public function getHistoriqueStatuts(int $tiersId): Collection
    {
        return StatutTiers::with(['created_by', 'updated_by'])
                         ->where('tiers_id', $tiersId)
                         ->orderBy('date_devenir', 'desc')
                         ->get();
    }

    /**
     * Obtenir les statistiques des conversions
     */
    public function getStatistiquesConversions(): array
    {
        return [
            'total_conversions' => StatutTiers::where('date_conversation', '!=', null)->count(),
            'prospects_vers_clients' => StatutTiers::where('type', 'CLIENT')
                                                 ->where('date_conversation', '!=', null)->count(),
            'clients_vers_fournisseurs' => StatutTiers::where('type', 'FOURNISSEUR')
                                                     ->where('date_conversation', '!=', null)->count(),
            'conversions_ce_mois' => StatutTiers::where('date_conversation', '!=', null)
                                               ->whereMonth('date_conversation', now()->month)
                                               ->whereYear('date_conversation', now()->year)
                                               ->count(),
        ];
    }

    protected function resolveClientPrimaryType(): string
    {
        return 'CLIENT';
    }

    protected function resolveClientPersonType(Lead $lead): string
    {
        return $lead->type === 'Particulier' ? 'PHYSIQUE' : 'MORALE';
    }
}

