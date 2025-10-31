<?php

namespace Asnec\Comptabilite\App\Interfaces;

interface ITauxTvaService
{
    /**
     * Récupère tous les taux de TVA
     */
    public function all();

    /**
     * Récupère un taux de TVA par son ID
     */
    public function find($id);

    /**
     * Crée un nouveau taux de TVA
     */
    public function create(array $data);

    /**
     * Met à jour un taux de TVA
     */
    public function update($id, array $data);

    /**
     * Supprime un taux de TVA
     */
    public function delete($id);

    /**
     * Récupère les taux actifs
     */
    public function getActifs();

    /**
     * Récupère les taux valides aujourd'hui
     */
    public function getValidesAujourdhui();

    /**
     * Récupère les taux par entreprise
     */
    public function getByEntreprise($entrepriseId);

    /**
     * Récupère le taux par défaut d'une entreprise
     */
    public function getTauxParDefaut($entrepriseId);

    /**
     * Active/Désactive un taux
     */
    public function toggleActif($id);
}
