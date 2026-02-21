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
use Exception;
use Illuminate\Support\Facades\Log;

/**
 * Assistant IA global CRM : analyse complète (leads, opportunités, tiers) et génération d'emails.
 *
 * Modes :
 *   - crm_analysis    : analyse de tous les leads, opportunités et tiers (GPT-4o Mini)
 *   - email_generation : email commercial pour un lead spécifique (GPT-3.5 Turbo)
 */
class CrmGlobalAssistantController extends ApiResponse
{
    public function __construct(
        protected OpenAIService $openaiService
    ) {}

    /**
     * Chat avec l'IA : analyse CRM globale ou génération d'email commercial.
     */
    public function chat(ChatLeadRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $data = $request->validated();

            $dto = $data['mode'] === 'email_generation'
                ? $this->handleEmailGeneration($data)
                : $this->handleCrmAnalysis($data);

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
     * Mode analyse CRM : charge leads + opportunités + tiers et interroge GPT-4o Mini.
     */
    private function handleCrmAnalysis(array $data): LeadChatResponseDTO
    {
        $leads = Lead::with(['sourceLead:id,name', 'secteurActivite:id,name'])
            ->select([
                'id', 'nom_complet', 'entreprise', 'email',
                'etat_lead', 'score', 'budget_estimatif', 'budget_valide',
                'interet', 'type', 'taille', 'note_interne',
                'source_leads_id', 'secteur_activite_id',
                'date_derniere_interaction', 'created_at',
                'nombre_activite_planifie', 'nombre_activite_realise',
                'nombre_relance_planifie', 'nombre_relance_realise',
                'nombre_proposition_effectuee',
            ])->get();

        $opportunites = Opportunite::with(['sourceLead:id,name', 'secteurActivite:id,name', 'lead:id,entreprise,nom_complet'])
            ->select([
                'id', 'code_opportunite', 'nom_opportunite', 'lead_id', 'tiers_id',
                'source_leads_id', 'secteur_activite_id',
                'etape_pipeline', 'probabilite', 'budget_estimatif', 'budget_valide',
                'interet', 'taille', 'priorite', 'score_priorite',
                'date_creation', 'date_cloture_prevue', 'date_cloture_reelle',
                'prochaine_action', 'date_prochaine_action', 'description',
                'nombre_activite_planifie', 'nombre_activite_realise',
                'nombre_relance_planifie', 'nombre_relance_realise',
                'nombre_proposition_effectuee',
            ])->get();

        $tiersWith = ['sourceLead:id,name', 'secteurActivite:id,name', 'ville:id,name'];
        if (class_exists(\Asnec\Comptabilite\App\Models\Facture::class)) {
            $tiersWith['factures'] = fn ($q) => $q->select(['id', 'tiers_id', 'type', 'montant_total', 'date_expedition', 'created_at'])
                ->orderByDesc('created_at')->limit(10);
            $tiersWith['factures.facture_prestations'] = fn ($q) => $q->select(['id', 'facture_id', 'prestation_id', 'quantity', 'montant_prestation']);
            $tiersWith['factures.facture_prestations.prestation'] = fn ($q) => $q->select(['id', 'code_prestation', 'name']);
        }
        $tiers = Tiers::with($tiersWith)
            ->select([
                'id', 'code_tiers', 'raison_sociale', 'type', 'type_tiers', 'type_personne',
                'email', 'telephone', 'actif', 'taille', 'source_leads_id', 'secteur_activite_id', 'ville_id',
                'date_premier_contact', 'date_derniere_action', 'date_derniere_commande',
                'ca_total', 'notes', 'created_at',
            ])->get();

        if ($leads->isEmpty() && $opportunites->isEmpty() && $tiers->isEmpty()) {
            throw new Exception('Aucune donnée CRM trouvée (leads, opportunités et tiers vides).');
        }

        $systemPrompt = "Tu es un expert CRM et analyste commercial senior. Tu analyses les données CRM (leads, opportunités et tiers clients/fournisseurs) et donnes des recommandations actionnables en français.\n\n"
            . "Structure ta réponse : synthèse, points clés, recommandations par segment. Utilise des tableaux markdown quand c'est pertinent.\n"
            . "Sois concis, factuel et orienté vers l'action. Base-toi uniquement sur les données fournies.";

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
     * Contexte complet pour l'analyse CRM : synthèse + leads + opportunités + tiers.
     */
    private function buildCrmAnalysisContext($leads, $opportunites, $tiers): string
    {
        $parts = [];

        // ── SYNTHÈSE GLOBALE ─────────────────────────────────────────────────
        $leadByEtat = $leads->groupBy('etat_lead')->map->count();
        $oppByEtape = $opportunites->groupBy('etape_pipeline')->map->count();
        $tiersByType = $tiers->groupBy('type')->map->count();
        $leadSources = $leads->groupBy(fn ($l) => $l->sourceLead?->name ?? 'N/R')->map->count()->sortDesc()->take(5);
        $oppSources  = $opportunites->groupBy(fn ($o) => $o->sourceLead?->name ?? 'N/R')->map->count()->sortDesc()->take(5);
        $tiersSources = $tiers->groupBy(fn ($t) => $t->sourceLead?->name ?? 'N/R')->map->count()->sortDesc()->take(5);

        $synth = ["=== SYNTHÈSE GLOBALE ==="];
        $synth[] = "Leads : {$leads->count()} total | " . collect(['GAGNE', 'PERDU', 'NOUVEAU', 'QUALIFIE', 'PROPOSITION', 'STANDBY'])
            ->filter(fn ($e) => ($leadByEtat[$e] ?? 0) > 0)
            ->map(fn ($e) => "{$e}: " . ($leadByEtat[$e] ?? 0))
            ->implode(' | ');
        $synth[] = "Opportunités : {$opportunites->count()} total | " . collect(['GAGNE', 'PERDU', 'QUALIFIE', 'PROPOSITION', 'NEGOCIATION', 'STANDBY'])
            ->filter(fn ($e) => ($oppByEtape[$e] ?? 0) > 0)
            ->map(fn ($e) => "{$e}: " . ($oppByEtape[$e] ?? 0))
            ->implode(' | ');
        $synth[] = "Tiers : {$tiers->count()} total | " . collect(['CLIENT', 'FOURNISSEUR'])
            ->filter(fn ($e) => ($tiersByType[$e] ?? 0) > 0)
            ->map(fn ($e) => "{$e}: " . ($tiersByType[$e] ?? 0))
            ->implode(' | ');
        $synth[] = "Top sources leads : " . $leadSources->map(fn ($n, $s) => "{$s} ({$n})")->implode(', ');
        $synth[] = "Top sources opp. : " . $oppSources->map(fn ($n, $s) => "{$s} ({$n})")->implode(', ');
        $synth[] = "Top sources tiers : " . $tiersSources->map(fn ($n, $s) => "{$s} ({$n})")->implode(', ');
        $parts[] = implode("\n", $synth);

        // ── LEADS (variables d'analyse prioritaires) ─────────────────────────
        if ($leads->isNotEmpty()) {
            $lines = ["\n=== LEADS — Variables d'analyse ==="];
            foreach ($leads as $lead) {
                $name   = $lead->entreprise ?: $lead->nom_complet ?: "Lead #{$lead->id}";
                $budget = $lead->budget_valide ? number_format($lead->budget_valide, 0, ',', ' ') . ' €'
                    : ($lead->budget_estimatif ? '~' . number_format($lead->budget_estimatif, 0, ',', ' ') . ' €' : 'N/R');
                $date   = $lead->date_derniere_interaction ? $lead->date_derniere_interaction->format('d/m/Y') : ($lead->created_at ? $lead->created_at->format('d/m/Y') : 'N/R');

                $lines[] = "\n[Lead #{$lead->id}] {$name}";
                $lines[] = "  État: {$lead->etat_lead} | Score: " . ($lead->score ?? 'N/R') . "/100 | Budget: {$budget} | Intérêt: " . ($lead->interet ?? 'N/R');
                $lines[] = "  Type: " . ($lead->type ?? 'N/R') . " | Taille: " . ($lead->taille ?? 'N/R') . " | Secteur: " . ($lead->secteurActivite?->name ?? 'N/R') . " | Source: " . ($lead->sourceLead?->name ?? 'N/R');
                $lines[] = "  Activités: planifiées {$lead->nombre_activite_planifie} / réalisées {$lead->nombre_activite_realise} | Relances: planifiées {$lead->nombre_relance_planifie} / réalisées {$lead->nombre_relance_realise} | Propositions: {$lead->nombre_proposition_effectuee}";
                $lines[] = "  Dernière interaction: {$date}";
                if ($lead->note_interne) {
                    $note = mb_substr($lead->note_interne, 0, 120);
                    $lines[] = "  Note: {$note}" . (mb_strlen($lead->note_interne) > 120 ? '...' : '');
                }
            }
            $parts[] = implode("\n", $lines);
        }

        // ── OPPORTUNITÉS (variables d'analyse prioritaires) ───────────────────
        if ($opportunites->isNotEmpty()) {
            $lines = ["\n=== OPPORTUNITÉS — Variables d'analyse ==="];
            foreach ($opportunites as $opp) {
                $budget = $opp->budget_valide ? number_format($opp->budget_valide, 0, ',', ' ') . ' €'
                    : ($opp->budget_estimatif ? '~' . number_format($opp->budget_estimatif, 0, ',', ' ') . ' €' : 'N/R');
                $cloture = $opp->date_cloture_prevue ? $opp->date_cloture_prevue->format('d/m/Y') : 'N/R';

                $lines[] = "\n[Opp #{$opp->id}] {$opp->nom_opportunite}";
                $lines[] = "  Étape: {$opp->etape_pipeline} | Probabilité: " . ($opp->probabilite ?? 'N/R') . "% | Budget: {$budget} | Priorité: " . ($opp->priorite ?? 'N/R');
                $lines[] = "  Intérêt: " . ($opp->interet ?? 'N/R') . " | Taille: " . ($opp->taille ?? 'N/R') . " | Secteur: " . ($opp->secteurActivite?->name ?? 'N/R') . " | Source: " . ($opp->sourceLead?->name ?? 'N/R');
                $lines[] = "  Activités: planifiées {$opp->nombre_activite_planifie} / réalisées {$opp->nombre_activite_realise} | Relances: planifiées {$opp->nombre_relance_planifie} / réalisées {$opp->nombre_relance_realise} | Propositions: {$opp->nombre_proposition_effectuee}";
                $lines[] = "  Clôture prévue: {$cloture}" . ($opp->prochaine_action ? " | Prochaine action: {$opp->prochaine_action}" : '');
                if ($opp->description) {
                    $desc = mb_substr($opp->description, 0, 100);
                    $lines[] = "  Description: {$desc}" . (mb_strlen($opp->description) > 100 ? '...' : '');
                }
            }
            $parts[] = implode("\n", $lines);
        }

        // ── TIERS (clients / fournisseurs — factures + prestations) ───────────
        if ($tiers->isNotEmpty()) {
            $lines = ["\n=== TIERS — Clients / Fournisseurs (factures, prestations) ==="];
            foreach ($tiers as $t) {
                $name = $t->raison_sociale ?: $t->code_tiers ?: "Tiers #{$t->id}";
                $derniere = $t->date_derniere_action ? $t->date_derniere_action->format('d/m/Y') : ($t->date_premier_contact ? $t->date_premier_contact->format('d/m/Y') : 'N/R');
                $ca = $t->ca_total ? number_format($t->ca_total, 0, ',', ' ') . ' €' : 'N/R';
                $actif = $t->actif ? 'actif' : 'inactif';

                $lines[] = "\n[Tiers #{$t->id}] {$name} ({$t->code_tiers})";
                $lines[] = "  Type: {$t->type} | {$actif} | Taille: " . ($t->taille ?? 'N/R') . " | Secteur: " . ($t->secteurActivite?->name ?? 'N/R') . " | Source: " . ($t->sourceLead?->name ?? 'N/R');
                $lines[] = "  Ville: " . ($t->ville?->name ?? 'N/R') . " | CA total: {$ca} | Dernière action: {$derniere}";

                $factures = $t->relationLoaded('factures') ? ($t->factures ?? collect()) : collect();
                if ($factures->isNotEmpty()) {
                    $nbDevis = $factures->whereIn('type', ['proforma'])->count();
                    $nbFactures = $factures->whereIn('type', ['facture'])->count();
                    $mtTotal = (float) ($factures->sum('montant_total') ?? 0);
                    $lines[] = "  Factures: {$factures->count()} doc. (devis: {$nbDevis}, factures: {$nbFactures}) | Montant total: " . number_format($mtTotal, 0, ',', ' ') . ' €';
                    $prestationsList = [];
                    foreach ($factures as $f) {
                        foreach ($f->facture_prestations ?? collect() as $fp) {
                            $qty = $fp->quantity ?? 0;
                            $mt = (float) ($fp->montant_prestation ?? 0);
                            $prest = $fp->prestation ?? null;
                            $label = $prest ? ($prest->name ?? $prest->code_prestation ?? "Prest #" . ($fp->prestation_id ?? '?')) : ("Prest #" . ($fp->prestation_id ?? '?'));
                            $prestationsList[] = "{$label} (x{$qty} = " . number_format($mt, 0, ',', ' ') . ' €)';
                        }
                    }
                    if (!empty($prestationsList)) {
                        $prestationsList = array_slice(array_values(array_unique($prestationsList)), 0, 8);
                        $lines[] = "  Prestations (via facture_prestations): " . implode(' | ', $prestationsList);
                    }
                }

                if ($t->notes) {
                    $note = mb_substr($t->notes, 0, 100);
                    $lines[] = "  Note: {$note}" . (mb_strlen($t->notes) > 100 ? '...' : '');
                }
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
            ? number_format($lead->budget_valide, 0, ',', ' ') . ' €'
            : ($lead->budget_estimatif ? '~' . number_format($lead->budget_estimatif, 0, ',', ' ') . ' €' : 'Non renseigné');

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
