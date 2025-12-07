<?php

namespace Asnec\Comptabilite\App\Interfaces\Facture;

interface IFactureConversionService
{
    /**
     * Convertir un devis en facture définitive
     * 
     * @param int $devisId ID du devis
     * @param array $options Options supplémentaires pour la conversion
     * @return \Asnec\Comptabilite\App\Models\Facture
     */
    public function convertToFacture(int $devisId, array $options = []);
}

