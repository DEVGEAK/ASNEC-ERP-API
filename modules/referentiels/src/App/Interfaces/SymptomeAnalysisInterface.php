<?php

namespace Asnec\Referentiels\App\Interfaces;

use Illuminate\Support\Collection;

interface SymptomeAnalysisInterface
{
    /**
     * Obtient les N hypothèses de pathologies les plus probables
     *
     * Analyse les symptômes et retourne uniquement les informations essentielles
     * des pathologies les plus probables (sans les protocoles complets)
     *
     * @param array $symptomesIds Liste des IDs des symptômes observés
     * @param int $limit Nombre d'hypothèses à retourner (par défaut 3)
     * @return Collection Collection des hypothèses avec pathologie, score et correspondance
     */
    public function getTopHypotheses(array $symptomesIds, int $limit = 3): Collection;

    /**
     * Obtient l'assistant de consultation complet pour une pathologie spécifique
     *
     * Retourne toutes les informations de l'assistant de consultation incluant
     * les protocoles complets avec médicaments, examens, soins et alternatives
     *
     * @param int $pathologieId ID de la pathologie
     * @return array|null Données complètes de l'assistant de consultation ou null si non trouvé
     */
    public function getAssistantConsultationByPathologie(int $pathologieId): ?array;
}

