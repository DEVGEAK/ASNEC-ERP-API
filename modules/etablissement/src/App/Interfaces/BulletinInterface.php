<?php

namespace Asnec\Etablissement\App\Interfaces;

interface BulletinInterface
{
    /**
     * Générer les données d'un bulletin pour un élève et une période
     * 
     * @param int $eleveId
     * @param int $periodeId
     * @param int|null $anneeScolaireId Si null, utilise l'année scolaire active
     * @return array
     */
    public function generateBulletin(int $eleveId, int $periodeId, ?int $anneeScolaireId = null): array;

    /**
     * Calculer les moyennes par matière pour un élève et une période
     * 
     * @param int $eleveId
     * @param int $periodeId
     * @param int|null $anneeScolaireId
     * @return array
     */
    public function calculateMoyennesByMatiere(int $eleveId, int $periodeId, ?int $anneeScolaireId = null): array;

    /**
     * Calculer la moyenne générale d'un élève pour une période
     * 
     * @param int $eleveId
     * @param int $periodeId
     * @param int|null $anneeScolaireId
     * @return float
     */
    public function calculateMoyenneGenerale(int $eleveId, int $periodeId, ?int $anneeScolaireId = null): float;

    /**
     * Calculer le rang d'un élève dans sa classe pour une période
     * 
     * @param int $eleveId
     * @param int $periodeId
     * @param int|null $anneeScolaireId
     * @return array ['rang' => int, 'effectif' => int]
     */
    public function calculateRang(int $eleveId, int $periodeId, ?int $anneeScolaireId = null): array;
}

