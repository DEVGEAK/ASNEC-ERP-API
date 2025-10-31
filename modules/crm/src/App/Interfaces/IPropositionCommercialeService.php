<?php

namespace Asnec\Crm\App\Interfaces;

use Illuminate\Http\Request;

interface IPropositionCommercialeService
{
    /**
     * Récupérer toutes les propositions commerciales
     */
    public function getAllPropositionsCommerciales();

    /**
     * Récupérer les propositions d'une opportunité spécifique
     */
    public function getPropositionsByOpportunite(int $opportuniteId);

    /**
     * Récupérer une proposition commerciale par son ID
     */
    public function getPropositionCommercialeById(int $id);

    /**
     * Créer une nouvelle proposition commerciale (facture pro-forma)
     */
    public function createPropositionCommerciale(array $data);

    /**
     * Mettre à jour une proposition commerciale
     */
    public function updatePropositionCommerciale(int $id, array $data);

    /**
     * Supprimer une proposition commerciale
     */
    public function deletePropositionCommerciale(int $id);

    /**
     * Ajouter une prestation à une proposition
     */
    public function addPrestation(int $propositionId, array $data);

    /**
     * Mettre à jour une prestation
     */
    public function updatePrestation(int $prestationId, array $data);

    /**
     * Supprimer une prestation
     */
    public function deletePrestation(int $prestationId);

    /**
     * Convertir une proposition en facture définitive
     */
    public function convertToFacture(int $id);
}

