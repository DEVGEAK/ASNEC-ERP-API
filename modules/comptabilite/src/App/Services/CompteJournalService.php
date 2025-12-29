<?php

namespace Asnec\Comptabilite\App\Services;

use Asnec\Comptabilite\App\Models\JournalComptable;
use Asnec\Comptabilite\App\Models\PlanComptableInstance;
use Exception;

/**
 * Service de résolution des comptes de trésorerie pour les journaux comptables
 * 
 * Ce service centralise la logique de résolution des comptes de trésorerie
 * selon la hiérarchie suivante :
 * 
 * **Ordre de priorité** :
 * 1. journal->compte_tresorerie_id (compte spécifique au journal)
 * 2. journal->compte_defaut_tresorerie_id (compte par défaut sur le journal)
 * 3. Compte par défaut selon le type_journal :
 *    - type_journal = 'caisse' → compte 571 (Caisse siège social)
 *    - type_journal = 'banque' → compte 521 (Banques)
 *    - Autres types → compte 521 (Banques) par défaut
 * 
 * Si aucun compte n'est trouvé, une exception est levée avec un message explicite.
 * 
 * @package Asnec\Comptabilite\App\Services
 */
class CompteJournalService
{
    /**
     * Résoudre le compte de trésorerie selon la hiérarchie
     * 
     * Ordre de priorité :
     * 1. journal.compte_tresorerie_id (compte spécifique au journal)
     * 2. journal.compte_defaut_tresorerie_id (compte par défaut sur le journal)
     * 3. Compte par défaut selon le type_journal (571 pour caisse, 521 pour banque)
     * 
     * @param JournalComptable $journal Le journal comptable
     * @return int ID du compte de trésorerie
     * @throws Exception Si le compte n'est pas défini
     */
    public function resoudreCompteTresorerie(JournalComptable $journal): int
    {
        // 1. Cherche sur le journal (compte spécifique)
        if ($journal->compte_tresorerie_id) {
            return $journal->compte_tresorerie_id;
        }
        
        // 2. Cherche sur le journal (compte par défaut)
        if ($journal->compte_defaut_tresorerie_id) {
            return $journal->compte_defaut_tresorerie_id;
        }
        
        // 3. Cherche le compte par défaut selon le type de journal
        $compteDefaut = $this->getCompteParDefautSelonType($journal->type_journal);
        
        if ($compteDefaut) {
            return $compteDefaut->id;
        }
        
        // 4. Si toujours pas trouvé, erreur
        throw new Exception(
            'Le journal comptable "' . $journal->libelle . '" (code: ' . $journal->code . ') n\'a pas de compte de trésorerie associé. ' .
            'Veuillez configurer le compte de trésorerie sur le journal comptable.'
        );
    }
    
    /**
     * Obtenir le compte par défaut selon le type de journal
     * 
     * @param string $typeJournal Type du journal (caisse, banque, etc.)
     * @return PlanComptableInstance|null Le compte par défaut ou null si non trouvé
     */
    private function getCompteParDefautSelonType(string $typeJournal): ?PlanComptableInstance
    {
        $codeCompte = null;
        
        // Déterminer le code du compte selon le type de journal
        switch ($typeJournal) {
            case 'caisse':
                // Pour les journaux de caisse : utiliser compte 571
                $codeCompte = '571';
                break;
            case 'banque':
                // Pour les journaux de banque : utiliser compte 521
                $codeCompte = '521';
                break;
            default:
                // Pour les autres types : utiliser compte 521 (banque) par défaut
                $codeCompte = '521';
                break;
        }
        
        // Chercher le compte avec correspondance exacte puis LIKE
        $compte = PlanComptableInstance::where('code', $codeCompte)
            ->orWhere('code', 'LIKE', $codeCompte . '%')
            ->orderBy('code')
            ->first();
        
        return $compte;
    }
}

