<?php

namespace Asnec\Crm\App\Interfaces;

interface IOpportuniteService
{
    /**
     * Récupérer toutes les opportunités avec filtres optionnels
     */
    public function getAllOpportunites(array $filters = []);

    /**
     * Récupérer les opportunités avec pagination et filtres avancés
     */
    public function getOpportunitesWithFilters(array $filters = [], int $perPage = 20);

    /**
     * Récupérer une opportunité par son ID
     */
    public function getOpportuniteById(int $id);

    /**
     * Créer une nouvelle opportunité
     */
    public function createOpportunite(array $data);

    /**
     * Mettre à jour une opportunité
     */
    public function updateOpportunite(int $id, array $data);

    /**
     * Supprimer une opportunité
     */
    public function deleteOpportunite(int $id);

    /**
     * Créer une opportunité depuis un lead
     */
    public function createFromLead(int $leadId, array $additionalData = []);

    /**
     * Changer l'étape du pipeline
     */
    public function changerEtapePipeline(int $id, string $nouvelleEtape, ?array $data = null);

    /**
     * Marquer une opportunité comme gagnée
     */
    public function gagnerOpportunite(int $id, array $data);

    /**
     * Marquer une opportunité comme perdue
     */
    public function perdreOpportunite(int $id, string $motif, ?int $competitorId = null);

    /**
     * Calculer le score de priorité d'une opportunité
     */
    public function calculerScore(int $id): int;

    /**
     * Obtenir les statistiques des opportunités
     */
    public function getStatistiques(array $filters = []): array;

    /**
     * Obtenir les opportunités d'un lead
     */
    public function getOpportunitesParLead(int $leadId);

    /**
     * Obtenir les opportunités d'un tiers
     */
    public function getOpportunitesParTiers(int $tiersId);

    /**
     * Ajouter un concurrent sur une opportunité
     */
    public function ajouterCompetitor(int $opportuniteId, int $competitorId, array $pivotData = []);

    /**
     * Retirer un concurrent d'une opportunité
     */
    public function retirerCompetitor(int $opportuniteId, int $competitorId);

    /**
     * Mettre à jour les informations d'un concurrent sur une opportunité
     */
    public function updateCompetitor(int $opportuniteId, int $competitorId, array $pivotData);

    /**
     * Obtenir l'historique d'une opportunité
     */
    public function getHistorique(int $id);
}

