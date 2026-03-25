<?php

namespace Asnec\Crm\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Crm\App\Interfaces\TiersInterface;
use Asnec\Crm\App\Models\Tiers;
use Asnec\Crm\App\Models\StatutTiers;
use Asnec\Crm\App\Models\Lead;
use Asnec\Comptabilite\App\Models\PlanComptableInstance;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Service de gestion des Tiers (Clients, Fournisseurs, Prospects)
 * 
 * Ce service centralise toute la logique métier liée aux tiers :
 * - CRUD de base (création, lecture, mise à jour, suppression)
 * - Filtrage et recherche avancée
 * - Conversion entre types (Prospect -> Client, Client -> Fournisseur)
 * - Gestion des statuts multiples (un tiers peut être à la fois Client et Fournisseur)
 * - Intégration avec les Leads (conversion automatique)
 * 
 * IMPORTANCE : Service critique du module CRM, utilisé par :
 * - TiersController (API REST)
 * - LeadService (conversion Lead -> Tiers)
 * - FactureService (référencement des clients/fournisseurs)
 * - OpportuniteService (association avec les tiers)
 * 
 * @see TiersInterface Interface contractuelle du service
 * @see TiersController Contrôleur API qui utilise ce service
 * @see Tiers Modèle Eloquent des tiers
 */
class TiersService implements TiersInterface
{
    use AuthUserTrait;

    /**
     * Relations Eloquent à charger systématiquement avec les tiers
     * Optimise les requêtes en évitant le problème N+1
     * 
     * Relations chargées :
     * - created_by, updated_by : Utilisateurs ayant créé/modifié
     * - statutsActifs : Statuts actifs du tiers (CLIENT, FOURNISSEUR, PROSPECT)
     * - statutActuel : Statut principal actuel
     * - contactsActifs : Contacts associés au tiers
     * - contactPrincipal : Contact principal du tiers
     */
    public $relations = ['created_by', 'updated_by', 'statutsActifs', 'statutActuel', 'contactsActifs', 'contactPrincipal'];

    /**
     * Récupérer un ou tous les tiers avec leurs relations
     * 
     * IMPORTANCE : Fonction de base pour la lecture des tiers
     * Utilisée par : TiersController::show(), getAllTiers()
     * 
     * LOGIQUE :
     * - Si $id fourni : retourne un seul tiers avec relations complètes (ville, sourceLead, secteurActivite)
     * - Si $id null : retourne tous les tiers avec relations de base
     * 
     * LIENS :
     * - Utilise $this->relations pour charger les relations communes
     * - Charge des relations supplémentaires pour un tiers spécifique
     * 
     * @param int|null $id ID du tiers à récupérer (null = tous les tiers)
     * @return mixed Tiers unique ou Collection de tous les tiers
     */
    public function getAllTiers(int $id = null): mixed
    {
        $tiers = Tiers::with($this->relations);
        if ($id) {
            $tiers = $tiers->findOrFail($id);
            // Charger les relations supplémentaires, y compris ville.pays pour avoir le pays
            $tiers->loadMissing(['ville.pays', 'sourceLead', 'secteurActivite']);
            return $tiers;
        }
        return $tiers->get();
    }

