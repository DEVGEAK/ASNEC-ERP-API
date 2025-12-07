<?php

namespace Asnec\Comptabilite\App\Interfaces\Facture;

interface IFactureCalculService
{
    /**
     * Recalculer les montants d'un document (HT, TVA, TTC)
     * 
     * @param int $factureId ID du document
     * @return \Asnec\Comptabilite\App\Models\Facture
     */
    public function recalculateMontants(int $factureId);

    /**
     * Calculer et mettre à jour l'état de paiement
     * 
     * @param int $factureId ID du document
     * @return \Asnec\Comptabilite\App\Models\Facture
     */
    public function updateEtatPaiement(int $factureId);

    /**
     * Calculer les dates de paiement (premier paiement, paiement complet)
     * 
     * @param int $factureId ID du document
     * @return \Asnec\Comptabilite\App\Models\Facture
     */
    public function calculatePaiementDates(int $factureId);
}

