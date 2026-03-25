<?php

namespace Asnec\Crm\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Services\OpenAIService;
use App\Enums\AI\OpenAITask;
use App\Exceptions\OpenAIException;
use Asnec\Crm\App\Http\DTOs\LeadChatResponseDTO;
use Asnec\Crm\App\Http\Request\ChatLeadRequest;
use Asnec\Crm\App\Models\Lead;
use Asnec\Crm\App\Models\Opportunite;
use Asnec\Crm\App\Models\Tiers;
use Asnec\Crm\App\Services\LeadStatistiqueService;
use Asnec\Crm\App\Services\OpportuniteService;
use Exception;
use Illuminate\Support\Facades\Log;

/**
 * Assistant IA global CRM : analyse complète (leads, opportunités, tiers) et génération d'emails.
 *
 * Modes :
 *   - crm_analysis           : analyse de tous les leads, opportunités et tiers (GPT-4o Mini)
 *   - email_generation       : email commercial pour un lead spécifique (GPT-3.5 Turbo)
 *   - analytics_leads        : analyse des statistiques leads (contexte stats)
 *   - analytics_opportunites : analyse des statistiques opportunités (contexte stats)
 */
class CrmGlobalAssistantController extends ApiResponse
{
    public function __construct(
        protected OpenAIService $openaiService,
        protected LeadStatistiqueService $leadStatistiqueService,
        protected OpportuniteService $opportuniteService
    ) {}