    /**
     * Créer un nouveau tiers dans la base de données
     * 
     * IMPORTANCE : Fonction centrale pour la création de tiers
     * Utilisée par : TiersController::store(), ensureClientFromLead()
     * 
     * LOGIQUE :
     * 1. Nettoie les données (retire 'ville' et 'pays' qui sont des relations, pas des colonnes)
     * 2. Crée le tiers avec l'utilisateur authentifié comme créateur
     * 3. Crée automatiquement le statut initial dans la table statut_tiers
     *    (permet la gestion multi-statuts : un tiers peut être Client ET Fournisseur)
     * 
     * TRANSACTION : Utilise une transaction DB pour garantir la cohérence :
     * - Si la création du statut échoue, le tiers n'est pas créé
     * 
     * LIENS :
     * - Appelle createStatutTiers() pour créer le statut initial
     * - Utilisé par buildClientTiersPayloadFromLead() lors de la conversion Lead -> Tiers
     * 
     * @param array $data Données du tiers (raison_sociale, nom, prenom, type, type_personne, etc.)
     * @return mixed Instance du tiers créé
     * @throws \Exception En cas d'erreur de création
     */
    public function createTiers(array $data): mixed
    {
        return DB::transaction(function () use ($data) {
            // Retirer les champs qui n'existent pas dans la table
            $filteredData = $data;
            unset($filteredData['ville'], $filteredData['pays']);
            
            // Appliquer les valeurs par défaut pour les champs requis (NOT NULL)
            // code_postal, adresse, telephone sont requis en base de données
            if (empty($filteredData['code_postal']) || $filteredData['code_postal'] === null) {
                $filteredData['code_postal'] = '0000';
            }
            
            if (empty($filteredData['adresse']) || $filteredData['adresse'] === null) {
                $filteredData['adresse'] = 'Adresse non renseignée';
            }
            
            if (empty($filteredData['telephone']) || $filteredData['telephone'] === null) {
                $filteredData['telephone'] = '0000000000';
            }
            
            // Assigner automatiquement les comptes par défaut si non fournis
            if (empty($filteredData['compte_defaut_client_id'])) {
                // Chercher d'abord le compte avec le code exact "411"
                $compteClientDefaut = PlanComptableInstance::where('code', '411')->first();
                
                // Si pas trouvé, chercher le premier compte qui commence par "411"
                if (!$compteClientDefaut) {
                    $compteClientDefaut = PlanComptableInstance::where('code', 'LIKE', '411%')
                        ->orderBy('code')
                        ->first();
                }
                
                if ($compteClientDefaut) {
                    $filteredData['compte_defaut_client_id'] = $compteClientDefaut->id;
                }
            }
            
            if (empty($filteredData['compte_defaut_fournisseur_id'])) {
                // Chercher d'abord le compte avec le code exact "401"
                $compteFournisseurDefaut = PlanComptableInstance::where('code', '401')->first();
                
                // Si pas trouvé, chercher le premier compte qui commence par "401"
                if (!$compteFournisseurDefaut) {
                    $compteFournisseurDefaut = PlanComptableInstance::where('code', 'LIKE', '401%')
                        ->orderBy('code')
                        ->first();
                }
                
                if ($compteFournisseurDefaut) {
                    $filteredData['compte_defaut_fournisseur_id'] = $compteFournisseurDefaut->id;
                }
            }
            
            $tiers = Tiers::create(array_merge($filteredData, [
                'created_by' => $this->getAuthenticatedUserId(),
            ]));

            // Créer le statut initial dans la table statut_tiers
            $this->createStatutTiers($tiers->id, $data['type'], now(), false);

            // Recharger le tiers avec toutes les relations pour avoir les données complètes
            // Ne pas charger updated_by lors de la création (il est null)
            $tiers->loadMissing(['ville.pays', 'sourceLead', 'secteurActivite', 'created_by']);

            return $tiers;
        });
    }

    /**
     * Garantir qu'un Client existe à partir d'un Lead
     * 
     * IMPORTANCE : Fonction d'intégration CRM essentielle
     * Utilisée lors de la conversion d'un Lead en Client (ex: opportunité gagnée)
     * 
     * LOGIQUE :
     * 1. Cherche un tiers existant correspondant au lead (par email, téléphone, raison sociale)
     * 2. Si trouvé : met à jour le tiers existant avec les données du lead
     * 3. Si non trouvé : crée un nouveau tiers à partir du lead
     * 4. Vérifie/ajoute le statut CLIENT si nécessaire
     * 5. Lie le lead au tiers créé/trouvé
     * 
     * CAS D'USAGE :
     * - Conversion automatique Lead -> Client lors d'une opportunité gagnée
     * - Création de facture nécessitant un client
     * - Synchronisation des données Lead vers Tiers
     * 
     * LIENS :
     * - Utilise findExistingTiersForLead() pour chercher un tiers existant
     * - Utilise updateExistingTiersFromLead() pour mettre à jour un tiers existant
     * - Utilise buildClientTiersPayloadFromLead() pour créer un nouveau tiers
     * - Utilise createTiers() pour créer le tiers
     * - Utilise convertirTiers() pour ajouter le statut CLIENT si nécessaire
     * - Utilise attachLeadToTiersIfPossible() pour lier le lead au tiers
     * 
     * @param Lead $lead Lead à convertir en Client
     * @return Tiers Tiers client créé ou mis à jour
     */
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

    /**
     * Chercher un tiers existant correspondant à un Lead
     * 
     * IMPORTANCE : Évite les doublons lors de la conversion Lead -> Tiers
     * Utilisée par : ensureClientFromLead()
     * 
     * LOGIQUE DE RECHERCHE (par ordre de priorité) :
     * 1. Par tiers_id direct si la colonne existe dans la table leads
     * 2. Par email (correspondance exacte)
     * 3. Par téléphone (correspondance exacte)
     * 4. Par raison sociale (entreprise ou nom_complet du lead)
     * 
     * RETOUR : Le premier tiers trouvé ou null si aucun correspondant
     * 
     * LIENS :
     * - Appelée par ensureClientFromLead() avant de créer un nouveau tiers
     * - Utilise les relations $this->relations pour optimiser les requêtes
     * 
     * @param Lead $lead Lead pour lequel chercher un tiers existant
     * @return Tiers|null Tiers existant trouvé ou null
     */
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

