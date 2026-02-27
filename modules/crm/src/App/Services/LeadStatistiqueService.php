<?php

namespace Asnec\Crm\App\Services;

use Asnec\Crm\App\Interfaces\LeadStatistiqueInterface;
use Asnec\Crm\App\Models\Lead;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class LeadStatistiqueService implements LeadStatistiqueInterface
{
    /**
     * Obtenir les dates de début et fin selon la période
     */
    private function getDatesFromPeriode(string $periode, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $now = Carbon::now();

        switch ($periode) {
            case 'today':
                return [
                    'debut' => $now->copy()->startOfDay(),
                    'fin' => $now->copy()->endOfDay()
                ];

            case 'week':
                return [
                    'debut' => $now->copy()->startOfWeek(),
                    'fin' => $now->copy()->endOfWeek()
                ];

            case 'month':
                return [
                    'debut' => $now->copy()->startOfMonth(),
                    'fin' => $now->copy()->endOfMonth()
                ];

            case 'year':
                return [
                    'debut' => $now->copy()->startOfYear(),
                    'fin' => $now->copy()->endOfYear()
                ];

            case 'last_year':
                return [
                    'debut' => $now->copy()->subYear()->startOfYear(),
                    'fin' => $now->copy()->subYear()->endOfYear()
                ];

            case 'custom':
                return [
                    'debut' => $dateDebut ? Carbon::parse($dateDebut)->startOfDay() : $now->copy()->startOfMonth(),
                    'fin' => $dateFin ? Carbon::parse($dateFin)->endOfDay() : $now->copy()->endOfMonth()
                ];

            default:
                return [
                    'debut' => $now->copy()->startOfMonth(),
                    'fin' => $now->copy()->endOfMonth()
                ];
        }
    }

    /**
     * Obtenir les statistiques des leads par période
     */
    public function getStatistiquesByPeriode(string $periode, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $dates = $this->getDatesFromPeriode($periode, $dateDebut, $dateFin);

        $query = Lead::whereBetween('created_at', [$dates['debut'], $dates['fin']]);

        $total = $query->count();
        $nouveaux = (clone $query)->where('etat_lead', 'NOUVEAU')->count();
        $qualifies = (clone $query)->where('etat_lead', 'QUALIFIE')->count();
        $propositions = (clone $query)->where('etat_lead', 'PROPOSITION')->count();
        $gagnes = (clone $query)->where('etat_lead', 'GAGNE')->count();
        $perdus = (clone $query)->where('etat_lead', 'PERDU')->count();
        $standby = (clone $query)->where('etat_lead', 'STANDBY')->count();

        return [
            'total' => $total,
            'nouveaux' => $nouveaux,
            'qualifies' => $qualifies,
            'propositions' => $propositions,
            'gagnes' => $gagnes,
            'perdus' => $perdus,
            'standby' => $standby,
            'periode' => $periode,
            'date_debut' => $dates['debut']->format('Y-m-d'),
            'date_fin' => $dates['fin']->format('Y-m-d'),
        ];
    }

    /**
     * Obtenir les statistiques par état
     */
    public function getStatistiquesByEtat(string $periode, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $dates = $this->getDatesFromPeriode($periode, $dateDebut, $dateFin);

        $stats = Lead::whereBetween('created_at', [$dates['debut'], $dates['fin']])
            ->select('etat_lead', DB::raw('count(*) as total'))
            ->groupBy('etat_lead')
            ->get()
            ->map(function ($item) {
                return [
                    'etat' => $item->etat_lead,
                    'total' => $item->total,
                    'label' => $this->getEtatLabel($item->etat_lead)
                ];
            });

        return $stats->toArray();
    }

    /**
     * Obtenir les statistiques par source
     */
    public function getStatistiquesBySource(string $periode, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $dates = $this->getDatesFromPeriode($periode, $dateDebut, $dateFin);

        $stats = Lead::whereBetween('created_at', [$dates['debut'], $dates['fin']])
            ->select('source_leads_id', DB::raw('count(*) as total'))
            ->with('sourceLead:id,name')
            ->groupBy('source_leads_id')
            ->get()
            ->map(function ($item) {
                return [
                    'source_id' => $item->source_leads_id,
                    'source_nom' => $item->sourceLead->name ?? 'Non définie',
                    'total' => $item->total
                ];
            });

        return $stats->toArray();
    }

    /**
     * Obtenir les statistiques par secteur d'activité
     */
    public function getStatistiquesBySecteur(string $periode, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $dates = $this->getDatesFromPeriode($periode, $dateDebut, $dateFin);

        $stats = Lead::whereBetween('created_at', [$dates['debut'], $dates['fin']])
            ->select('secteur_activite_id', DB::raw('count(*) as total'))
            ->with('secteurActivite:id,name')
            ->groupBy('secteur_activite_id')
            ->get()
            ->map(function ($item) {
                return [
                    'secteur_id' => $item->secteur_activite_id,
                    'secteur_nom' => $item->secteurActivite->name ?? 'Non défini',
                    'total' => $item->total
                ];
            });

        return $stats->toArray();
    }

    /**
     * Obtenir les statistiques par type
     */
    public function getStatistiquesByType(string $periode, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $dates = $this->getDatesFromPeriode($periode, $dateDebut, $dateFin);

        $stats = Lead::whereBetween('created_at', [$dates['debut'], $dates['fin']])
            ->select('type', DB::raw('count(*) as total'))
            ->groupBy('type')
            ->get()
            ->map(function ($item) {
                return [
                    'type' => $item->type,
                    'total' => $item->total,
                    'label' => $item->type // Particulier, Entreprise, Organisation
                ];
            });

        return $stats->toArray();
    }

    /**
     * Obtenir le taux de conversion
     */
    public function getTauxConversion(string $periode, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $dates = $this->getDatesFromPeriode($periode, $dateDebut, $dateFin);

        $total = Lead::whereBetween('created_at', [$dates['debut'], $dates['fin']])->count();
        $gagnes = Lead::whereBetween('created_at', [$dates['debut'], $dates['fin']])
            ->where('etat_lead', 'GAGNE')
            ->count();
        $perdus = Lead::whereBetween('created_at', [$dates['debut'], $dates['fin']])
            ->where('etat_lead', 'PERDU')
            ->count();
        $enCours = $total - $gagnes - $perdus;

        $tauxConversion = $total > 0 ? round(($gagnes / $total) * 100, 2) : 0;
        $tauxPerte = $total > 0 ? round(($perdus / $total) * 100, 2) : 0;
        $tauxAttrition = $tauxPerte; // Alias plus professionnel
        $tauxEnCours = $total > 0 ? round(($enCours / $total) * 100, 2) : 0;

        return [
            'total' => $total,
            'gagnes' => $gagnes,
            'perdus' => $perdus,
            'en_cours' => $enCours,
            'taux_conversion' => $tauxConversion,
            'taux_perte' => $tauxPerte,
            'taux_attrition' => $tauxAttrition,
            'taux_en_cours' => $tauxEnCours,
            'periode' => $periode,
            'date_debut' => $dates['debut']->format('Y-m-d'),
            'date_fin' => $dates['fin']->format('Y-m-d'),
        ];
    }

    /**
     * Obtenir le label d'un état
     */
    private function getEtatLabel(string $etat): string
    {
        $labels = [
            'NOUVEAU' => 'Nouveau',
            'QUALIFIE' => 'Qualifié',
            'PROPOSITION' => 'Proposition',
            'GAGNE' => 'Gagné',
            'PERDU' => 'Perdu',
            'STANDBY' => 'En attente',
        ];

        return $labels[$etat] ?? $etat;
    }

    /**
     * ========================================
     * INDICATEURS DE QUALIFICATION ET ENGAGEMENT
     * ========================================
     */

    /**
     * Obtenir les indicateurs de qualification et engagement
     */
    public function getIndicateursQualification(string $periode, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $dates = $this->getDatesFromPeriode($periode, $dateDebut, $dateFin);
        $query = Lead::whereBetween('created_at', [$dates['debut'], $dates['fin']]);

        $total = (clone $query)->count();
        // Un lead est "qualifié" s'il a atteint ou dépassé l'étape QUALIFIE
        // (QUALIFIE → PROPOSITION → GAGNE sont toutes des étapes post-qualification)
        $qualifies = (clone $query)->whereIn('etat_lead', ['QUALIFIE', 'PROPOSITION', 'GAGNE'])->count();
        $fortInteret = (clone $query)->where('interet', 'ELEVE')->count();

        // Score moyen
        $scoreMoyen = (clone $query)->avg('score') ?? 0;

        // Ratio activités réalisées / planifiées
        $stats = (clone $query)
            ->select(DB::raw('
                AVG(CASE
                    WHEN nombre_activite_planifie > 0
                    THEN (nombre_activite_realise * 100.0 / nombre_activite_planifie)
                    ELSE 0
                END) as ratio_activites
            '))
            ->first();

        // Temps moyen de qualification (en jours)
        $tempsQualification = (clone $query)
            ->whereNotNull('date_qualifie')
            ->select(DB::raw('AVG(DATEDIFF(date_qualifie, created_at)) as temps_moyen'))
            ->first()
            ->temps_moyen ?? 0;

        return [
            'total_leads' => $total,
            'taux_qualifies' => $total > 0 ? round(($qualifies / $total) * 100, 2) : 0,
            'score_moyen' => round($scoreMoyen, 2),
            'taux_fort_interet' => $total > 0 ? round(($fortInteret / $total) * 100, 2) : 0,
            'ratio_activites' => round($stats->ratio_activites ?? 0, 2),
            'temps_moyen_qualification_jours' => round($tempsQualification, 1),
        ];
    }

    /**
     * ========================================
     * INDICATEURS DE CONVERSION
     * ========================================
     */

    /**
     * Obtenir les indicateurs de conversion
     */
    public function getIndicateursConversion(string $periode, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $dates = $this->getDatesFromPeriode($periode, $dateDebut, $dateFin);
        $query = Lead::whereBetween('created_at', [$dates['debut'], $dates['fin']]);

        $total = (clone $query)->count();
        $gagnes = (clone $query)->where('etat_lead', 'GAGNE')->count();
        $perdus = (clone $query)->where('etat_lead', 'PERDU')->count();

        // Montant moyen validé pour leads gagnés
        $montantMoyenValide = (clone $query)
            ->where('etat_lead', 'GAGNE')
            ->avg('budget_valide') ?? 0;

        // Nombre total de propositions émises
        $totalPropositions = (clone $query)->sum('nombre_proposition_effectuee');

        // Taux de leads ayant reçu une proposition (PROPOSITION ou GAGNE)
        $leadsAvecProposition = (clone $query)->whereIn('etat_lead', ['PROPOSITION', 'GAGNE'])->count();

        // Délai moyen de conversion (en jours)
        $delaiConversion = (clone $query)
            ->whereNotNull('date_gagne')
            ->select(DB::raw('AVG(DATEDIFF(date_gagne, created_at)) as delai_moyen'))
            ->first()
            ->delai_moyen ?? 0;

        return [
            'total_leads' => $total,
            'taux_conversion' => $total > 0 ? round(($gagnes / $total) * 100, 2) : 0,
            'taux_perte' => $total > 0 ? round(($perdus / $total) * 100, 2) : 0,
            'montant_moyen_valide' => round($montantMoyenValide, 2),
            'total_propositions' => $totalPropositions,
            'taux_leads_avec_proposition' => $total > 0 ? round(($leadsAvecProposition / $total) * 100, 2) : 0,
            'delai_moyen_conversion_jours' => round($delaiConversion, 1),
        ];
    }

    /**
     * ========================================
     * INDICATEURS DE SUIVI ET RELANCE
     * ========================================
     */

    /**
     * Obtenir les indicateurs de suivi et relance
     */
    public function getIndicateursSuiviRelance(string $periode, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $dates = $this->getDatesFromPeriode($periode, $dateDebut, $dateFin);
        $query = Lead::whereBetween('created_at', [$dates['debut'], $dates['fin']]);

        // Taux de relance effectuée
        $stats = (clone $query)
            ->select(DB::raw('
                SUM(nombre_relance_planifie) as total_planifie,
                SUM(nombre_relance_realise) as total_realise,
                SUM(nombre_activite_planifie) as activites_planifiees,
                SUM(nombre_activite_realise) as activites_realisees,
                SUM(nombre_proposition_effectuee) as propositions
            '))
            ->first();

        $tauxRelance = $stats->total_planifie > 0
            ? round(($stats->total_realise / $stats->total_planifie) * 100, 2)
            : 0;

        $tauxActivite = $stats->activites_planifiees > 0
            ? round(($stats->activites_realisees / $stats->activites_planifiees) * 100, 2)
            : 0;

        // Délai moyen entre interactions (en jours)
        $delaiInteraction = (clone $query)
            ->whereNotNull('date_derniere_interaction')
            ->select(DB::raw('AVG(DATEDIFF(NOW(), date_derniere_interaction)) as delai_moyen'))
            ->first()
            ->delai_moyen ?? 0;

        // Leads sans interaction récente (> 30 jours)
        $total = (clone $query)->count();
        $sansSuivi = (clone $query)
            ->whereNotNull('date_derniere_interaction')
            ->where(DB::raw('DATEDIFF(NOW(), date_derniere_interaction)'), '>', 30)
            ->count();

        // Ratio propositions / relances
        $ratioPropositionsRelances = $stats->total_realise > 0
            ? round($stats->propositions / $stats->total_realise, 2)
            : 0;

        return [
            'taux_realisation_relances' => $tauxRelance,
            'taux_realisation_activites' => $tauxActivite,
            'delai_moyen_derniere_interaction_jours' => round($delaiInteraction, 1),
            'taux_leads_inactifs_30j' => $total > 0 ? round(($sansSuivi / $total) * 100, 2) : 0,
            'ratio_propositions_relances' => $ratioPropositionsRelances,
            'total_relances_planifiees' => $stats->total_planifie,
            'total_relances_realisees' => $stats->total_realise,
            'total_activites_planifiees' => $stats->activites_planifiees,
            'total_activites_realisees' => $stats->activites_realisees,
        ];
    }

    /**
     * ========================================
     * INDICATEURS DE PIPELINE ET VALEUR
     * ========================================
     */

    /**
     * Obtenir les indicateurs de pipeline et valeur
     */
    public function getIndicateursPipeline(string $periode, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $dates = $this->getDatesFromPeriode($periode, $dateDebut, $dateFin);
        $query = Lead::whereBetween('created_at', [$dates['debut'], $dates['fin']]);

        // Valeur potentielle pipeline (leads non perdus)
        $valeurPotentielle = (clone $query)
            ->where('etat_lead', '!=', 'PERDU')
            ->sum('budget_estimatif');

        // Valeur réelle pipeline (leads gagnés)
        $valeurReelle = (clone $query)
            ->where('etat_lead', 'GAGNE')
            ->sum('budget_valide');

        // Durée moyenne dans le pipeline
        $dureeStats = (clone $query)
            ->select(DB::raw('
                AVG(CASE
                    WHEN date_gagne IS NOT NULL THEN DATEDIFF(date_gagne, created_at)
                    WHEN date_perdu IS NOT NULL THEN DATEDIFF(date_perdu, created_at)
                    ELSE NULL
                END) as duree_moyenne
            '))
            ->first();

        $tauxMaterialisation = $valeurPotentielle > 0
            ? round(($valeurReelle / $valeurPotentielle) * 100, 2)
            : 0;

        return [
            'valeur_potentielle' => round($valeurPotentielle, 2),
            'valeur_reelle' => round($valeurReelle, 2),
            'taux_materialisation' => $tauxMaterialisation,
        ];
    }

    /**
     * Obtenir le taux de conversion par source
     */
    public function getTauxConversionParSource(string $periode, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $dates = $this->getDatesFromPeriode($periode, $dateDebut, $dateFin);

        $stats = Lead::whereBetween('created_at', [$dates['debut'], $dates['fin']])
            ->select(
                'source_leads_id',
                DB::raw('COUNT(*) as total'),
                DB::raw('SUM(CASE WHEN etat_lead = "GAGNE" THEN 1 ELSE 0 END) as gagnes')
            )
            ->with('sourceLead:id,name')
            ->groupBy('source_leads_id')
            ->get()
            ->map(function ($item) {
                $tauxConversion = $item->total > 0 ? round(($item->gagnes / $item->total) * 100, 2) : 0;
                return [
                    'source_id' => $item->source_leads_id,
                    'source_nom' => $item->sourceLead->name ?? 'Non définie',
                    'total_leads' => $item->total,
                    'leads_gagnes' => $item->gagnes,
                    'taux_conversion' => $tauxConversion,
                ];
            });

        return $stats->toArray();
    }

    /**
     * Obtenir le taux de perte par raison
     */
    public function getTauxPerteParRaison(string $periode, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $dates = $this->getDatesFromPeriode($periode, $dateDebut, $dateFin);

        $totalPerdus = Lead::whereBetween('created_at', [$dates['debut'], $dates['fin']])
            ->where('etat_lead', 'PERDU')
            ->count();

        $stats = Lead::whereBetween('created_at', [$dates['debut'], $dates['fin']])
            ->where('etat_lead', 'PERDU')
            ->select(
                'raison_perte_id',
                DB::raw('COUNT(*) as total')
            )
            ->with('raisonPerte:id,name')
            ->groupBy('raison_perte_id')
            ->get()
            ->map(function ($item) use ($totalPerdus) {
                return [
                    'raison_id' => $item->raison_perte_id,
                    'raison_nom' => $item->raisonPerte->name ?? 'Non définie',
                    'nombre_pertes' => $item->total,
                    'pourcentage_pertes' => $totalPerdus > 0 ? round(($item->total / $totalPerdus) * 100, 2) : 0,
                ];
            });

        return $stats->toArray();
    }

    /**
     * Obtenir la répartition des leads par ville
     */
    public function getStatistiquesByVille(string $periode, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $dates = $this->getDatesFromPeriode($periode, $dateDebut, $dateFin);

        $total = Lead::whereBetween('created_at', [$dates['debut'], $dates['fin']])->count();

        $stats = Lead::whereBetween('created_at', [$dates['debut'], $dates['fin']])
            ->select('ville_id', DB::raw('COUNT(*) as total'))
            ->with('ville:id,name')
            ->groupBy('ville_id')
            ->orderByDesc('total')
            ->get()
            ->map(function ($item) use ($total) {
                return [
                    'ville_id'    => $item->ville_id,
                    'ville_nom'   => $item->ville->name ?? 'Non définie',
                    'total'       => $item->total,
                    'pourcentage' => $total > 0 ? round(($item->total / $total) * 100, 2) : 0,
                ];
            });

        return $stats->toArray();
    }

    /**
     * Obtenir tous les indicateurs avancés en une seule requête
     */
    public function getIndicateursAvances(string $periode, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        return [
            'qualification' => $this->getIndicateursQualification($periode, $dateDebut, $dateFin),
            'conversion' => $this->getIndicateursConversion($periode, $dateDebut, $dateFin),
            'suivi_relance' => $this->getIndicateursSuiviRelance($periode, $dateDebut, $dateFin),
            'pipeline' => $this->getIndicateursPipeline($periode, $dateDebut, $dateFin),
            'conversion_par_source' => $this->getTauxConversionParSource($periode, $dateDebut, $dateFin),
            'perte_par_raison' => $this->getTauxPerteParRaison($periode, $dateDebut, $dateFin),
            'repartition_par_ville' => $this->getStatistiquesByVille($periode, $dateDebut, $dateFin),
        ];
    }

    /**
     * Version consolidée pour l'assistant IA analytics :
     * remplace 8 appels séparés (~17 requêtes) par 4 requêtes SQL.
     */
    public function getStatsConsolidees(string $periode, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $dates = $this->getDatesFromPeriode($periode, $dateDebut, $dateFin);
        $debut = $dates['debut'];
        $fin   = $dates['fin'];

        // ── Requête 1 : tous les agrégats scalaires ───────────────────────────
        $scalaires = DB::table('leads')
            ->whereNull('deleted_at')
            ->whereBetween('created_at', [$debut, $fin])
            ->selectRaw("
                COUNT(*) as total,
                SUM(etat_lead = 'NOUVEAU')     as nouveaux,
                SUM(etat_lead = 'QUALIFIE')    as qualifies,
                SUM(etat_lead = 'PROPOSITION') as propositions,
                SUM(etat_lead = 'STANDBY')     as standby,
                SUM(etat_lead = 'GAGNE')       as gagnes,
                SUM(etat_lead = 'PERDU')       as perdus,
                ROUND(AVG(score), 1)           as score_moyen,
                SUM(nombre_relance_planifie)   as rel_planifie,
                SUM(nombre_relance_realise)    as rel_realise,
                SUM(nombre_activite_planifie)  as act_planifie,
                SUM(nombre_activite_realise)   as act_realise,
                SUM(nombre_proposition_effectuee) as total_propositions,
                SUM(CASE WHEN etat_lead != 'PERDU' THEN COALESCE(budget_estimatif, 0) ELSE 0 END) as valeur_potentielle,
                SUM(CASE WHEN etat_lead = 'GAGNE'  THEN COALESCE(budget_valide, 0) ELSE 0 END)    as valeur_reelle
            ")
            ->first();

        $total  = (int) ($scalaires->total ?? 0);
        $gagnes = (int) ($scalaires->gagnes ?? 0);
        $perdus = (int) ($scalaires->perdus ?? 0);

        // ── Requête 2 : répartition par source avec taux de conversion ────────
        $parSource = DB::table('leads')
            ->join('source_leads', 'leads.source_leads_id', '=', 'source_leads.id')
            ->whereNull('leads.deleted_at')
            ->whereBetween('leads.created_at', [$debut, $fin])
            ->selectRaw("
                source_leads.name as source_nom,
                COUNT(*) as total,
                SUM(leads.etat_lead = 'GAGNE') as gagnes
            ")
            ->groupBy('leads.source_leads_id', 'source_leads.name')
            ->orderByDesc('total')
            ->get();

        // ── Requête 3 : répartition par secteur, type et ville ────────────────
        $parSecteur = DB::table('leads')
            ->join('secteur_activite_tiers', 'leads.secteur_activite_id', '=', 'secteur_activite_tiers.id')
            ->whereNull('leads.deleted_at')
            ->whereBetween('leads.created_at', [$debut, $fin])
            ->selectRaw("secteur_activite_tiers.name as secteur_nom, COUNT(*) as total")
            ->groupBy('leads.secteur_activite_id', 'secteur_activite_tiers.name')
            ->orderByDesc('total')
            ->get();

        $parType = DB::table('leads')
            ->whereNull('deleted_at')
            ->whereBetween('created_at', [$debut, $fin])
            ->selectRaw("type, COUNT(*) as total")
            ->groupBy('type')
            ->orderByDesc('total')
            ->get();

        $parVille = DB::table('leads')
            ->join('villes', 'leads.ville_id', '=', 'villes.id')
            ->whereNull('leads.deleted_at')
            ->whereBetween('leads.created_at', [$debut, $fin])
            ->selectRaw("villes.name as ville_nom, COUNT(*) as total")
            ->groupBy('leads.ville_id', 'villes.name')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        // ── Requête 4 : raisons de perte ──────────────────────────────────────
        $perteParRaison = DB::table('leads')
            ->join('raison_pertes', 'leads.raison_perte_id', '=', 'raison_pertes.id')
            ->whereNull('leads.deleted_at')
            ->whereBetween('leads.created_at', [$debut, $fin])
            ->where('leads.etat_lead', 'PERDU')
            ->selectRaw("raison_pertes.name as raison_nom, COUNT(*) as total")
            ->groupBy('leads.raison_perte_id', 'raison_pertes.name')
            ->orderByDesc('total')
            ->get();

        $tauxConversion = $total > 0 ? round(($gagnes / $total) * 100, 2) : 0;
        $tauxPerte      = $total > 0 ? round(($perdus / $total) * 100, 2) : 0;
        $tauxRelance    = ($scalaires->rel_planifie ?? 0) > 0
            ? round(($scalaires->rel_realise / $scalaires->rel_planifie) * 100, 2) : 0;
        $tauxActivite   = ($scalaires->act_planifie ?? 0) > 0
            ? round(($scalaires->act_realise / $scalaires->act_planifie) * 100, 2) : 0;

        return [
            'periode'      => $periode,
            'date_debut'   => $debut->format('Y-m-d'),
            'date_fin'     => $fin->format('Y-m-d'),
            'total'        => $total,
            'nouveaux'     => (int) ($scalaires->nouveaux ?? 0),
            'qualifies'    => (int) ($scalaires->qualifies ?? 0),
            'propositions' => (int) ($scalaires->propositions ?? 0),
            'standby'      => (int) ($scalaires->standby ?? 0),
            'gagnes'       => $gagnes,
            'perdus'       => $perdus,
            'taux_conversion'  => $tauxConversion,
            'taux_perte'       => $tauxPerte,
            'score_moyen'      => (float) ($scalaires->score_moyen ?? 0),
            'taux_relance'     => $tauxRelance,
            'taux_activite'    => $tauxActivite,
            'total_propositions' => (int) ($scalaires->total_propositions ?? 0),
            'valeur_potentielle' => (float) ($scalaires->valeur_potentielle ?? 0),
            'valeur_reelle'      => (float) ($scalaires->valeur_reelle ?? 0),
            'par_source'         => $parSource,
            'par_secteur'        => $parSecteur,
            'par_type'           => $parType,
            'par_ville'          => $parVille,
            'perte_par_raison'   => $perteParRaison,
        ];
    }
}
