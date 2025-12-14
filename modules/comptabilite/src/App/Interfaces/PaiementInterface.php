<?php

namespace Asnec\Comptabilite\App\Interfaces;

interface PaiementInterface
{
    /**
     * Récupérer les paiements avec pagination et filtres avancés
     *
     * @param array $filters
     * @param int $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getPaiementsWithFilters(array $filters = [], int $perPage = 20);

    /**
     * Récupérer un paiement spécifique par son ID
     *
     * @param int $id
     * @return \Asnec\Comptabilite\App\Models\Paiement
     */
    public function getPaiement(int $id);
}

