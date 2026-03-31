<?php

namespace Asnec\Tenants\App\Interfaces;

interface DnsProviderInterface
{
    /**
     * Indique si ce provider est correctement configuré dans l'environnement.
     */
    public function isConfigured(): bool;

    /**
     * Crée un enregistrement DNS pour le sous-domaine du tenant.
     * Retourne true si créé, false en cas d'erreur (ne lève pas d'exception).
     */
    public function createSubdomain(string $slug): bool;

    /**
     * Supprime l'enregistrement DNS du sous-domaine du tenant.
     * Retourne true si supprimé, false en cas d'erreur.
     */
    public function deleteSubdomain(string $slug): bool;
}
