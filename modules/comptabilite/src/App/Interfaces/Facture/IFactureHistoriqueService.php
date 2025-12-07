<?php

namespace Asnec\Comptabilite\App\Interfaces\Facture;

interface IFactureHistoriqueService
{
    /**
     * Enregistrer une action dans l'historique
     * 
     * @param int $factureId ID du document
     * @param string $action Type d'action
     * @param array $data Données supplémentaires
     * @param int|null $userId ID de l'utilisateur (null = utilisateur actuel)
     * @return mixed
     */
    public function log(int $factureId, string $action, array $data = [], ?int $userId = null);

    /**
     * Récupérer l'historique d'un document
     * 
     * @param int $factureId ID du document
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getHistorique(int $factureId);
}

