<?php

namespace Asnec\Comptabilite\App\Interfaces\Facture;

interface IFactureValidationWorkflowService
{
    /**
     * Valider un document par la hiérarchie (validation interne)
     *
     * @param int $id ID du document
     * @param int $userId ID de l'utilisateur qui valide
     * @return \Asnec\Comptabilite\App\Models\Facture
     */
    public function validateInterne(int $id, int $userId);

    /**
     * Valider ou refuser un devis par le client (validation externe)
     *
     * @param int $id ID du devis
     * @param string $etat 'valide_par_client' ou 'refuse'
     * @param int $userId ID de l'utilisateur qui valide/refuse
     * @return \Asnec\Comptabilite\App\Models\Facture
     */
    public function validateExterne(int $id, string $etat, int $userId);

    /**
     * Annuler un document
     *
     * @param int $id ID du document
     * @param int $userId ID de l'utilisateur qui annule
     * @param string|null $raison Raison de l'annulation
     * @return \Asnec\Comptabilite\App\Models\Facture
     */
    public function annuler(int $id, int $userId, ?string $raison = null);

    /**
     * Archiver un document
     *
     * @param int $id ID du document
     * @param int $userId ID de l'utilisateur qui archive
     * @return \Asnec\Comptabilite\App\Models\Facture
     */
    public function archiver(int $id, int $userId);
}
