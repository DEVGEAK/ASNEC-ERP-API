<?php

namespace Asnec\Comptabilite\App\Services;

use Asnec\Comptabilite\App\Models\Entreprise;
use Asnec\Crm\App\Models\Tiers;
use Exception;

/**
 * Service de résolution des comptes comptables pour les tiers
 * 
 * Ce service centralise la logique de résolution des comptes client et fournisseur
 * selon la hiérarchie suivante :
 * 
 * **Pour les comptes CLIENT** :
 * 1. tiers->compte_client_id (compte spécifique au tiers)
 * 2. tiers->compte_defaut_client_id (compte par défaut sur le tiers)
 * 3. entreprise->compte_client_par_defaut_id (compte par défaut sur l'entreprise)
 * 
 * **Pour les comptes FOURNISSEUR** :
 * 1. tiers->compte_fournisseur_id (compte spécifique au tiers)
 * 2. tiers->compte_defaut_fournisseur_id (compte par défaut sur le tiers)
 * 3. entreprise->compte_fournisseur_par_defaut_id (compte par défaut sur l'entreprise)
 * 
 * Si aucun compte n'est trouvé, une exception est levée avec un message explicite.
 * 
 * @package Asnec\Comptabilite\App\Services
 */
class CompteTiersService
{
    /**
     * Résoudre le compte client selon la hiérarchie
     * 
     * Ordre de priorité :
     * 1. tiers.compte_client_id (compte spécifique au tiers)
     * 2. tiers.compte_defaut_client_id (compte par défaut sur le tiers)
     * 3. entreprise.compte_client_par_defaut_id (compte par défaut sur l'entreprise)
     * 
     * @param Tiers|mixed $tiers Le tiers associé à la facture
     * @param Entreprise $entreprise L'entreprise
     * @return int ID du compte client
     * @throws Exception Si le compte n'est pas défini
     */
    public function resoudreCompteClient($tiers, Entreprise $entreprise): int
    {
        // 1. Cherche sur le tiers (compte spécifique)
        if ($tiers->compte_client_id) {
            return $tiers->compte_client_id;
        }
        
        // 2. Cherche sur le tiers (compte par défaut)
        if ($tiers->compte_defaut_client_id) {
            return $tiers->compte_defaut_client_id;
        }
        
        // 3. Cherche sur l'entreprise (compte par défaut)
        if ($entreprise->compte_client_par_defaut_id) {
            return $entreprise->compte_client_par_defaut_id;
        }
        
        // 4. Si toujours pas trouvé, erreur
        throw new Exception(
            'Le compte client n\'est pas défini. ' .
            'Veuillez configurer le compte client sur le tiers "' . $tiers->raison_sociale . '" ' .
            'ou définir un compte client par défaut sur l\'entreprise "' . $entreprise->raison_sociale . '".'
        );
    }
    
    /**
     * Résoudre le compte fournisseur selon la hiérarchie
     * 
     * Ordre de priorité :
     * 1. tiers.compte_fournisseur_id (compte spécifique au tiers)
     * 2. tiers.compte_defaut_fournisseur_id (compte par défaut sur le tiers)
     * 3. entreprise.compte_fournisseur_par_defaut_id (compte par défaut sur l'entreprise)
     * 
     * @param Tiers|mixed $tiers Le tiers associé à la facture
     * @param Entreprise $entreprise L'entreprise
     * @return int ID du compte fournisseur
     * @throws Exception Si le compte n'est pas défini
     */
    public function resoudreCompteFournisseur($tiers, Entreprise $entreprise): int
    {
        // 1. Cherche sur le tiers (compte spécifique)
        if ($tiers->compte_fournisseur_id) {
            return $tiers->compte_fournisseur_id;
        }
        
        // 2. Cherche sur le tiers (compte par défaut)
        if ($tiers->compte_defaut_fournisseur_id) {
            return $tiers->compte_defaut_fournisseur_id;
        }
        
        // 3. Cherche sur l'entreprise (compte par défaut)
        if ($entreprise->compte_fournisseur_par_defaut_id) {
            return $entreprise->compte_fournisseur_par_defaut_id;
        }
        
        // 4. Si toujours pas trouvé, erreur
        throw new Exception(
            'Le compte fournisseur n\'est pas défini. ' .
            'Veuillez configurer le compte fournisseur sur le tiers "' . $tiers->raison_sociale . '" ' .
            'ou définir un compte fournisseur par défaut sur l\'entreprise "' . $entreprise->raison_sociale . '".'
        );
    }
    
    /**
     * Résoudre le compte tiers selon le type (client ou fournisseur)
     * 
     * Cette méthode détermine automatiquement si c'est un compte client ou fournisseur
     * selon le type du tiers et appelle la méthode appropriée.
     * 
     * @param Tiers|mixed $tiers Le tiers
     * @param Entreprise $entreprise L'entreprise
     * @param string|null $typeTiers Type du tiers ('CLIENT' ou 'FOURNISSEUR'). Si null, utilise tiers->type
     * @return int ID du compte
     * @throws Exception Si le compte n'est pas défini ou si le type est invalide
     */
    public function resoudreCompteTiers($tiers, Entreprise $entreprise, ?string $typeTiers = null): int
    {
        $type = $typeTiers ?? $tiers->type ?? null;
        
        if (!$type) {
            throw new Exception('Impossible de déterminer le type du tiers pour résoudre le compte.');
        }
        
        if (in_array($type, ['CLIENT', 'PROSPECT'])) {
            return $this->resoudreCompteClient($tiers, $entreprise);
        } elseif ($type === 'FOURNISSEUR') {
            return $this->resoudreCompteFournisseur($tiers, $entreprise);
        }
        
        throw new Exception("Type de tiers invalide : {$type}. Types acceptés : CLIENT, PROSPECT, FOURNISSEUR");
    }
}