    /**
     * Chat avec l'IA : analyse CRM globale ou génération d'email commercial.
     */
    public function chat(ChatLeadRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $data = $request->validated();

            $dto = match ($data['mode']) {
                'email_generation'       => $this->handleEmailGeneration($data),
                'analytics_leads'        => $this->handleAnalyticsLeads($data),
                'analytics_opportunites' => $this->handleAnalyticsOpportunites($data),
                default                  => $this->handleCrmAnalysis($data),
            };

            return $this->sendSuccessResponse("Réponse de l'assistant IA", $dto->toArray());

        } catch (OpenAIException $e) {
            Log::error('CrmGlobalAssistantController::chat - Erreur OpenAI', [
                'task'   => $e->getTask()->label(),
                'status' => $e->getHttpStatus(),
                'body'   => $e->getApiBody(),
            ]);

            $userMessage = match (true) {
                $e->isRateLimited() => 'Le service IA est temporairement surchargé. Réessayez dans quelques secondes.',
                $e->isAuthError()   => 'Configuration du service IA incorrecte. Contactez l\'administrateur.',
                default             => 'Le service IA est momentanément indisponible.',
            };

            return $this->sendErrorResponse(new Exception($userMessage));

        } catch (Exception $e) {
            Log::error('CrmGlobalAssistantController::chat - Erreur', [
                'message' => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Mode analyse CRM : charge tous les leads + opportunités + tiers et interroge GPT-4o Mini.
     * Optimisation tokens : format ultra-compact (1 ligne par record) au lieu de 4-5 lignes.
     */
    private function handleCrmAnalysis(array $data): LeadChatResponseDTO
    {
        $leads = Lead::with(['sourceLead:id,name', 'secteurActivite:id,name'])
            ->select([
                'id', 'nom_complet', 'entreprise',
                'etat_lead', 'score', 'budget_estimatif', 'budget_valide',
                'interet', 'type', 'taille',
                'source_leads_id', 'secteur_activite_id',
                'date_derniere_interaction', 'created_at',
                'nombre_activite_planifie', 'nombre_activite_realise',
                'nombre_relance_planifie', 'nombre_relance_realise',
                'nombre_proposition_effectuee',
            ])->get();

        $opportunites = Opportunite::with(['sourceLead:id,name', 'secteurActivite:id,name'])
            ->select([
                'id', 'nom_opportunite',
                'source_leads_id', 'secteur_activite_id',
                'etape_pipeline', 'probabilite', 'budget_estimatif', 'budget_valide',
                'priorite', 'score_priorite',
                'date_cloture_prevue', 'prochaine_action',
                'nombre_activite_planifie', 'nombre_activite_realise',
                'nombre_relance_planifie', 'nombre_relance_realise',
                'nombre_proposition_effectuee',
            ])->get();

        $tiersWith = ['sourceLead:id,name', 'secteurActivite:id,name', 'ville:id,name'];
        if (class_exists(\Asnec\Comptabilite\App\Models\Facture::class)) {
            $tiersWith['factures'] = fn ($q) => $q->select(['id', 'tiers_id', 'type', 'montant_total'])
                ->orderByDesc('created_at')->limit(5);
            $tiersWith['factures.facture_prestations'] = fn ($q) => $q->select(['id', 'facture_id', 'prestation_id', 'montant_prestation']);
            $tiersWith['factures.facture_prestations.prestation'] = fn ($q) => $q->select(['id', 'name']);
        }
        $tiers = Tiers::with($tiersWith)
            ->select([
                'id', 'code_tiers', 'raison_sociale', 'type',
                'actif', 'taille', 'source_leads_id', 'secteur_activite_id', 'ville_id',
                'date_derniere_action', 'ca_total',
            ])->get();

        if ($leads->isEmpty() && $opportunites->isEmpty() && $tiers->isEmpty()) {
            throw new Exception('Aucune donnée CRM trouvée (leads, opportunités et tiers vides).');
        }

        // Message conversationnel → pas de contexte DB, réponse courte, zéro tokens gaspillés
        if ($this->isConversational($data['message'])) {
            $response = $this->openaiService->chat(
                OpenAITask::CRM_ANALYSIS,
                $data['message'],
                "Tu es un assistant CRM. Réponds brièvement et naturellement en français.",
                $data['conversation_history'] ?? []
            );
            return LeadChatResponseDTO::forAnalysis($response, 0, OpenAITask::CRM_ANALYSIS->config()['model']->label());
        }

        $systemPrompt = "Assistant CRM expert. Règles strictes :\n"
            . "- Chiffre/stat simple demandé → 1-2 phrases max, pas de structure\n"
            . "- Comparaison ou classement → liste à puces courte\n"
            . "- Analyse complète demandée → synthèse (2-3 lignes) + bullets + 1-2 recommandations\n"
            . "Tableaux markdown UNIQUEMENT si >3 colonnes et données multiples. Français, factuel, sans remplissage.";

        $context = $this->buildCrmAnalysisContext($leads, $opportunites, $tiers);

        $response = $this->openaiService->chat(
            OpenAITask::CRM_ANALYSIS,
            $context . "\n\n=== QUESTION ===\n" . $data['message'],
            $systemPrompt,
            $data['conversation_history'] ?? []
        );

        return LeadChatResponseDTO::forAnalysis(
            $response,
            $leads->count() + $opportunites->count() + $tiers->count(),
            OpenAITask::CRM_ANALYSIS->config()['model']->label()
        );
    }

    /**
     * Mode analytics leads : 4 requêtes SQL consolidées au lieu de 8 appels (~17 requêtes).
     */
    private function handleAnalyticsLeads(array $data): LeadChatResponseDTO
    {
        // Message conversationnel → zéro requête SQL, zéro tokens de contexte
        if ($this->isConversational($data['message'])) {
            $response = $this->openaiService->chat(
                OpenAITask::CRM_ANALYSIS,
                $data['message'],
                "Tu es un assistant CRM analytics leads. Réponds brièvement et naturellement en français.",
                $data['conversation_history'] ?? []
            );
            return LeadChatResponseDTO::forAnalytics('analytics_leads', $response, 0, OpenAITask::CRM_ANALYSIS->config()['model']->label());
        }

        $stats = $this->leadStatistiqueService->getStatsConsolidees(
            $data['periode'] ?? 'month',
            $data['date_debut'] ?? null,
            $data['date_fin'] ?? null,
        );

        $systemPrompt = "Assistant CRM analytics. Règles strictes :\n"
            . "- Chiffre/stat simple demandé → 1-2 phrases max, pas de structure\n"
            . "- Comparaison ou classement → liste à puces courte\n"
            . "- Analyse complète demandée → synthèse (2-3 lignes) + bullets + 1-2 recommandations\n"
            . "Tableaux markdown UNIQUEMENT si >3 colonnes et données multiples. Français, factuel, sans remplissage.";

        $response = $this->openaiService->chat(
            OpenAITask::CRM_ANALYSIS,
            $this->buildLeadsStatsContext($stats) . "\n\n=== QUESTION ===\n" . $data['message'],
            $systemPrompt,
            $data['conversation_history'] ?? []
        );

        return LeadChatResponseDTO::forAnalytics(
            'analytics_leads',
            $response,
            (int) ($stats['total'] ?? 0),
            OpenAITask::CRM_ANALYSIS->config()['model']->label()
        );
    }

    /**
     * Mode analytics opportunités : charge les stats opportunités et analyse avec l'IA.
     */
    private function handleAnalyticsOpportunites(array $data): LeadChatResponseDTO
    {
        // Message conversationnel → zéro requête SQL, zéro tokens de contexte
        if ($this->isConversational($data['message'])) {
            $response = $this->openaiService->chat(
                OpenAITask::CRM_ANALYSIS,
                $data['message'],
                "Tu es un assistant CRM analytics opportunités. Réponds brièvement et naturellement en français.",
                $data['conversation_history'] ?? []
            );
            return LeadChatResponseDTO::forAnalytics('analytics_opportunites', $response, 0, OpenAITask::CRM_ANALYSIS->config()['model']->label());
        }

        $filters = [
            'periode'    => $data['periode'] ?? 'month',
            'date_debut' => $data['date_debut'] ?? null,
            'date_fin'   => $data['date_fin'] ?? null,
        ];
        $stats = $this->opportuniteService->getStatistiques($filters);

        $systemPrompt = "Assistant CRM analytics. Règles strictes :\n"
            . "- Chiffre/stat simple demandé → 1-2 phrases max, pas de structure\n"
            . "- Comparaison ou classement → liste à puces courte\n"
            . "- Analyse complète demandée → synthèse (2-3 lignes) + bullets + 1-2 recommandations\n"
            . "Tableaux markdown UNIQUEMENT si >3 colonnes et données multiples. Français, factuel, sans remplissage.";

        $response = $this->openaiService->chat(
            OpenAITask::CRM_ANALYSIS,
            $this->buildOpportunitesStatsContext($stats) . "\n\n=== QUESTION ===\n" . $data['message'],
            $systemPrompt,
            $data['conversation_history'] ?? []
        );

        return LeadChatResponseDTO::forAnalytics(
            'analytics_opportunites',
            $response,
            (int) ($stats['total'] ?? 0),
            OpenAITask::CRM_ANALYSIS->config()['model']->label()
        );
    }

    /**
     * Contexte texte des statistiques leads pour l'IA (format compact).
     */
    private function buildLeadsStatsContext(array $s): string
    {
        $f = fn ($v) => number_format((float) $v, 0, ',', ' ');

        $lines = ["=== STATISTIQUES LEADS ({$s['date_debut']} → {$s['date_fin']}) ==="];
        $lines[] = "Total:{$s['total']} | NOUVEAU:{$s['nouveaux']} QUALIFIE:{$s['qualifies']} PROPOSITION:{$s['propositions']} STANDBY:{$s['standby']} GAGNE:{$s['gagnes']} PERDU:{$s['perdus']}";
        $lines[] = "Conversion:{$s['taux_conversion']}% | Perte:{$s['taux_perte']}% | Score moy:{$s['score_moyen']}/100";
        $lines[] = "Relances:{$s['taux_relance']}% réalisées | Activités:{$s['taux_activite']}% réalisées | Propositions:{$s['total_propositions']}";
        $lines[] = "Valeur potentielle:{$f($s['valeur_potentielle'])} FCFA | Valeur réelle:{$f($s['valeur_reelle'])} FCFA";

        if ($s['par_source']->isNotEmpty()) {
            $lines[] = "Sources: " . $s['par_source']->map(fn ($r) => "{$r->source_nom}:{$r->total}(conv:" . ($r->total > 0 ? round($r->gagnes / $r->total * 100) : 0) . "%)")->implode(' | ');
        }
        if ($s['par_secteur']->isNotEmpty()) {
            $lines[] = "Secteurs: " . $s['par_secteur']->map(fn ($r) => "{$r->secteur_nom}:{$r->total}")->implode(' | ');
        }
        if ($s['par_type']->isNotEmpty()) {
            $lines[] = "Types: " . $s['par_type']->map(fn ($r) => ($r->type ?? 'N/R') . ":{$r->total}")->implode(' | ');
        }
        if ($s['par_ville']->isNotEmpty()) {
            $lines[] = "Villes: " . $s['par_ville']->map(fn ($r) => "{$r->ville_nom}:{$r->total}")->implode(' | ');
        }
        if ($s['perte_par_raison']->isNotEmpty()) {
            $lines[] = "Raisons perte: " . $s['perte_par_raison']->map(fn ($r) => "{$r->raison_nom}:{$r->total}")->implode(' | ');
        }

        return implode("\n", $lines);
    }

    /**
     * Contexte texte des statistiques opportunités pour l'IA (format compact, données complètes).
     */
    private function buildOpportunitesStatsContext(array $s): string
    {
        $f = fn ($v) => number_format((float) $v, 0, ',', ' ');

        $lines = ["=== STATISTIQUES OPPORTUNITÉS ==="];

        // Vue globale
        $lines[] = "Total:{$s['total']} | GAGNE:{$s['gagnees']} PERDU:{$s['perdues']} ACTIF:{$s['actives']} STANDBY:{$s['nb_standby']}";
        $lines[] = "Conversion:{$s['taux_conversion']}% | Perte:{$s['taux_perte']}% | Prob.moy:{$s['probabilite_moyenne']}% | Cycle:{$s['duree_moyenne_cycle']}j";

        // Valeurs financières clés
        $lines[] = "CA pipeline ouvert:{$f($s['ca_ouvert'])} FCFA | CA pondéré:{$f($s['ca_pondere'])} FCFA | CA gagné:{$f($s['ca_gagne'])} FCFA | CA perdu:{$f($s['ca_perdu'])} FCFA";
        $lines[] = "Ticket moy gagné:{$f($s['ticket_moyen_gagne'])} FCFA | Ticket moy perdu:{$f($s['ticket_moyen_perdu'])} FCFA | Écart budget moy:{$f($s['ecart_budget_moyen'])} FCFA";

        // Alertes urgence
        if (($s['opportunites_risque'] ?? 0) > 0 || ($s['opportunites_urgentes'] ?? 0) > 0) {
            $lines[] = "⚠ En retard:{$s['opportunites_risque']} | Urgentes (<7j):{$s['opportunites_urgentes']}";
        }

        // Pipeline par étape (count + budget)
        if (!empty($s['par_etape'])) {
            $etapes = collect($s['par_etape'])->filter(fn ($nb) => $nb > 0)
                ->map(fn ($nb, $etape) => "{$etape}:{$nb}(". $f($s['budget_par_etape'][$etape] ?? 0) ."FCFA)")
                ->implode(' | ');
            $lines[] = "Par étape: {$etapes}";
        }

        // Priorité
        if (!empty($s['par_priorite'])) {
            $prios = collect($s['par_priorite'])->filter(fn ($nb) => $nb > 0)
                ->map(fn ($nb, $p) => "{$p}:{$nb}(". $f($s['budget_par_priorite'][$p] ?? 0) ."FCFA)")
                ->implode(' | ');
            $lines[] = "Par priorité: {$prios}";
        }

        // CA par probabilité
        $lines[] = "CA prob.>75%:{$f($s['ca_haute_probabilite'])} | 50-75%:{$f($s['ca_moyenne_probabilite'])} | <50%:{$f($s['ca_faible_probabilite'])} FCFA";

        // Activités & relances
        $lines[] = "Activités:{$s['taux_realisation_activites']}% réalisées | Relances:{$s['taux_realisation_relances']}% réalisées | Propositions:{$s['propositions_effectuees']}";

        // Raisons de perte
        if (!empty($s['raisons_perte'])) {
            $raisons = collect($s['raisons_perte'])->map(fn ($r) => "{$r['raison_nom']}:{$r['total']}")->implode(' | ');
            $lines[] = "Raisons perte: {$raisons}";
        }

        // Source Lead vs Tiers
        if (isset($s['total_lead'])) {
            $lines[] = "Lead→:{$s['total_lead']} conv:{$s['taux_conversion_lead']}% | Tiers→:{$s['total_tiers']} conv:{$s['taux_conversion_tiers']}%";
        }

        // Forecast 6 mois
        if (!empty($s['forecast_par_mois'])) {
            $forecast = collect($s['forecast_par_mois'])
                ->map(fn ($m) => "{$m['mois_label']}:{$f($m['ca_pondere'])}FCFA({$m['nombre']}opp)")
                ->implode(' | ');
            $lines[] = "Forecast 6 mois: {$forecast}";
        }

        // Tranches montant
        if (!empty($s['tranches_montant'])) {
            $tranches = collect($s['tranches_montant'])->filter(fn ($t) => $t['total'] > 0)
                ->map(fn ($t) => "{$t['tranche']}:{$t['total']}")
                ->implode(' | ');
            $lines[] = "Tranches budget: {$tranches}";
        }

        return implode("\n", $lines);
    }

    /**
     * Mode génération d'email : charge un lead spécifique et appelle GPT-3.5 Turbo.
     */
    private function handleEmailGeneration(array $data): LeadChatResponseDTO
    {
        $lead = Lead::with([
            'sourceLead:id,name',
            'secteurActivite:id,name',
            'historiques' => fn ($q) => $q->orderByDesc('created_at')->limit(5),
            'relances'    => fn ($q) => $q->orderByDesc('date_prevue')->limit(3),
            'relances.objetRelance:id,nom',
        ])->findOrFail($data['lead_id']);

        $response  = $this->openaiService->generateEmail($this->buildLeadContext($lead), $data['message']);
        $leadName  = $lead->entreprise ?: $lead->nom_complet ?: "Lead #{$lead->id}";

        return LeadChatResponseDTO::forEmailGeneration(
            $response,
            $lead->id,
            $leadName,
            Lead::count(),
            $this->parseEmailResponse($response),
            OpenAITask::EMAIL_GENERATION->config()['model']->label()
        );
    }

    /**
     * Contexte CRM optimisé tokens : 1 ligne ultra-compacte par record.
     * Tous les records sont inclus — seul le format est compressé.
     */
    private function buildCrmAnalysisContext($leads, $opportunites, $tiers): string
    {
        $parts = [];

        // ── SYNTHÈSE GLOBALE ─────────────────────────────────────────────────
        $leadByEtat  = $leads->groupBy('etat_lead')->map->count();
        $oppByEtape  = $opportunites->groupBy('etape_pipeline')->map->count();
        $tiersByType = $tiers->groupBy('type')->map->count();

        $synth = ["=== SYNTHÈSE GLOBALE ==="];
        $synth[] = "Leads ({$leads->count()}) : " . collect(['NOUVEAU', 'QUALIFIE', 'PROPOSITION', 'STANDBY', 'GAGNE', 'PERDU'])
            ->filter(fn ($e) => ($leadByEtat[$e] ?? 0) > 0)
            ->map(fn ($e) => "{$e}:" . ($leadByEtat[$e] ?? 0))
            ->implode(' | ');
        $synth[] = "Opportunités ({$opportunites->count()}) : " . collect(['QUALIFIE', 'PROPOSITION', 'NEGOCIATION', 'STANDBY', 'GAGNE', 'PERDU'])
            ->filter(fn ($e) => ($oppByEtape[$e] ?? 0) > 0)
            ->map(fn ($e) => "{$e}:" . ($oppByEtape[$e] ?? 0))
            ->implode(' | ');
        $synth[] = "Tiers ({$tiers->count()}) : " . collect(['CLIENT', 'FOURNISSEUR'])
            ->filter(fn ($e) => ($tiersByType[$e] ?? 0) > 0)
            ->map(fn ($e) => "{$e}:" . ($tiersByType[$e] ?? 0))
            ->implode(' | ');
        $topLeadSrc = $leads->groupBy(fn ($l) => $l->sourceLead?->name ?? 'N/R')->map->count()->sortDesc()->take(3);
        $topOppSrc  = $opportunites->groupBy(fn ($o) => $o->sourceLead?->name ?? 'N/R')->map->count()->sortDesc()->take(3);
        $synth[] = "Top sources leads : " . $topLeadSrc->map(fn ($n, $s) => "{$s}({$n})")->implode(', ')
            . " | Top sources opps. : " . $topOppSrc->map(fn ($n, $s) => "{$s}({$n})")->implode(', ');
        $parts[] = implode("\n", $synth);

        // ── LEADS (1 ligne par lead) ──────────────────────────────────────────
        if ($leads->isNotEmpty()) {
            $lines = ["\n=== LEADS ==="];
            foreach ($leads as $lead) {
                $name   = $lead->entreprise ?: $lead->nom_complet ?: "Lead#{$lead->id}";
                $budget = $lead->budget_valide
                    ? number_format($lead->budget_valide, 0, ',', ' ')
                    : ($lead->budget_estimatif ? '~' . number_format($lead->budget_estimatif, 0, ',', ' ') : 'N/R');
                $date = $lead->date_derniere_interaction
                    ? $lead->date_derniere_interaction->format('d/m/Y')
                    : ($lead->created_at ? $lead->created_at->format('d/m/Y') : 'N/R');
                $lines[] = "L#{$lead->id} {$name} | {$lead->etat_lead} s:" . ($lead->score ?? '?') . " b:{$budget} i:" . ($lead->interet ?? '?') . " | " . ($lead->secteurActivite?->name ?? '?') . "/" . ($lead->sourceLead?->name ?? '?') . " | act:{$lead->nombre_activite_realise}/{$lead->nombre_activite_planifie} rel:{$lead->nombre_relance_realise}/{$lead->nombre_relance_planifie} prop:{$lead->nombre_proposition_effectuee} | {$date}";
            }
            $parts[] = implode("\n", $lines);
        }

        // ── OPPORTUNITÉS (1 ligne par opp) ────────────────────────────────────
        if ($opportunites->isNotEmpty()) {
            $lines = ["\n=== OPPORTUNITÉS ==="];
            foreach ($opportunites as $opp) {
                $budget = $opp->budget_valide
                    ? number_format($opp->budget_valide, 0, ',', ' ')
                    : ($opp->budget_estimatif ? '~' . number_format($opp->budget_estimatif, 0, ',', ' ') : 'N/R');
                $cloture = $opp->date_cloture_prevue ? $opp->date_cloture_prevue->format('d/m/Y') : 'N/R';
                $lines[] = "O#{$opp->id} {$opp->nom_opportunite} | {$opp->etape_pipeline} p:" . ($opp->probabilite ?? '?') . "% b:{$budget} prio:" . ($opp->priorite ?? '?') . " | " . ($opp->secteurActivite?->name ?? '?') . "/" . ($opp->sourceLead?->name ?? '?') . " | act:{$opp->nombre_activite_realise}/{$opp->nombre_activite_planifie} rel:{$opp->nombre_relance_realise}/{$opp->nombre_relance_planifie} | cl:{$cloture}";
            }
            $parts[] = implode("\n", $lines);
        }

        // ── TIERS (1 ligne par tiers + prestations condensées) ───────────────
        if ($tiers->isNotEmpty()) {
            $lines = ["\n=== TIERS ==="];
            foreach ($tiers as $t) {
                $name    = $t->raison_sociale ?: $t->code_tiers ?: "Tiers#{$t->id}";
                $ca      = $t->ca_total ? number_format($t->ca_total, 0, ',', ' ') : 'N/R';
                $derniere = $t->date_derniere_action ? $t->date_derniere_action->format('d/m/Y') : 'N/R';

                $factures  = $t->relationLoaded('factures') ? ($t->factures ?? collect()) : collect();
                $facturePart = '';
                if ($factures->isNotEmpty()) {
                    $mtTotal = number_format((float) $factures->sum('montant_total'), 0, ',', ' ');
                    $prestations = [];
                    foreach ($factures as $f) {
                        foreach ($f->facture_prestations ?? collect() as $fp) {
                            $prestations[] = $fp->prestation?->name ?? "P#{$fp->prestation_id}";
                        }
                    }
                    $prestStr = implode(',', array_slice(array_unique($prestations), 0, 4));
                    $facturePart = " | docs:{$factures->count()} mt:{$mtTotal} [{$prestStr}]";
                }

                $lines[] = "T#{$t->id} {$name} | {$t->type} " . ($t->actif ? 'actif' : 'inactif') . " ca:{$ca} dernier:{$derniere}{$facturePart}";
            }
            $parts[] = implode("\n", $lines);
        }

        return implode("\n", $parts);
    }

    /**
     * Contexte d'un lead unique pour la génération d'email.
     */
    private function buildLeadContext($lead): string
    {
        $budget = $lead->budget_valide
            ? number_format($lead->budget_valide, 0, ',', ' ') . ' FCFA'
            : ($lead->budget_estimatif ? '~' . number_format($lead->budget_estimatif, 0, ',', ' ') . ' FCFA' : 'Non renseigné');

        $lines = [
            "=== LEAD #{$lead->id} ===",
            "Contact     : {$lead->nom_complet}",
            "Email       : {$lead->email}",
            "Téléphone   : {$lead->telephone}",
            "Entreprise  : {$lead->entreprise}",
            "Secteur     : " . ($lead->secteurActivite?->name ?? 'Non renseigné'),
            "Taille      : {$lead->taille}",
            "État CRM    : {$lead->etat_lead}",
            "Score       : {$lead->score}/100",
            "Intérêt     : {$lead->interet}",
            "Budget      : {$budget}",
            "Source      : " . ($lead->sourceLead?->name ?? 'Non renseigné'),
        ];

        if ($lead->note_interne) {
            $lines[] = "Note        : {$lead->note_interne}";
        }

        if ($lead->historiques && $lead->historiques->isNotEmpty()) {
            $lines[] = "\nHistorique récent :";
            foreach ($lead->historiques as $h) {
                $lines[] = "  - " . date('d/m/Y', strtotime($h->created_at)) . " : {$h->description}";
            }
        }

        if ($lead->relances && $lead->relances->isNotEmpty()) {
            $lines[] = "\nRelances planifiées :";
            foreach ($lead->relances as $r) {
                $date    = $r->date_prevue ? date('d/m/Y', strtotime($r->date_prevue)) : 'N/R';
                $lines[] = "  - {$date} : " . ($r->objetRelance?->nom ?? 'Relance');
            }
        }

        return implode("\n", $lines);
    }

    /**
     * Détecte si le message est conversationnel (salutation, remerciement, réponse courte…).
     * Dans ce cas, on évite de charger le contexte DB et de gaspiller des tokens.
     */
    private function isConversational(string $message): bool
    {
        $clean = mb_strtolower(trim($message));

        $patterns = [
            '/^(bonjour|bonsoir|salut|hello|hi|hey|coucou)\s*[!?.]*$/',
            '/^(merci+|thanks?|parfait|super|génial|top|cool|bien|ok|d\'accord|bravo)\s*[!?.]*$/',
            '/^comment\s+(ça va|tu vas|vous allez)\s*[!?.]*$/',
            '/^ça va\s*[!?.]*$/',
            '/^(oui|non|ouais|nope)\s*[!?.]*$/',
            '/^(c\'est\s+(tout|bon|parfait|bien|noté))\s*[!?.]*$/',
            '/^(au revoir|à bientôt|à\+|bye)\s*[!?.]*$/',
            '/^(qui es[- ]tu|tu es quoi|c\'est quoi|qu\'est[- ]ce que tu (es|fais))\s*[!?.]*$/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $clean)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Extrait objet et corps d'une réponse email au format "OBJET: ...\n\n[corps]".
     *
     * @return array{objet: string, corps: string}
     */
    private function parseEmailResponse(string $response): array
    {
        $trimmed = trim($response);

        if (preg_match('/^OBJET\s*:\s*(.+?)[\r\n]+[\r\n]+([\s\S]+)$/i', $trimmed, $m)) {
            return ['objet' => trim($m[1]), 'corps' => trim($m[2])];
        }
        if (preg_match('/^OBJET\s*:\s*(.+?)[\r\n]+([\s\S]+)$/i', $trimmed, $m)) {
            return ['objet' => trim($m[1]), 'corps' => trim($m[2])];
        }

        return ['objet' => 'Email généré', 'corps' => $trimmed];
    }
}
