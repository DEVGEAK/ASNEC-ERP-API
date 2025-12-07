<?php

namespace Asnec\Comptabilite\App\Interfaces\Facture;

interface IFacturePrestationService
{
    /**
     * Ajouter une prestation à un document
     * 
     * @param int $factureId ID du document
     * @param array $prestationData Données de la prestation
     * @return \Asnec\Comptabilite\App\Models\FacturePrestation
     */
    public function addPrestation(int $factureId, array $prestationData);

    /**
     * Mettre à jour une prestation
     * 
     * @param int $prestationId ID de la prestation
     * @param array $data Données à mettre à jour
     * @return \Asnec\Comptabilite\App\Models\FacturePrestation
     */
    public function updatePrestation(int $prestationId, array $data);

    /**
     * Supprimer une prestation
     * 
     * @param int $prestationId ID de la prestation
     * @return bool
     */
    public function removePrestation(int $prestationId): bool;
}

