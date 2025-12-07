<?php

namespace Asnec\Comptabilite\App\Interfaces\Facture;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface IFactureService
{
    // ============================================
    // MÉTHODES EXISTANTES (compatibilité)
    // ============================================
    
    /**
     * Récupère toutes les factures ou une spécifique
     */
    public function getAllFactures(int $id = null);
    public function getFacturePartiellementPaye();
    public function getFactureEnAttentePaiement();
    public function getFacturePaye();
    public function getFactureARembourse();

    // ============================================
    // MÉTHODES GÉNÉRIQUES (DEVIS + FACTURES)
    // ============================================

    /**
     * Créer un nouveau document (devis ou facture)
     * 
     * @param array $data Données du document (doit contenir 'type' => 'proforma' ou 'facture')
     * @return \Asnec\Comptabilite\App\Models\Facture
     */
    public function create(array $data);

    /**
     * Mettre à jour un document existant
     * 
     * @param int $id ID du document
     * @param array $data Données à mettre à jour
     * @return \Asnec\Comptabilite\App\Models\Facture
     */
    public function update(int $id, array $data);

    /**
     * Supprimer un document (soft delete)
     * 
     * @param int $id ID du document
     * @return bool
     */
    public function delete(int $id): bool;

    /**
     * Récupérer un document par son ID avec toutes ses relations
     * 
     * @param int $id ID du document
     * @return \Asnec\Comptabilite\App\Models\Facture
     */
    public function get(int $id);

    /**
     * Récupérer tous les documents avec filtres et pagination
     * 
     * @param array $filters Filtres de recherche (peut inclure 'type' pour filtrer devis/factures)
     * @param int $perPage Nombre d'éléments par page
     * @return LengthAwarePaginator
     */
    public function getAll(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    // ============================================
    // GESTION DES PRESTATIONS
    // ============================================

    /**
     * Ajouter une prestation à un document
     */
    public function addPrestation(int $factureId, array $prestationData);

    /**
     * Mettre à jour une prestation
     */
    public function updatePrestation(int $prestationId, array $data);

    /**
     * Supprimer une prestation
     */
    public function removePrestation(int $prestationId): bool;

    // ============================================
    // GESTION DES ÉTATS
    // ============================================

    /**
     * Valider un document par la hiérarchie
     */
    public function validateInterne(int $id, int $userId);

    /**
     * Valider ou refuser un devis par le client
     */
    public function validateExterne(int $id, string $etat, int $userId);

    /**
     * Annuler un document
     */
    public function annuler(int $id, int $userId, ?string $raison = null);

    /**
     * Archiver un document
     */
    public function archiver(int $id, int $userId);

    // ============================================
    // ENVOI
    // ============================================

    /**
     * Envoyer un devis au client
     */
    public function envoyerDevis(int $id, int $userId, array $options = []);

    /**
     * Envoyer une facture au client
     */
    public function envoyerFacture(int $id, int $userId, array $options = []);

    // ============================================
    // CALCULS
    // ============================================

    /**
     * Recalculer les montants d'un document
     */
    public function recalculateMontants(int $id);

    /**
     * Mettre à jour l'état de paiement
     */
    public function updateEtatPaiement(int $id);

    // ============================================
    // CONVERSION
    // ============================================

    /**
     * Convertir un devis en facture
     */
    public function convertToFacture(int $devisId, array $options = []);

    /**
     * Dupliquer un document
     */
    public function duplicate(int $factureId, array $overrides = []);

    // ============================================
    // RECHERCHE PAR CONTEXTE
    // ============================================

    /**
     * Récupérer les documents par contexte
     */
    public function getByContext(string $context, int $contextId);

    /**
     * Récupérer les documents d'une opportunité
     */
    public function getByOpportunite(int $opportuniteId);

    /**
     * Récupérer les documents d'un tiers
     */
    public function getByTiers(int $tiersId);

    /**
     * Récupérer les documents d'un lead
     */
    public function getByLead(int $leadId);
}

