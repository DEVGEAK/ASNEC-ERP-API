<?php

namespace Asnec\Raa\App\Interfaces;

interface FactureInterface
{
    /**
     * Récupère toutes les factures ou une spécifique
     */
    public function getAllFactures(int $id = null);
    public function getFacturePartiellementPaye();
    public function getFactureEnAttentePaiement();
    public function getFacturePaye();
    public function getFactureARembourse();
}
