<?php

namespace Asnec\Comptabilite\App\Interfaces\Facture;

interface IFactureModificationService
{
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
}

