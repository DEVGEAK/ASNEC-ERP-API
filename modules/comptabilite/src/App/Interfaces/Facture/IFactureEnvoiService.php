<?php

namespace Asnec\Comptabilite\App\Interfaces\Facture;

interface IFactureEnvoiService
{
    /**
     * Envoyer un devis au client
     * 
     * @param int $id ID du devis
     * @param int $userId ID de l'utilisateur qui envoie
     * @param array $options Options d'envoi (email, destinataires, etc.)
     * @return \Asnec\Comptabilite\App\Models\Facture
     */
    public function envoyerDevis(int $id, int $userId, array $options = []);

    /**
     * Envoyer une facture au client
     * 
     * @param int $id ID de la facture
     * @param int $userId ID de l'utilisateur qui envoie
     * @param array $options Options d'envoi (email, destinataires, etc.)
     * @return \Asnec\Comptabilite\App\Models\Facture
     */
    public function envoyerFacture(int $id, int $userId, array $options = []);
}

