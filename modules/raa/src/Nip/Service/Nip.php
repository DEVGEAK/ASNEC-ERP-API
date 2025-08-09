<?php

namespace Asnec\Raa\Nip\Service;

use Asnec\Raa\App\Models\Patient;
use Illuminate\Support\Str;

class Nip
{
    /**
     * Code d'établissement par défaut utilisé pour la génération des NIP.
     * Peut être modifié en passant un code personnalisé à la méthode `generate`.
     */
    protected static string $establishmentCode = 'CHU';

    /**
     * Générer un NIP unique (Numéro d'Identification du Patient).
     *
     * Le NIP est composé des éléments suivants :
     * - Les deux derniers chiffres de l'année actuelle.
     * - Un code d'établissement (par défaut : 'CHU').
     * - Une séquence numérique de 6 chiffres, incrémentée automatiquement.
     *
     * Le NIP est généré de manière unique, en vérifiant qu'il n'existe pas déjà
     * dans la base de données pour éviter les doublons.
     *
     * @param string|null $establishmentCode
     *      Code d'établissement personnalisé. Si non fourni, utilise le code par défaut.
     * @return string
     *      Le NIP généré, unique dans la base de données.
     */
    public static function generate(?string $establishmentCode = null): string
    {
        // Utiliser le code d'établissement fourni ou le code par défaut
        $code = $establishmentCode ?? self::$establishmentCode;

        do {
            // Obtenir les deux derniers chiffres de l'année (par ex. '24' pour 2024)
            $year = now()->format('y');

            // Obtenir la séquence suivante, formatée sur 6 chiffres (par ex. '000001')
            $sequence = Str::padLeft(self::getNextSequence(), 6, '0');

            // Construire le NIP : Année + Code Établissement + Séquence
            $nip = $year . $code . $sequence;

        } while (self::nipExists($nip)); // Vérifier l'unicité du NIP et répéter si nécessaire

        return $nip; // Retourner le NIP unique
    }

    /**
     * Obtenir le prochain numéro séquentiel pour les NIP.
     *
     * Le numéro séquentiel est calculé en comptant le nombre d'enregistrements
     * créés pour l'année en cours dans la base de données, puis en ajoutant 1.
     *
     * Cela garantit que chaque NIP est unique pour l'année et suit un ordre séquentiel.
     *
     * @return int
     *      Le prochain numéro séquentiel.
     */
    protected static function getNextSequence(): int
    {
        return Patient::whereYear('created_at', now()->year)->count() + 1;
    }

    /**
     * Vérifier si un NIP existe déjà dans la base de données.
     *
     * Cette méthode est utilisée pour garantir que le NIP généré est unique.
     * Si un NIP existe déjà, la génération recommence avec un nouveau numéro.
     *
     * @param string $nip
     *      Le NIP à vérifier.
     * @return bool
     *      true si le NIP existe déjà, false sinon.
     */
    protected static function nipExists(string $nip): bool
    {
        return Patient::where('nip', $nip)->exists();
    }
}
