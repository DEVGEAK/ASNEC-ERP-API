<?php

namespace Asnec\Comptabilite\App\Services;

use Asnec\Comptabilite\App\Models\Entreprise;
use Exception;

/**
 * Service de résolution des comptes comptables pour les catégories de prestations
 * 
 * Ce service centralise la logique de résolution des comptes de vente et d'achat
 * selon la hiérarchie suivante :
 * 
 * **Pour les comptes VENTE** :
 * 1. categorie->compte_plan_comptable_vente_id (compte spécifique à la catégorie)
 * 2. categorie->compte_defaut_vente_id (compte par défaut sur la catégorie)
 * 3. entreprise->compte_vente_par_defaut_id (compte par défaut sur l'entreprise)
 * 
 * **Pour les comptes ACHAT** :
 * 1. categorie->compte_plan_comptable_achat_id (compte spécifique à la catégorie)
 * 2. categorie->compte_defaut_achat_id (compte par défaut sur la catégorie)
 * 3. entreprise->compte_achat_par_defaut_id (compte par défaut sur l'entreprise)
 * 
 * Si aucun compte n'est trouvé, une exception est levée avec un message explicite.
 * 
 * @package Asnec\Comptabilite\App\Services
 */
class CompteCategoriePrestationService
{
    /**
     * Résoudre le compte de vente selon la hiérarchie
     * 
     * Ordre de priorité :
     * 1. categorie.compte_plan_comptable_vente_id (compte spécifique à la catégorie)
     * 2. categorie.compte_defaut_vente_id (compte par défaut sur la catégorie)
     * 3. entreprise.compte_vente_par_defaut_id (compte par défaut sur l'entreprise)
     * 
     * @param mixed $categorie La catégorie de prestation
     * @param Entreprise $entreprise L'entreprise
     * @return int ID du compte de vente
     * @throws Exception Si le compte n'est pas défini
     */
    public function resoudreCompteVente($categorie, Entreprise $entreprise): int
    {
        // 1. Cherche sur la catégorie (compte spécifique)
        if ($categorie->compte_plan_comptable_vente_id) {
            return $categorie->compte_plan_comptable_vente_id;
        }
        
        // 2. Cherche sur la catégorie (compte par défaut)
        if ($categorie->compte_defaut_vente_id) {
            return $categorie->compte_defaut_vente_id;
        }
        
        // 3. Cherche sur l'entreprise (compte par défaut)
        if ($entreprise->compte_vente_par_defaut_id) {
            return $entreprise->compte_vente_par_defaut_id;
        }
        
        // 4. Si toujours pas trouvé, erreur
        throw new Exception(
            'Le compte de vente n\'est pas défini pour la catégorie "' . $categorie->name . '". ' .
            'Veuillez configurer le compte de vente sur la catégorie de prestation ' .
            'ou définir un compte de vente par défaut sur l\'entreprise "' . $entreprise->raison_sociale . '".'
        );
    }
    
    /**
     * Résoudre le compte d'achat selon la hiérarchie
     * 
     * Ordre de priorité :
     * 1. categorie.compte_plan_comptable_achat_id (compte spécifique à la catégorie)
     * 2. categorie.compte_defaut_achat_id (compte par défaut sur la catégorie)
     * 3. entreprise.compte_achat_par_defaut_id (compte par défaut sur l'entreprise)
     * 
     * @param mixed $categorie La catégorie de prestation
     * @param Entreprise $entreprise L'entreprise
     * @return int ID du compte d'achat
     * @throws Exception Si le compte n'est pas défini
     */
    public function resoudreCompteAchat($categorie, Entreprise $entreprise): int
    {
        // 1. Cherche sur la catégorie (compte spécifique)
        if ($categorie->compte_plan_comptable_achat_id) {
            return $categorie->compte_plan_comptable_achat_id;
        }
        
        // 2. Cherche sur la catégorie (compte par défaut)
        if ($categorie->compte_defaut_achat_id) {
            return $categorie->compte_defaut_achat_id;
        }
        
        // 3. Cherche sur l'entreprise (compte par défaut)
        if ($entreprise->compte_achat_par_defaut_id) {
            return $entreprise->compte_achat_par_defaut_id;
        }
        
        // 4. Si toujours pas trouvé, erreur
        throw new Exception(
            'Le compte d\'achat n\'est pas défini pour la catégorie "' . $categorie->name . '". ' .
            'Veuillez configurer le compte d\'achat sur la catégorie de prestation ' .
            'ou définir un compte d\'achat par défaut sur l\'entreprise "' . $entreprise->raison_sociale . '".'
        );
    }
}

