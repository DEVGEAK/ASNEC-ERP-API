<?php

namespace Asnec\Crm\App\Interfaces;

interface LeadStatistiqueInterface
{
    /**
     * Obtenir les statistiques des leads par période
     *
     * @param string $periode (today, week, month, year, last_year, custom)
     * @param string|null $dateDebut
     * @param string|null $dateFin
     * @return array
     */
    public function getStatistiquesByPeriode(string $periode, ?string $dateDebut = null, ?string $dateFin = null): array;

    /**
     * Obtenir les statistiques par état
     *
     * @param string $periode
     * @param string|null $dateDebut
     * @param string|null $dateFin
     * @return array
     */
    public function getStatistiquesByEtat(string $periode, ?string $dateDebut = null, ?string $dateFin = null): array;

    /**
     * Obtenir les statistiques par source
     *
     * @param string $periode
     * @param string|null $dateDebut
     * @param string|null $dateFin
     * @return array
     */
    public function getStatistiquesBySource(string $periode, ?string $dateDebut = null, ?string $dateFin = null): array;

    /**
     * Obtenir les statistiques par secteur d'activité
     *
     * @param string $periode
     * @param string|null $dateDebut
     * @param string|null $dateFin
     * @return array
     */
    public function getStatistiquesBySecteur(string $periode, ?string $dateDebut = null, ?string $dateFin = null): array;

    /**
     * Obtenir les statistiques par type
     *
     * @param string $periode
     * @param string|null $dateDebut
     * @param string|null $dateFin
     * @return array
     */
    public function getStatistiquesByType(string $periode, ?string $dateDebut = null, ?string $dateFin = null): array;

    /**
     * Obtenir le taux de conversion
     *
     * @param string $periode
     * @param string|null $dateDebut
     * @param string|null $dateFin
     * @return array
     */
    public function getTauxConversion(string $periode, ?string $dateDebut = null, ?string $dateFin = null): array;

    /**
     * Obtenir la répartition des leads par ville
     *
     * @param string $periode
     * @param string|null $dateDebut
     * @param string|null $dateFin
     * @return array
     */
    public function getStatistiquesByVille(string $periode, ?string $dateDebut = null, ?string $dateFin = null): array;
}
