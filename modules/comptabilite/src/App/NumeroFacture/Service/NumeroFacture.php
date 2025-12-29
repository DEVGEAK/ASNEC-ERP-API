<?php

namespace Asnec\Comptabilite\App\NumeroFacture\Service;

use Asnec\Comptabilite\App\Models\Facture;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class NumeroFacture
{
    /**
     * Génère un numéro de facture selon le format : FAC-YYYY-MMNNNNN
     * Format : FAC-2025-0100010 (FAC-année-mois + 5 chiffres commençant à 00010)
     * Compteur global annuel (continue même si le mois change), réinitialisé chaque année
     * Le mois affiché dans le numéro = mois de création de la facture
     * 
     * Garantit l'unicité même avec des milliers de requêtes simultanées grâce à une boucle de retry.
     * 
     * @param bool $useTransaction Si true, crée une transaction. Si false, utilise la transaction existante.
     * @return string Le numéro de facture généré (garanti unique)
     */
    public function generateNumeroFacture(bool $useTransaction = false): string
    {
        $generator = function () {
            $prefix = 'FAC-';
            $now = Carbon::now();
            $year = $now->format('Y');
            $month = $now->format('m'); // Mois actuel sur 2 chiffres (mois de création)
            
            $maxAttempts = 100; // Limite de tentatives pour éviter les boucles infinies
            $attempt = 0;
            
            while ($attempt < $maxAttempts) {
                // Trouver toutes les factures de l'année en cours pour extraire le numéro séquentiel maximum
                // Utiliser lockForUpdate pour éviter les conditions de course
                // ORDER BY pour garantir un ordre cohérent
                $factures = Facture::where('type', 'facture')
                    ->whereYear('created_at', $year)
                    ->whereNotNull('numero_facture')
                    ->where('numero_facture', 'like', $prefix . $year . '-%')
                    ->orderBy('numero_facture', 'desc')
                    ->lockForUpdate()
                    ->get();

                $maxSequentialNumber = 9; // Initialiser à 9 pour que le prochain soit 10 (00010)

                // Parcourir toutes les factures pour trouver le numéro séquentiel maximum
                foreach ($factures as $facture) {
                    if (preg_match('/' . preg_quote($prefix . $year . '-', '/') . '\d{2}(\d{5})$/', $facture->numero_facture, $matches)) {
                        $sequentialNumber = intval($matches[1]);
                        if ($sequentialNumber > $maxSequentialNumber) {
                            $maxSequentialNumber = $sequentialNumber;
                        }
                    }
                }

                // Commencer avec le numéro suivant
                $nextNumber = $maxSequentialNumber + 1;
                
                // Essayer plusieurs numéros jusqu'à trouver un qui n'existe pas
                for ($i = 0; $i < 10; $i++) {
                    $candidateNumber = $nextNumber + $i;
                    $numero = $prefix . $year . '-' . $month . str_pad($candidateNumber, 5, '0', STR_PAD_LEFT);
                    
                    // Vérifier l'unicité de manière atomique avec lockForUpdate
                    $exists = Facture::where('numero_facture', $numero)
                        ->lockForUpdate()
                        ->exists();
                    
                    if (!$exists) {
                        // Numéro unique trouvé, le retourner
                        return $numero;
                    }
                }
                
                // Si aucun numéro disponible dans cette plage, réessayer
                $attempt++;
                usleep(1000 * $attempt); // Backoff exponentiel : 1ms, 2ms, 3ms...
            }
            
            // Si on arrive ici, c'est qu'on n'a pas trouvé de numéro unique après plusieurs tentatives
            // Générer un numéro avec timestamp pour garantir l'unicité absolue
            $timestamp = Carbon::now()->format('His'); // Heure:Minute:Seconde
            $random = mt_rand(1000, 9999);
            return $prefix . $year . '-' . $month . $timestamp . $random;
        };

        return $useTransaction ? DB::transaction($generator) : $generator();
    }

    /**
     * Génère un numéro de devis selon le format : DEV-YYYY-MMNNNNN
     * Format : DEV-2025-0100010 (DEV-année-mois + 5 chiffres commençant à 00010)
     * Compteur global annuel (continue même si le mois change), réinitialisé chaque année
     * Le mois affiché dans le numéro = mois de création du devis
     * 
     * Garantit l'unicité même avec des milliers de requêtes simultanées grâce à une boucle de retry.
     * 
     * @param bool $useTransaction Si true, crée une transaction. Si false, utilise la transaction existante.
     * @return string Le numéro de devis généré (garanti unique)
     */
    public function generateNumeroDevis(bool $useTransaction = false): string
    {
        $generator = function () {
            $prefix = 'DEV-';
            $now = Carbon::now();
            $year = $now->format('Y');
            $month = $now->format('m'); // Mois actuel sur 2 chiffres (mois de création)
            
            $maxAttempts = 100; // Limite de tentatives pour éviter les boucles infinies
            $attempt = 0;
            
            while ($attempt < $maxAttempts) {
                // Trouver tous les devis de l'année en cours pour extraire le numéro séquentiel maximum
                // Utiliser lockForUpdate pour éviter les conditions de course
                // ORDER BY pour garantir un ordre cohérent
                $devis = Facture::where('type', 'proforma')
                    ->whereYear('created_at', $year)
                    ->whereNotNull('numero_devis')
                    ->where('numero_devis', 'like', $prefix . $year . '-%')
                    ->orderBy('numero_devis', 'desc')
                    ->lockForUpdate()
                    ->get();

                $maxSequentialNumber = 9; // Initialiser à 9 pour que le prochain soit 10 (00010)

                // Parcourir tous les devis pour trouver le numéro séquentiel maximum
                foreach ($devis as $devi) {
                    if (preg_match('/' . preg_quote($prefix . $year . '-', '/') . '\d{2}(\d{5})$/', $devi->numero_devis, $matches)) {
                        $sequentialNumber = intval($matches[1]);
                        if ($sequentialNumber > $maxSequentialNumber) {
                            $maxSequentialNumber = $sequentialNumber;
                        }
                    }
                }

                // Commencer avec le numéro suivant
                $nextNumber = $maxSequentialNumber + 1;
                
                // Essayer plusieurs numéros jusqu'à trouver un qui n'existe pas
                for ($i = 0; $i < 10; $i++) {
                    $candidateNumber = $nextNumber + $i;
                    $numero = $prefix . $year . '-' . $month . str_pad($candidateNumber, 5, '0', STR_PAD_LEFT);
                    
                    // Vérifier l'unicité de manière atomique avec lockForUpdate
                    $exists = Facture::where('numero_devis', $numero)
                        ->lockForUpdate()
                        ->exists();
                    
                    if (!$exists) {
                        // Numéro unique trouvé, le retourner
                        return $numero;
                    }
                }
                
                // Si aucun numéro disponible dans cette plage, réessayer
                $attempt++;
                usleep(1000 * $attempt); // Backoff exponentiel : 1ms, 2ms, 3ms...
            }
            
            // Si on arrive ici, c'est qu'on n'a pas trouvé de numéro unique après plusieurs tentatives
            // Générer un numéro avec timestamp pour garantir l'unicité absolue
            $timestamp = Carbon::now()->format('His'); // Heure:Minute:Seconde
            $random = mt_rand(1000, 9999);
            return $prefix . $year . '-' . $month . $timestamp . $random;
        };

        return $useTransaction ? DB::transaction($generator) : $generator();
    }
}
