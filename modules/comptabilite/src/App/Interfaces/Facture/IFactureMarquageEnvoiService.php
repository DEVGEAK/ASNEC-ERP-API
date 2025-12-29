<?php

namespace Asnec\Comptabilite\App\Interfaces\Facture;

interface IFactureMarquageEnvoiService
{
    /**
     * Marquer un devis comme envoyé
     * 
     * Met à jour le statut d'envoi du devis à "envoye" sans envoyer réellement par email.
     * 
     * @param int $id ID du devis (facture de type proforma)
     * @param int $userId ID de l'utilisateur qui marque l'envoi
     * @return \Asnec\Comptabilite\App\Models\Facture
     * @throws \Exception Si le devis n'existe pas ou n'est pas de type proforma
     */
    public function marquerEnvoieDevis(int $id, int $userId);

    /**
     * Marquer une facture comme envoyée
     * 
     * Met à jour le statut d'envoi de la facture à "envoye" sans envoyer réellement par email.
     * 
     * @param int $id ID de la facture (facture de type facture)
     * @param int $userId ID de l'utilisateur qui marque l'envoi
     * @return \Asnec\Comptabilite\App\Models\Facture
     * @throws \Exception Si la facture n'existe pas ou n'est pas de type facture
     */
    public function marquerEnvoieFacture(int $id, int $userId);
}

