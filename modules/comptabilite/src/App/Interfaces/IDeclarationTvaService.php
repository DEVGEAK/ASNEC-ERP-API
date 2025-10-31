<?php

namespace Asnec\Comptabilite\App\Interfaces;

interface IDeclarationTvaService
{
    /**
     * Récupère toutes les déclarations
     */
    public function all();

    /**
     * Récupère une déclaration par son ID
     */
    public function find($id);

    /**
     * Crée une nouvelle déclaration
     */
    public function create(array $data);

    /**
     * Met à jour une déclaration
     */
    public function update($id, array $data);

    /**
     * Supprime une déclaration
     */
    public function delete($id);

    /**
     * Récupère les déclarations par statut
     */
    public function getByStatut($statut);

    /**
     * Récupère les déclarations par entreprise
     */
    public function getByEntreprise($entrepriseId);

    /**
     * Récupère les déclarations par exercice
     */
    public function getByExercice($exerciceId);

    /**
     * Valide une déclaration
     */
    public function valider($id);

    /**
     * Télédéclare une déclaration
     */
    public function teledeclarer($id, array $data);

    /**
     * Marque une déclaration comme payée
     */
    public function marquerPayee($id, array $data);

    /**
     * Calcule les montants d'une déclaration
     */
    public function calculerMontants($id);

    /**
     * Génère le PDF de la déclaration
     */
    public function genererPdf($id);
}
