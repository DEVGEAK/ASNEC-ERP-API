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
            'lead' => Lead::with(['sourceLead', 'secteurActivite', 'ville', 'equipe', 'agents.personne'])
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
     * Contexte Lead : variables d'analyse en priorité, puis le reste.
     */
    private function formatLeadContext(object $entity): string
    {
        $arr = $entity->toArray();

        // Variables prioritaires pour l'analyse
        $priorityKeys = [
            'type', 'taille', 'interet', 'etat_lead',
            'budget_estimatif', 'budget_valide',
            'note_interne',
            'nombre_activite_planifie', 'nombre_activite_realise',
            'nombre_relance_planifie', 'nombre_relance_realise',
            'nombre_proposition_effectuee',
            'date_derniere_interaction',
        ];

        $priority = [];
        $reste = [];
        foreach ($arr as $key => $value) {
            if (in_array($key, $priorityKeys)) {
                $priority[$key] = $value;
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

        $section1 = "=== STATUT ET VARIABLES D'ANALYSE (prioritaires) ===\n"
            . $statutLine . "\n"
            . json_encode($priority, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        $section2 = "\n\n=== AUTRES DONNÉES ===\n"
            . json_encode($reste, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        return $section1 . $section2;
    }

    private function interpretLeadStatut(?string $etat): string
    {
        $interp = match ($etat) {
            'GAGNE'  => "État : GAGNÉ — Ce lead a déjà été converti avec succès. Adapte tes recommandations : suivi post-vente, conversion en client, opportunités créées. NE propose PAS d'actions pour le gagner.",
            'PERDU'  => "État : PERDU — Ce lead a été perdu. Adapte tes recommandations : analyse des raisons, leçons apprises. NE propose PAS d'actions pour le convertir.",
            'STANDBY'=> "État : EN ATTENTE — Le lead est en pause. Adapte tes recommandations au contexte.",
            'NOUVEAU','QUALIFIE','PROPOSITION' => "État : {$etat} — Lead en cours de conversion. Propose des actions pertinentes pour faire avancer l'affaire.",
            default  => 'État : ' . ($etat ?? 'non défini'),
        };
        return $interp;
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
        return "=== STATUT (IMPORTANT) ===\n" . $statutLine
            . "\n\n=== DONNÉES DÉTAILLÉES ===\n"
            . json_encode($arr, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    private function interpretOpportuniteStatut(?string $etape): string
    {
        return match ($etape) {
            'GAGNE' => "Étape : GAGNÉE — Opportunité conclue. Adapte tes recommandations : suivi client, facturation. NE propose PAS d'actions pour la gagner.",
            'PERDU' => "Étape : PERDUE — Opportunité perdue. Adapte tes recommandations : analyse, leçons. NE propose PAS d'actions pour la convertir.",
            default => 'Étape : ' . ($etape ?? 'non définie'),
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
            'lead'       => 'lead',
            'opportunite' => 'opportunité',
            'tiers'      => 'tiers (client / prospect / fournisseur)',
            default     => 'entité CRM',
        };

        return "Tu es un assistant CRM expert. Tu réponds aux questions de l'utilisateur sur un {$label}."
            . "\n\nRespecte STRICTEMENT le statut indiqué (GAGNÉ, PERDU, etc.) pour adapter tes recommandations."
            . "\n\nContexte du {$label} :\n\n{$context}"
            . "\n\nRéponds de manière concise, utile et professionnelle en français. Base-toi uniquement sur les données fournies.";
    }
}
