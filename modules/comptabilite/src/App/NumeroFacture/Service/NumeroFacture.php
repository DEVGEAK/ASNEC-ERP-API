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
     * @return string Le numéro de facture généré
     */
    public function generateNumeroFacture(): string
    {
        return DB::transaction(function () {
            $prefix = 'FAC-';
            $now = Carbon::now();
            $year = $now->format('Y');
            $month = $now->format('m'); // Mois actuel sur 2 chiffres (mois de création)
            
            // Trouver toutes les factures de l'année en cours pour extraire le numéro séquentiel maximum
            $factures = Facture::where('type', 'facture')
                ->whereYear('created_at', $year)
                ->whereNotNull('numero_facture')
                ->where('numero_facture', 'like', $prefix . $year . '-%')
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

            $nextNumber = $maxSequentialNumber + 1;

            // Formater le numéro : FAC-YYYY-MMNNNNN
            // Le mois reflète le mois de création, le numéro séquentiel continue globalement
            return $prefix . $year . '-' . $month . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
        });
    }

    /**
     * Génère un numéro de devis selon le format : DEV-YYYY-MMNNNNN
     * Format : DEV-2025-0100010 (DEV-année-mois + 5 chiffres commençant à 00010)
     * Compteur global annuel (continue même si le mois change), réinitialisé chaque année
     * Le mois affiché dans le numéro = mois de création du devis
     * 
     * @return string Le numéro de devis généré
     */
    public function generateNumeroDevis(): string
    {
        return DB::transaction(function () {
            $prefix = 'DEV-';
            $now = Carbon::now();
            $year = $now->format('Y');
            $month = $now->format('m'); // Mois actuel sur 2 chiffres (mois de création)
            
            // Trouver tous les devis de l'année en cours pour extraire le numéro séquentiel maximum
            $devis = Facture::where('type', 'proforma')
                ->whereYear('created_at', $year)
                ->whereNotNull('numero_devis')
                ->where('numero_devis', 'like', $prefix . $year . '-%')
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

            $nextNumber = $maxSequentialNumber + 1;

            // Formater le numéro : DEV-YYYY-MMNNNNN
            // Le mois reflète le mois de création, le numéro séquentiel continue globalement
            return $prefix . $year . '-' . $month . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
        });
    }
}
