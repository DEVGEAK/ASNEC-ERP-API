<?php

namespace Asnec\Crm\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Enums\AI\OpenAITask;
use App\Exceptions\OpenAIException;
use App\Services\OpenAIService;
use Asnec\Crm\App\Http\Request\ChatCrmAssistantRequest;
use Asnec\Crm\App\Models\Lead;
use Asnec\Crm\App\Models\Opportunite;
use Asnec\Crm\App\Models\Tiers;
use Exception;
use Illuminate\Support\Facades\Log;

class CrmAssistantController extends ApiResponse
{
    public function __construct(
        private readonly OpenAIService $openAI
    ) {}

    /**
     * Chat avec l'assistant IA sur une entité CRM (lead, opportunité, tiers).
     * Utilise OpenAITask::COMPLEX_TEXT (GPT-4o Mini, temp 0.3) pour des analyses
     * factuelles et des recommandations adaptées au statut.
     */
    public function chat(ChatCrmAssistantRequest $request)
    {
        try {
            $data = $request->validated();
            $entityType = $data['entity_type'];
            $entityId   = (int) $data['entity_id'];
            $message    = $data['message'];
            $maxTokens  = $data['max_tokens'] ?? 1000;
            $history    = $data['conversation_history'] ?? [];

            $entity = $this->loadEntity($entityType, $entityId);
            if (! $entity) {
                return $this->sendErrorResponse(
                    new Exception("Entité [{$entityType}] #{$entityId} introuvable.")
                );
            }

            $context = $this->formatEntityContext($entityType, $entity);
            $systemPrompt = $this->buildSystemPrompt($entityType, $context);

            $historyFormatted = array_map(function ($item) {
                return [
                    'role'    => $item['role'],
                    'content' => $item['content'],
                ];
            }, $history);

            $response = $this->openAI->chat(
                OpenAITask::COMPLEX_TEXT,
                $message,
                $systemPrompt,
                $historyFormatted,
                $maxTokens
            );

            return $this->sendSuccessResponse('Réponse de l\'assistant IA', [
                'response' => $response,
                'timestamp' => now()->toIso8601String(),
            ]);
        } catch (OpenAIException $e) {
            Log::error('CrmAssistantController::chat — OpenAI', [
                'task'   => $e->getTask()->label(),
                'status' => $e->getHttpStatus(),
                'body'   => $e->getApiBody(),
            ]);

            $msg = $e->isRateLimited()
                ? 'Quota API dépassé. Réessayez dans quelques instants.'
                : ($e->isAuthError()
                    ? 'Erreur de configuration API. Contactez l\'administrateur.'
                    : 'Erreur lors de la communication avec l\'assistant IA.');

            return response()->json([
                'status' => false,
                'msg'    => $msg,
                'data'   => null,
            ], $e->getHttpStatus() > 0 ? $e->getHttpStatus() : 503);
        } catch (Exception $e) {
            Log::error('CrmAssistantController::chat', [
                'message' => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);
            return $this->sendErrorResponse($e);
        }
    }

    private function loadEntity(string $type, int $id): ?object
    {
        return match ($type) {
            'lead' => Lead::with(['sourceLead', 'secteurActivite', 'ville', 'equipe', 'agents.personne', 'raisonPerte', 'raisonGagne'])
                ->find($id),
            'opportunite' => Opportunite::with([
                'lead', 'tiers', 'sourceLead', 'secteurActivite', 'categorieOpportunite',
                'raisonPerte', 'raisonGagne', 'competitorChoisi',
            ])->find($id),
            'tiers' => Tiers::with(['ville', 'sourceLead', 'secteurActivite'])->find($id),
            default => null,
        };
    }

    private function formatEntityContext(string $type, object $entity): string
    {
        return match ($type) {
            'lead'       => $this->formatLeadContext($entity),
            'opportunite' => $this->formatOpportuniteContext($entity),
            'tiers'      => $this->formatTiersContext($entity),
            default     => json_encode($entity->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        };
    }

    /**
     * Contexte Lead : variables d'analyse en priorité, relations, puis le reste.
     */
    private function formatLeadContext(object $entity): string
    {
        $arr = $entity->toArray();

        // Variables prioritaires pour l'analyse
        $priorityKeys = [
            'etat_lead', 'type', 'taille', 'interet', 'score',
            'budget_estimatif', 'budget_valide',
            'montant_previsionnel', 'montant_final',
            'note_interne',
            'nombre_activite_planifie', 'nombre_activite_realise',
            'nombre_relance_planifie', 'nombre_relance_realise',
            'nombre_proposition_effectuee',
            'date_derniere_interaction',
        ];

        $relationKeys = ['source_lead', 'secteur_activite', 'ville', 'equipe', 'agents', 'raison_perte', 'raison_gagne'];

        $priority  = [];
        $relations = [];
        $reste     = [];

        foreach ($arr as $key => $value) {
            if (in_array($key, $priorityKeys)) {
                $priority[$key] = $value;
            } elseif (in_array($key, $relationKeys)) {
                $relations[$key] = $value;
            } else {
                $reste[$key] = $value;
            }
        }

        // Nettoyer les champs inutiles du reste
        $skip = ['created_at', 'updated_at', 'deleted_at', 'created_by', 'updated_by', 'delete_by'];
        foreach ($skip as $key) {
            unset($reste[$key]);
        }

        $etat = $arr['etat_lead'] ?? null;
        $statutLine = $this->interpretLeadStatut($etat);

        $section1 = "=== STATUT ET INDICATEURS CLÉS (prioritaires) ===\n"
            . $statutLine . "\n"
            . json_encode($priority, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        $section2 = "\n\n=== ENTITÉS LIÉES (source, secteur, ville, équipe, agents, raisons) ===\n"
            . json_encode($relations, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        $section3 = "\n\n=== AUTRES DONNÉES ===\n"
            . json_encode($reste, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        return $section1 . $section2 . $section3;
    }

    private function interpretLeadStatut(?string $etat): string
    {
        return match ($etat) {
            'NOUVEAU'     => "État : NOUVEAU — Lead entrant non encore qualifié. Recommande des actions de premier contact, de découverte des besoins et de qualification (budget, intérêt, taille).",
            'QUALIFIE'    => "État : QUALIFIÉ — Lead validé. Recommande des actions pour préparer et envoyer une proposition commerciale adaptée au budget et aux besoins identifiés.",
            'PROPOSITION' => "État : PROPOSITION — Offre soumise. Recommande des actions de suivi, de relance et d'argumentation pour conclure. Analyse le nombre de relances déjà effectuées.",
            'STANDBY'     => "État : EN ATTENTE — Lead en pause. Recommande une relance prudente et analyse les raisons de la mise en attente.",
            'GAGNE'       => "État : GAGNÉ — Lead converti avec succès. Adapte tes recommandations : suivi post-vente, onboarding, conversion en client, opportunités créées. NE propose PAS d'actions pour le gagner.",
            'PERDU'       => "État : PERDU — Lead perdu. Adapte tes recommandations : analyse de la raison de perte, leçons apprises, éventuelle relance future. NE propose PAS d'actions pour le convertir.",
            default       => 'État : ' . ($etat ?? 'non défini'),
        };
    }

    private function formatOpportuniteContext(object $entity): string
    {
        $arr = $entity->toArray();
        $skip = ['created_at', 'updated_at', 'deleted_at', 'created_by', 'updated_by'];
        foreach ($skip as $key) {
            unset($arr[$key]);
        }

        $etape = $arr['etape_pipeline'] ?? null;
        $statutLine = $this->interpretOpportuniteStatut($etape);

        // Champs prioritaires pour l'analyse
        $priorityKeys = [
            'etape_pipeline', 'probabilite', 'priorite', 'score_priorite',
            'budget_estimatif', 'budget_valide',
            'prochaine_action', 'date_prochaine_action',
            'date_cloture_prevue', 'date_cloture_reelle',
            'nombre_activite_planifie', 'nombre_activite_realise',
            'nombre_relance_planifie', 'nombre_relance_realise',
            'nombre_proposition_effectuee',
        ];

        $relationKeys = ['lead', 'tiers', 'categorie_opportunite', 'raison_perte', 'raison_gagne', 'competitor_choisi'];

        $priority  = [];
        $relations = [];
        $reste     = [];

        foreach ($arr as $key => $value) {
            if (in_array($key, $priorityKeys)) {
                $priority[$key] = $value;
            } elseif (in_array($key, $relationKeys)) {
                $relations[$key] = $value;
            } else {
                $reste[$key] = $value;
            }
        }

        $section1 = "=== STATUT ET INDICATEURS CLÉS (prioritaires) ===\n"
            . $statutLine . "\n"
            . json_encode($priority, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        $section2 = "\n\n=== ENTITÉS LIÉES (lead source, tiers, catégorie, concurrent, raisons) ===\n"
            . json_encode($relations, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        $section3 = "\n\n=== AUTRES DONNÉES ===\n"
            . json_encode($reste, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        return $section1 . $section2 . $section3;
    }

    private function interpretOpportuniteStatut(?string $etape): string
    {
        return match ($etape) {
            'QUALIFIE'    => "Étape : QUALIFIÉE — Opportunité en cours de qualification. Recommande des actions pour approfondir le besoin, valider le budget et préparer une proposition.",
            'PROPOSITION' => "Étape : PROPOSITION — Une offre a été soumise. Recommande des actions de suivi, de relance et d'argumentation pour conclure.",
            'NEGOCIATION' => "Étape : NÉGOCIATION — En phase de négociation. Recommande des actions pour lever les objections, défendre les marges et accélérer la signature.",
            'STANDBY'     => "Étape : EN ATTENTE — Opportunité en pause. Recommande des actions adaptées au contexte (relance prudente, surveillance).",
            'GAGNE'       => "Étape : GAGNÉE — Opportunité conclue. Adapte tes recommandations : suivi post-vente, onboarding client, facturation. NE propose PAS d'actions pour la gagner.",
            'PERDU'       => "Étape : PERDUE — Opportunité perdue. Adapte tes recommandations : analyse des raisons (concurrent, budget, timing), leçons apprises. NE propose PAS d'actions pour la convertir.",
            default       => 'Étape : ' . ($etape ?? 'non définie'),
        };
    }

    private function formatTiersContext(object $entity): string
    {
        $arr = $entity->toArray();
        $skip = ['created_at', 'updated_at', 'deleted_at', 'created_by', 'updated_by'];
        foreach ($skip as $key) {
            unset($arr[$key]);
        }
        return json_encode($arr, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    private function buildSystemPrompt(string $entityType, string $context): string
    {
        $label = match ($entityType) {
            'lead'        => 'lead',
            'opportunite' => 'opportunité',
            'tiers'       => 'tiers (client / prospect / fournisseur)',
            default       => 'entité CRM',
        };

        $specificInstructions = match ($entityType) {
            'opportunite' => "\n\nPour analyser cette opportunité, accorde une attention particulière aux éléments suivants :"
                . "\n- Étape pipeline et probabilité de gain"
                . "\n- Écart entre budget estimatif et budget validé"
                . "\n- Ratio activités/relances réalisées vs planifiées (indicateur d'engagement)"
                . "\n- Date de clôture prévue et urgence éventuelle"
                . "\n- Prochaine action définie et sa date"
                . "\n- Présence de concurrents et raison de perte/gain si disponible"
                . "\n- Nombre de propositions effectuées"
                . "\nAdapte STRICTEMENT tes recommandations à l'étape pipeline (QUALIFIE, PROPOSITION, NEGOCIATION, STANDBY, GAGNE, PERDU).",
            'lead' => "\n\nPour analyser ce lead, accorde une attention particulière aux éléments suivants :"
                . "\n- État du lead et score"
                . "\n- Niveau d'intérêt et taille de l'entreprise"
                . "\n- Écart entre budget estimatif et budget validé"
                . "\n- Ratio activités/relances réalisées vs planifiées (indicateur d'engagement)"
                . "\n- Nombre de propositions effectuées"
                . "\n- Date de dernière interaction (ancienneté du contact)"
                . "\n- Agents assignés et équipe responsable"
                . "\n- Raison de perte ou de gain si disponible"
                . "\nAdapte STRICTEMENT tes recommandations à l'état (NOUVEAU, QUALIFIE, PROPOSITION, STANDBY, GAGNE, PERDU).",
            default => '',
        };

        return "Tu es un assistant CRM expert. Tu réponds aux questions de l'utilisateur sur un {$label}."
            . "\n\nRespecte STRICTEMENT le statut indiqué pour adapter tes recommandations."
            . $specificInstructions
            . "\n\nContexte du {$label} :\n\n{$context}"
            . "\n\nRéponds de manière concise, utile et professionnelle en français. Base-toi uniquement sur les données fournies.";
    }
}