    /**
     * Construire le payload de création d'un Tiers à partir d'un Lead
     * 
     * IMPORTANCE : Transformation des données Lead -> Tiers
     * Utilisée par : ensureClientFromLead() lors de la création d'un nouveau tiers
     * 
     * LOGIQUE :
     * 1. Détermine la raison sociale (entreprise > nom_complet > email > "Client {id}")
     * 2. Détermine le type de personne (Particulier, Entreprise ou Organisation)
     * 3. Génère le code_tiers automatiquement (CLI00001, CLI00002, etc.)
     * 4. Mappe tous les champs du Lead vers les champs Tiers
     * 5. Gère les valeurs par défaut pour les champs obligatoires
     * 
     * SÉCURITÉ : Vérifie l'existence des colonnes avec Schema::hasColumn()
     * Permet d'éviter les erreurs si la structure de la table change
     * 
     * LIENS :
     * - Utilisée par ensureClientFromLead() pour créer un nouveau tiers
     * - Les données générées sont passées à createTiers()
     * - Utilise Tiers::generateCode() pour générer le code_tiers
     * 
     * @param Lead $lead Lead source des données
     * @return array Payload prêt pour createTiers()
     */
    protected function buildClientTiersPayloadFromLead(Lead $lead): array
    {
        $raisonSociale = $lead->entreprise
            ?: $lead->nom_complet
            ?: ($lead->email ?? 'Client ' . $lead->id);

        $typePersonne = $lead->type; // Entreprise, Organisation ou Particulier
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

        if (Schema::hasColumn('tiers', 'ville_id') && $lead->ville_id) {
            $payload['ville_id'] = $lead->ville_id;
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

        if (Schema::hasColumn('tiers', 'date_premier_contact')) {
            $payload['date_premier_contact'] = $lead->date_derniere_interaction;
        }

        if (Schema::hasColumn('tiers', 'date_derniere_action')) {
            $payload['date_derniere_action'] = now();
        }

        return $payload;
    }

    /**
     * Mettre à jour un tiers existant avec les données d'un Lead
     * 
     * IMPORTANCE : Synchronisation des données Lead -> Tiers existant
     * Utilisée par : ensureClientFromLead() quand un tiers correspondant est trouvé
     * 
     * LOGIQUE :
     * 1. Ne met à jour que les champs vides du tiers avec les données du lead
     * 2. Ne remplace pas les données existantes (préserve l'intégrité)
     * 3. Met à jour la date_derniere_action pour tracer l'activité
     * 4. Ajoute les notes du lead aux notes existantes du tiers
     * 
     * STRATÉGIE : Mise à jour incrémentale (ne remplace que si vide)
     * - Évite d'écraser des données plus complètes dans le tiers
     * - Permet d'enrichir progressivement les données du tiers
     * 
     * LIENS :
     * - Appelée par ensureClientFromLead() pour enrichir un tiers existant
     * - Utilise updateTiers() pour effectuer la mise à jour
     * - Met à jour date_derniere_action pour le suivi d'activité
     * 
     * @param Tiers $tiers Tiers existant à mettre à jour
     * @param Lead $lead Lead source des nouvelles données
     * @return Tiers Tiers mis à jour avec les données du lead
     */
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

        if (Schema::hasColumn('tiers', 'ville_id') && !$tiers->ville_id && $lead->ville_id) {
            $updates['ville_id'] = $lead->ville_id;
        }

        if (Schema::hasColumn('tiers', 'type') && $tiers->type !== $primaryType) {
            $updates['type'] = $primaryType;
        }

        if (Schema::hasColumn('tiers', 'type_tiers') && $tiers->type_tiers !== 'CLIENT') {
            $updates['type_tiers'] = 'CLIENT';
        }

        if (Schema::hasColumn('tiers', 'type_personne') && !$tiers->type_personne) {
            $updates['type_personne'] = $lead->type; // Entreprise, Organisation ou Particulier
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

    /**
     * Lier un Lead à un Tiers si la colonne tiers_id existe
     * 
     * IMPORTANCE : Création du lien bidirectionnel Lead <-> Tiers
     * Utilisée par : ensureClientFromLead() après création/mise à jour du tiers
     * 
     * LOGIQUE :
     * 1. Vérifie si la colonne tiers_id existe dans la table leads
     * 2. Si oui et que le lead n'est pas déjà lié à ce tiers : met à jour tiers_id
     * 3. Utilise saveQuietly() pour éviter de déclencher les événements Eloquent
     * 
     * SÉCURITÉ : Vérifie l'existence de la colonne avant de l'utiliser
     * Permet la compatibilité avec différentes versions de la base de données
     * 
     * LIENS :
     * - Appelée par ensureClientFromLead() pour finaliser le lien
     * - Permet de retrouver le tiers à partir du lead
     * 
     * @param Lead $lead Lead à lier au tiers
     * @param Tiers $tiers Tiers auquel lier le lead
     * @return void
     */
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
     * Mettre à jour un tiers existant
     * 
     * IMPORTANCE : Fonction centrale pour la modification de tiers
     * Utilisée par : TiersController::update(), updateExistingTiersFromLead()
     * 
     * LOGIQUE :
     * 1. Récupère le tiers par ID (lance une exception si non trouvé)
     * 2. Nettoie les données (retire 'ville' et 'pays' qui sont des relations)
     * 3. Met à jour le tiers avec l'utilisateur authentifié comme modificateur
     * 4. Retourne le tiers mis à jour
     * 
     * AUDIT : Enregistre automatiquement updated_by pour la traçabilité
     * 
     * LIENS :
     * - Utilisée par TiersController::update() pour les modifications manuelles
     * - Utilisée par updateExistingTiersFromLead() pour la synchronisation Lead -> Tiers
     * - Utilise getAuthenticatedUserId() pour l'audit
     * 
     * @param array $data Données à mettre à jour (partielles ou complètes)
     * @param int $id ID du tiers à modifier
     * @return mixed Instance du tiers mis à jour
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException Si le tiers n'existe pas
     */
    public function updateTiers(array $data, int $id): mixed
    {
        $tiers = Tiers::findOrFail($id);
        
        // Retirer les champs qui n'existent pas dans la table
        $filteredData = $data;
        unset($filteredData['ville'], $filteredData['pays']);
        
        // Appliquer les valeurs par défaut pour les champs requis (NOT NULL) si vides
        // code_postal, adresse, telephone sont requis en base de données
        if (isset($filteredData['code_postal']) && (empty($filteredData['code_postal']) || $filteredData['code_postal'] === null)) {
            $filteredData['code_postal'] = '0000';
        }
        
        if (isset($filteredData['adresse']) && (empty($filteredData['adresse']) || $filteredData['adresse'] === null)) {
            $filteredData['adresse'] = 'Adresse non renseignée';
        }
        
        if (isset($filteredData['telephone']) && (empty($filteredData['telephone']) || $filteredData['telephone'] === null)) {
            $filteredData['telephone'] = '0000000000';
        }
        
        // Assigner automatiquement les comptes par défaut si non fournis et non déjà définis
        if (empty($filteredData['compte_defaut_client_id']) && empty($tiers->compte_defaut_client_id)) {
            // Chercher d'abord le compte avec le code exact "411"
            $compteClientDefaut = PlanComptableInstance::where('code', '411')->first();
            
            // Si pas trouvé, chercher le premier compte qui commence par "411"
            if (!$compteClientDefaut) {
                $compteClientDefaut = PlanComptableInstance::where('code', 'LIKE', '411%')
                    ->orderBy('code')
                    ->first();
            }
            
            if ($compteClientDefaut) {
                $filteredData['compte_defaut_client_id'] = $compteClientDefaut->id;
            }
        }
        
        if (empty($filteredData['compte_defaut_fournisseur_id']) && empty($tiers->compte_defaut_fournisseur_id)) {
            // Chercher d'abord le compte avec le code exact "401"
            $compteFournisseurDefaut = PlanComptableInstance::where('code', '401')->first();
            
            // Si pas trouvé, chercher le premier compte qui commence par "401"
            if (!$compteFournisseurDefaut) {
                $compteFournisseurDefaut = PlanComptableInstance::where('code', 'LIKE', '401%')
                    ->orderBy('code')
                    ->first();
            }
            
            if ($compteFournisseurDefaut) {
                $filteredData['compte_defaut_fournisseur_id'] = $compteFournisseurDefaut->id;
            }
        }
        
        $tiers->update(array_merge($filteredData, [
            'updated_by' => $this->getAuthenticatedUserId(),
            //'slug' => isset($data['raison_sociale']) ? Str::slug($data['raison_sociale']) : $tiers->slug,
        ]));

        // Recharger le tiers avec toutes les relations pour avoir les données complètes
        $tiers->refresh();
        $tiers->loadMissing(['ville.pays', 'sourceLead', 'secteurActivite', 'created_by', 'updated_by']);

        // Synchroniser les champs communs vers le Lead lié (si existant)
        app(LeadTiersSyncService::class)->syncLeadFromTiers($tiers, $filteredData);

        return $tiers;
    }

    /**
     * Récupérer tous les tiers d'un type spécifique
     * 
     * IMPORTANCE : Filtrage simple par type (CLIENT, FOURNISSEUR, PROSPECT)
     * Utilisée par : TiersController::getByType()
     * 
     * LOGIQUE :
     * - Utilise le scope byType() du modèle Tiers
     * - Charge automatiquement toutes les relations définies dans $this->relations
     * - Gère les erreurs avec logging détaillé
     * 
     * LIENS :
     * - Utilise le scope Tiers::byType() pour le filtrage
     * - Utilise $this->relations pour optimiser les requêtes
     * 
     * @param string $type Type de tiers (CLIENT, FOURNISSEUR, PROSPECT)
     * @return Collection Collection de tous les tiers du type spécifié
     * @throws \Exception En cas d'erreur (loggée dans asnec-health)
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
     * Récupérer tous les tiers actifs
     * 
     * IMPORTANCE : Filtre les tiers utilisables dans l'application
     * Utilisée par : TiersController::getActiveTiers()
     * 
     * LOGIQUE :
     * - Utilise le scope actifs() du modèle Tiers (WHERE actif = true)
     * - Charge automatiquement toutes les relations
     * 
     * CAS D'USAGE :
     * - Listes déroulantes de sélection de clients/fournisseurs
     * - Filtrage des tiers disponibles pour création de factures
     * 
     * LIENS :
     * - Utilise le scope Tiers::actifs() pour le filtrage
     * - Utilise $this->relations pour optimiser les requêtes
     * 
     * @return Collection Collection de tous les tiers actifs
     * @throws \Exception En cas d'erreur (loggée dans asnec-health)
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
     * Récupérer tous les clients
     * 
     * IMPORTANCE : Accès rapide à tous les clients
     * Utilisée par : TiersController::getClients()
     * 
     * LOGIQUE :
     * - Utilise le scope clients() du modèle Tiers (WHERE type = 'CLIENT')
     * - Charge automatiquement toutes les relations
     * 
     * CAS D'USAGE :
     * - Liste des clients pour création de factures
     * - Statistiques clients
     * - Export de données clients
     * 
     * LIENS :
     * - Utilise le scope Tiers::clients() pour le filtrage
     * - Utilise $this->relations pour optimiser les requêtes
     * 
     * @return Collection Collection de tous les clients
     * @throws \Exception En cas d'erreur (loggée dans asnec-health)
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
     * Récupérer tous les prospects
     * 
     * IMPORTANCE : Accès rapide à tous les prospects
     * Utilisée par : TiersController::getProspects()
     * 
     * LOGIQUE :
     * - Utilise le scope prospects() du modèle Tiers (WHERE type = 'PROSPECT')
     * - Charge automatiquement toutes les relations
     * 
     * CAS D'USAGE :
     * - Liste des prospects à convertir en clients
     * - Suivi des prospects
     * - Statistiques de conversion
     * 
     * LIENS :
     * - Utilise le scope Tiers::prospects() pour le filtrage
     * - Utilise $this->relations pour optimiser les requêtes
     * 
     * @return Collection Collection de tous les prospects
     * @throws \Exception En cas d'erreur (loggée dans asnec-health)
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
     * Récupérer tous les fournisseurs
     * 
     * IMPORTANCE : Accès rapide à tous les fournisseurs
     * Utilisée par : TiersController::getFournisseurs()
     * 
     * LOGIQUE :
     * - Utilise le scope fournisseurs() du modèle Tiers (WHERE type = 'FOURNISSEUR')
     * - Charge automatiquement toutes les relations
     * 
     * CAS D'USAGE :
     * - Liste des fournisseurs pour création de factures fournisseur
     * - Gestion des commandes fournisseurs
     * - Statistiques fournisseurs
     * 
     * LIENS :
     * - Utilise le scope Tiers::fournisseurs() pour le filtrage
     * - Utilise $this->relations pour optimiser les requêtes
     * 
     * @return Collection Collection de tous les fournisseurs
     * @throws \Exception En cas d'erreur (loggée dans asnec-health)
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
     * Filtrer les tiers selon plusieurs critères (sans pagination)
     * 
     * IMPORTANCE : Recherche et filtrage avancé des tiers
     * Utilisée par : TiersController::index()
     * 
     * LOGIQUE DE FILTRAGE :
     * 1. Filtre par statut actif (actif = true/false)
     * 2. Filtre par type principal (CLIENT, FOURNISSEUR, PROSPECT)
     * 3. Filtre par type_tiers (distinction CLIENT/FOURNISSEUR)
     * 4. Filtre par type de personne (Entreprise, Organisation, Particulier)
     * 5. Filtre par secteur d'activité (secteur_activite_id)
     * 6. Filtre par source de lead (source_leads_id)
     * 7. Filtre par ville (ville_id)
     * 8. Recherche textuelle dans : raison_sociale, code_tiers, email, telephone, nom, prenom
     * 
     * DIFFÉRENCE AVEC getTiersWithFilters() :
     * - Cette fonction retourne une Collection (tous les résultats)
     * - getTiersWithFilters() retourne un LengthAwarePaginator (paginé)
     * 
     * LIENS :
     * - Utilise les scopes du modèle Tiers (byType, byTypePersonne)
     * - Utilise $this->relations pour optimiser les requêtes
     * - Utilisée par TiersController::index() pour les listes complètes
     * 
     * @param array $filters Tableau de filtres :
     *   - actif: bool
     *   - type: string (CLIENT, FOURNISSEUR, PROSPECT)
     *   - type_tiers: string
     *   - type_personne: string (Entreprise, Organisation, Particulier)
     *   - secteur_activite_id: int
     *   - source_leads_id: int
     *   - ville_id: int
     *   - search: string (recherche textuelle)
     * @return Collection Collection de tous les tiers correspondant aux filtres
     * @throws \Exception En cas d'erreur (loggée dans asnec-health)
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
     * 
     * IMPORTANCE : Fonction principale pour les listes paginées dans le frontend
     * Utilisée par : TiersController::getTiersFiltered()
     * 
     * LOGIQUE :
     * 1. Applique les mêmes filtres que filterTiers()
     * 2. Supporte les filtres multiples (tableaux) pour type et type_tiers
     * 3. Charge la relation ville.pays pour l'affichage complet
     * 4. Applique un tri (par défaut : created_at DESC)
     * 5. Pagine les résultats (par défaut : 20 par page)
     * 
     * DIFFÉRENCE AVEC filterTiers() :
     * - Cette fonction retourne un LengthAwarePaginator (paginé)
     * - filterTiers() retourne une Collection (tous les résultats)
     * - Supporte les filtres multiples (tableaux)
     * - Charge la relation ville.pays supplémentaire
     * 
     * PERFORMANCE :
     * - Pagination pour limiter le nombre de résultats
     * - Chargement eager des relations pour éviter N+1
     * 
     * LIENS :
     * - Utilisée par TiersController::getTiersFiltered() pour les listes frontend
     * - Utilise les mêmes scopes que filterTiers()
     * - Utilise $this->relations + ['ville.pays'] pour optimiser les requêtes
     * 
     * @param array $filters Tableau de filtres (même structure que filterTiers())
     *   - sort_by: string (colonne de tri, défaut: 'created_at')
     *   - sort_order: string ('asc' ou 'desc', défaut: 'desc')
     * @param int $perPage Nombre d'éléments par page (défaut: 20)
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator Résultats paginés
     * @throws \Exception En cas d'erreur (loggée dans asnec-health)
     */
    public function getTiersWithFilters(array $filters = [], int $perPage = 20): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        try {
            $query = Tiers::with(array_merge($this->relations, ['ville.pays']));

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
     * Créer un nouveau statut pour un tiers dans la table statut_tiers
     * 
     * IMPORTANCE : Gestion du système multi-statuts des tiers
     * Permet à un tiers d'avoir plusieurs statuts actifs simultanément (ex: Client ET Fournisseur)
     * 
     * LOGIQUE :
     * 1. Crée un enregistrement dans la table statut_tiers
     * 2. Enregistre la date de devenir du statut
     * 3. Si isConversion = true : enregistre la date de conversion et les notes
     * 4. Marque le statut comme actif (etat = true)
     * 5. Enregistre l'utilisateur créateur pour l'audit
     * 
     * SYSTÈME MULTI-STATUTS :
     * Un tiers peut avoir plusieurs statuts actifs en même temps :
     * - Un tiers peut être à la fois CLIENT et FOURNISSEUR
     * - Chaque statut a sa propre date de devenir
     * - Les statuts peuvent être désactivés individuellement
     * 
     * LIENS :
     * - Appelée par createTiers() pour créer le statut initial
     * - Appelée par convertirTiers() pour ajouter un nouveau statut
     * - Utilisée par le système de conversion Prospect -> Client -> Fournisseur
     * 
     * @param int $tiersId ID du tiers
     * @param string $type Type de statut (CLIENT, FOURNISSEUR, PROSPECT)
     * @param mixed $dateDevenir Date à laquelle le tiers a obtenu ce statut
     * @param bool $isConversion Si true, c'est une conversion (enregistre date_conversation)
     * @param string|null $notes Notes sur la conversion (optionnel)
     * @return StatutTiers Instance du statut créé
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
     * Convertir un tiers vers un nouveau type (système de conversion)
     * 
     * IMPORTANCE : Fonction centrale du système de conversion multi-statuts
     * Permet de faire évoluer un tiers : Prospect -> Client -> Fournisseur
     * Utilisée par : TiersController::convertirTiers(), ensureClientFromLead()
     * 
     * LOGIQUE DE CONVERSION :
     * 1. Vérifie que le tiers n'a pas déjà ce statut actif (évite les doublons)
     * 2. Si c'est un PROSPECT qui devient CLIENT ou FOURNISSEUR :
     *    - Désactive automatiquement le statut PROSPECT
     * 3. Crée le nouveau statut avec isConversion = true
     * 4. Recalcule le type principal selon la priorité :
     *    - FOURNISSEUR > CLIENT > PROSPECT
     *    (si un tiers est Client ET Fournisseur, type = FOURNISSEUR)
     * 
     * TRANSACTION : Utilise une transaction DB pour garantir la cohérence
     * 
     * PRIORITÉ DES TYPES :
     * - FOURNISSEUR : priorité la plus élevée
     * - CLIENT : priorité moyenne
     * - PROSPECT : priorité la plus basse
     * 
     * EXEMPLES DE CONVERSIONS :
     * - Prospect -> Client : désactive PROSPECT, crée CLIENT, type = CLIENT
     * - Client -> Fournisseur : garde CLIENT actif, crée FOURNISSEUR, type = FOURNISSEUR
     * - Prospect -> Fournisseur : désactive PROSPECT, crée FOURNISSEUR, type = FOURNISSEUR
     * 
     * LIENS :
     * - Utilise hasStatutActif() pour vérifier l'existence du statut
     * - Utilise desactiverStatutSansRecalcul() pour désactiver PROSPECT
     * - Utilise createStatutTiers() pour créer le nouveau statut
     * - Utilise getTypesStatutsActifs() pour recalculer le type principal
     * 
     * @param int $tiersId ID du tiers à convertir
     * @param string $nouveauType Nouveau type (CLIENT, FOURNISSEUR, PROSPECT)
     * @param string|null $notes Notes sur la conversion (optionnel)
     * @return array Tableau contenant :
     *   - tiers: Tiers mis à jour
     *   - nouveau_statut: StatutTiers créé
     *   - message: Message de confirmation
     *   - statut_desactive: Type désactivé (si applicable)
     * @throws \Exception Si le tiers a déjà ce statut actif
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
     * 
     * IMPORTANCE : Permet de retirer un statut à un tiers (ex: retirer CLIENT, garder FOURNISSEUR)
     * Utilisée par : TiersController::desactiverStatut()
     * 
     * LOGIQUE :
     * 1. Trouve le statut actif du type spécifié pour ce tiers
     * 2. Le marque comme inactif (etat = false)
     * 3. Recalcule le type principal selon les statuts restants :
     *    - Si aucun statut actif : remet en PROSPECT
     *    - Sinon : prend le type avec la priorité la plus élevée
     * 
     * TRANSACTION : Utilise une transaction DB pour garantir la cohérence
     * 
     * CAS D'USAGE :
     * - Un client qui n'est plus client mais reste fournisseur
     * - Un fournisseur qui n'est plus fournisseur mais reste client
     * - Retirer tous les statuts (retour en prospect)
     * 
     * PRIORITÉ DES TYPES (pour le recalcul) :
     * - FOURNISSEUR > CLIENT > PROSPECT
     * 
     * LIENS :
     * - Utilise getTypesStatutsActifs() pour recalculer le type principal
     * - Utilise updateTiers() pour mettre à jour le type principal
     * - Différente de desactiverStatutSansRecalcul() qui ne recalcule pas
     * 
     * @param int $tiersId ID du tiers
     * @param string $type Type de statut à désactiver (CLIENT, FOURNISSEUR, PROSPECT)
     * @return bool true si le statut a été désactivé avec succès
     * @throws \Exception Si aucun statut actif de ce type n'existe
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
     * Désactiver un statut sans recalculer le type principal (usage interne uniquement)
     * 
     * IMPORTANCE : Fonction utilitaire pour convertirTiers()
     * Permet de désactiver PROSPECT lors d'une conversion sans recalculer immédiatement
     * 
     * LOGIQUE :
     * - Trouve le statut actif du type spécifié
     * - Le marque comme inactif
     * - NE recalcule PAS le type principal (contrairement à desactiverStatut())
     * 
     * POURQUOI SANS RECALCUL :
     * - Lors d'une conversion, on désactive l'ancien statut ET on crée le nouveau
     * - Le recalcul se fait après la création du nouveau statut dans convertirTiers()
     * - Évite de recalculer deux fois (une fois ici, une fois dans convertirTiers())
     * 
     * VISIBILITÉ : private - usage interne uniquement
     * Ne doit pas être appelée directement depuis l'extérieur
     * 
     * LIENS :
     * - Appelée uniquement par convertirTiers() lors de la conversion Prospect -> Client/Fournisseur
     * - Le recalcul final est fait dans convertirTiers() après création du nouveau statut
     * 
     * @param int $tiersId ID du tiers
     * @param string $type Type de statut à désactiver
     * @return bool true si le statut a été désactivé, false si non trouvé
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
     * Obtenir l'historique complet des statuts d'un tiers
     * 
     * IMPORTANCE : Traçabilité et audit des conversions de tiers
     * Utilisée par : TiersController::getHistoriqueStatuts()
     * 
     * LOGIQUE :
     * - Récupère tous les statuts (actifs et inactifs) du tiers
     * - Trie par date de devenir (du plus récent au plus ancien)
     * - Charge les relations created_by et updated_by pour l'audit
     * 
     * CAS D'USAGE :
     * - Affichage de l'historique des conversions dans l'interface
     * - Audit : qui a créé/modifié chaque statut et quand
     * - Analyse de l'évolution d'un tiers (Prospect -> Client -> Fournisseur)
     * 
     * LIENS :
     * - Utilise la relation StatutTiers avec le tiers
     * - Charge les utilisateurs pour l'audit complet
     * 
     * @param int $tiersId ID du tiers
     * @return Collection Collection de tous les statuts (actifs et inactifs) triés par date
     */
    public function getHistoriqueStatuts(int $tiersId): Collection
    {
        return StatutTiers::with(['created_by', 'updated_by'])
                         ->where('tiers_id', $tiersId)
                         ->orderBy('date_devenir', 'desc')
                         ->get();
    }

    /**
     * Obtenir les statistiques des conversions de tiers
     * 
     * IMPORTANCE : Métriques pour le suivi des performances CRM
     * Utilisée par : TiersController::getStatistiquesConversions()
     * 
     * LOGIQUE :
     * Calcule 4 métriques clés :
     * 1. total_conversions : Nombre total de conversions (tous types)
     * 2. prospects_vers_clients : Nombre de conversions Prospect -> Client
     * 3. clients_vers_fournisseurs : Nombre de conversions Client -> Fournisseur
     * 4. conversions_ce_mois : Conversions effectuées ce mois
     * 
     * DÉTECTION DES CONVERSIONS :
     * - Une conversion est détectée par date_conversation != null
     * - Seules les conversions explicites sont comptées (pas les créations initiales)
     * 
     * CAS D'USAGE :
     * - Tableaux de bord CRM
     * - Rapports de performance commerciale
     * - Analyse du taux de conversion
     * - Suivi mensuel des conversions
     * 
     * LIENS :
     * - Utilise la table statut_tiers pour compter les conversions
     * - Filtre sur date_conversation pour identifier les vraies conversions
     * 
     * @return array Tableau contenant les 4 métriques de conversion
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

    /**
     * Déterminer le type principal par défaut pour un client
     * 
     * IMPORTANCE : Fonction utilitaire pour la création de clients depuis des leads
     * Utilisée par : buildClientTiersPayloadFromLead(), updateExistingTiersFromLead()
     * 
     * LOGIQUE :
     * - Retourne toujours 'CLIENT' comme type principal
     * - Utilisée lors de la conversion automatique Lead -> Client
     * 
     * EXTENSIBILITÉ :
     * - Peut être surchargée dans une classe enfant si besoin
     * - Permet de changer la logique de type par défaut si nécessaire
     * 
     * LIENS :
     * - Utilisée par buildClientTiersPayloadFromLead() pour définir le type initial
     * - Utilisée par updateExistingTiersFromLead() pour mettre à jour le type
     * 
     * @return string Type principal par défaut ('CLIENT')
     */
    protected function resolveClientPrimaryType(): string
    {
        return 'CLIENT';
    }

    /**
     * Déterminer le type de personne à partir d'un Lead
     *
     * IMPORTANCE : Le type du lead correspond directement au type_personne du tiers
     * Utilisée pour la conversion Lead -> Tiers
     *
     * LOGIQUE :
     * - Retourne directement lead->type : 'Particulier', 'Entreprise' ou 'Organisation'
     *
     * NOTE : Cette fonction est définie mais semble peu utilisée actuellement
     * La logique similaire est directement dans buildClientTiersPayloadFromLead()
     *
     * LIENS :
     * - Logique similaire dans buildClientTiersPayloadFromLead() ligne 135
     *
     * @param Lead $lead Lead source
     * @return string 'Entreprise', 'Organisation' ou 'Particulier'
     */
    protected function resolveClientPersonType(Lead $lead): string
    {
        return $lead->type; // Entreprise, Organisation ou Particulier
    }
}

