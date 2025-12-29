<?php

namespace Asnec\Comptabilite\App\Interfaces\Facture;

interface IFactureCreationService
{
    /**
     * Créer un nouveau document (devis ou facture)
     * 
     * @param array $data Données du document
     * @param string $type Type de document ('proforma' ou 'facture'). Par défaut: 'proforma'
     * @return \Asnec\Comptabilite\App\Models\Facture
     */
    public function create(array $data, string $type = 'proforma');

    /**
     * Dupliquer un document existant
     * 
     * @param int $factureId ID du document à dupliquer
     * @param array $overrides Données à surcharger
     * @return \Asnec\Comptabilite\App\Models\Facture
     */
    public function duplicate(int $factureId, array $overrides = []);
}

