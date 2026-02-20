<?php

namespace Asnec\Crm\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Services\MistralAIService;
use App\Traits\AuthUserTrait;
use Asnec\Crm\App\Http\DTOs\LeadChatResponseDTO;
use Asnec\Crm\App\Http\Request\ChatLeadRequest;
use Asnec\Crm\App\Http\Request\StoreLeadRequest;
use Asnec\Crm\App\Http\Request\UpdateLeadRequest;
use Asnec\Crm\App\Services\LeadService;
use Asnec\Crm\App\Services\HistoriqueLeadService;
use Asnec\Crm\App\Models\Lead;
use Asnec\Crm\App\Models\Tiers;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class LeadController extends ApiResponse
{
    use AuthUserTrait;

    protected $leadService;
    protected $historiqueService;

    public function __construct(LeadService $leadService, HistoriqueLeadService $historiqueService)
    {
        $this->leadService = $leadService;
        $this->historiqueService = $historiqueService;
    }

    /**
     * Récupérer tous les leads
     */
    public function getAllLeads(): \Illuminate\Http\JsonResponse
    {
        try {
            $leads = $this->leadService->getAllLeads();
            return $this->sendSuccessResponse("Liste des leads", $leads);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer les leads avec pagination et filtres avancés
     */
    public function getLeadsFiltered(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only([
                'search',
                'source_leads_id',
                'secteur_activite_id',
                'type',
                'taille',
                'interet',
                'etat_lead',
                'score_min',
                'score_max',
                'budget_estimatif_min',
                'budget_estimatif_max',
                'budget_valide_min',
                'budget_valide_max',
                'date_start',
                'date_end',
                'sort_by',
                'sort_order'
            ]);

            $perPage = $request->input('per_page', 20);
            $leads = $this->leadService->getLeadsWithFilters($filters, $perPage);

            return $this->sendSuccessResponse("Liste des leads filtrés", $leads);
        } catch (Exception $e) {
            Log::error("LeadController::getLeadsFiltered - Erreur", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer un lead spécifique
     */
    public function getLead($id): \Illuminate\Http\JsonResponse
    {
        try {
            $lead = $this->leadService->getLead($id);
            
            // Convertir le lead en array avec toutes les relations
            // Laravel inclut automatiquement les relations chargées avec toArray()
            $leadArray = $lead->toArray();
            
            // S'assurer explicitement que les relations sont présentes
            // (même si elles devraient déjà être dans toArray())
            $leadArray['sourceLead'] = $lead->sourceLead ? $lead->sourceLead->toArray() : null;
            $leadArray['secteurActivite'] = $lead->secteurActivite ? $lead->secteurActivite->toArray() : null;
            $leadArray['equipe'] = $lead->equipe ? $lead->equipe->toArray() : null;
            $leadArray['ville'] = $lead->ville ? $lead->ville->toArray() : null;

            return $this->sendSuccessResponse("Lead trouvé", $leadArray);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Créer un nouveau lead
     */
    public function createLead(StoreLeadRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $lead = $this->leadService->createLead($request->validated());
            return $this->sendSuccessResponse("Lead créé avec succès", $lead, 201);
        } catch (Exception $e) {
            Log::error("LeadController::createLead - Erreur", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Mettre à jour un lead
     */
    public function updateLead($id, UpdateLeadRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            // Vérifier si le lead est perdu
            $lead = $this->leadService->getLead($id);
            if ($lead->etat_lead === 'PERDU') {
                return $this->sendErrorResponse(
                    new Exception("Impossible de modifier un lead perdu")
                );
            }

            $lead = $this->leadService->updateLead($request->validated(), $id);
            
            // Convertir le lead en array avec toutes les relations
            $leadArray = $lead->toArray();
            
            // S'assurer explicitement que les relations sont présentes
            $leadArray['sourceLead'] = $lead->sourceLead ? $lead->sourceLead->toArray() : null;
            $leadArray['secteurActivite'] = $lead->secteurActivite ? $lead->secteurActivite->toArray() : null;
            $leadArray['equipe'] = $lead->equipe ? $lead->equipe->toArray() : null;
            $leadArray['ville'] = $lead->ville ? $lead->ville->toArray() : null;

            return $this->sendSuccessResponse("Lead mis à jour avec succès", $leadArray, 200);
        } catch (Exception $e) {
            Log::error("LeadController::updateLead - Erreur", [
                'error' => $e->getMessage(),
                'id' => $id,
                'trace' => $e->getTraceAsString()
            ]);
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Supprimer un lead
     */
    public function deleteLead($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->leadService->deleteLead($id);
            return $this->sendSuccessResponse("Lead supprimé avec succès", null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Assigner des agents à un lead
     */
    public function assignAgents($id, Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            // Vérifier si le lead est perdu
            $lead = $this->leadService->getLead($id);
            if ($lead->etat_lead === 'PERDU') {
                return $this->sendErrorResponse(
                    new Exception("Impossible d'assigner des agents à un lead perdu")
                );
            }

            $request->validate([
                'agent_ids' => 'required|array',
                'agent_ids.*' => 'exists:agents,id',
            ]);

            $lead = $this->leadService->assignAgents($id, $request->agent_ids);
            return $this->sendSuccessResponse("Agents assignés avec succès", $lead, 200);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Synchroniser les agents d'un lead (remplace tous les agents existants)
     */
    public function syncAgents($id, Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            // Vérifier si le lead est perdu
            $lead = $this->leadService->getLead($id);
            if ($lead->etat_lead === 'PERDU') {
                return $this->sendErrorResponse(
                    new Exception("Impossible de modifier les agents d'un lead perdu")
                );
            }

            $request->validate([
                'agent_ids' => 'required|array',
                'agent_ids.*' => 'exists:agents,id',
            ]);

            $lead = $this->leadService->syncAgents($id, $request->agent_ids);
            return $this->sendSuccessResponse("Agents synchronisés avec succès", $lead, 200);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Retirer un agent d'un lead
     */
    public function removeAgent($leadId, $agentId): \Illuminate\Http\JsonResponse
    {
        try {
            // Vérifier si le lead est perdu
            $lead = $this->leadService->getLead($leadId);
            if ($lead->etat_lead === 'PERDU') {
                return $this->sendErrorResponse(
                    new Exception("Impossible de retirer un agent d'un lead perdu")
                );
            }

            $result = $this->leadService->removeAgent($leadId, $agentId);
            return $this->sendSuccessResponse($result['message'], null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer les agents d'un lead
     */
    public function getLeadAgents($id): \Illuminate\Http\JsonResponse
    {
        try {
            $agents = $this->leadService->getLeadAgents($id);
            return $this->sendSuccessResponse("Agents du lead", $agents);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer l'historique d'un lead
     */
    public function getHistorique($id): \Illuminate\Http\JsonResponse
    {
        try {
            $historique = $this->historiqueService->getHistoriqueByLead($id);
            return $this->sendSuccessResponse("Historique du lead", $historique);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Changer l'état d'un lead avec raison
     */
    public function changeEtat($id, Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $request->validate([
                'etat_lead' => 'required|in:NOUVEAU,QUALIFIE,PROPOSITION,GAGNE,PERDU,STANDBY',
                'raison' => 'nullable|string',
                'raison_perte_id' => 'nullable|exists:raison_perte,id',
                'raison_gagne_id' => 'nullable|exists:raison_gagne,id',
            ]);

            $lead = $this->leadService->getLead($id);
            $ancienEtat = $lead->etat_lead;

            // Préparer les données de mise à jour
            $updateData = [
                'etat_lead' => $request->etat_lead
            ];

            // Si l'état est PERDU et raison_perte_id est fourni, l'ajouter
            if ($request->etat_lead === 'PERDU' && $request->has('raison_perte_id')) {
                $updateData['raison_perte_id'] = $request->raison_perte_id;
                // Réinitialiser raison_gagne_id si présent
                $updateData['raison_gagne_id'] = null;
            }

            // Si l'état est GAGNE, créer/mettre à jour le tiers (indépendamment de raison_gagne_id)
            if ($request->etat_lead === 'GAGNE') {
                if ($request->filled('raison_gagne_id')) {
                    $updateData['raison_gagne_id'] = $request->raison_gagne_id;
                }
                $updateData['raison_perte_id'] = null;

                // Vérifier d'abord si un tiers est déjà lié au lead
                $tiers = null;
                if ($lead->tiers_id) {
                    $tiers = Tiers::find($lead->tiers_id);
                }
                // Sinon, rechercher par email / téléphone / raison sociale
                if (!$tiers && $lead->email) {
                    $tiers = Tiers::where('email', $lead->email)->first();
                }
                if (!$tiers && $lead->telephone) {
                    $tiers = Tiers::where('telephone', $lead->telephone)->first();
                }
                if (!$tiers && $lead->entreprise) {
                    $tiers = Tiers::where('raison_sociale', $lead->entreprise)->first();
                }
                if (!$tiers && $lead->nom_complet) {
                    $tiers = Tiers::where('raison_sociale', $lead->nom_complet)->first();
                }

                $raisonSociale = $lead->entreprise ?: $lead->nom_complet ?: ('Client ' . $lead->id);
                // Mapper le type du lead vers type_personne du tiers
                // 'Particulier' -> 'PHYSIQUE', 'Entreprise' ou 'Organisation' -> 'MORALE'
                $typePersonne = ($lead->type === 'Particulier') ? 'PHYSIQUE' : 'MORALE';
                $telephone = $lead->telephone ?: 'Non renseigné';
                $adresse = $lead->adresse ?? 'Adresse non renseignée';
                $codePostal = $lead->code_postal ?? '00000';
                $notes = "Créé automatiquement depuis le lead #{$lead->id}";
                if ($lead->note_interne) {
                    $notes .= PHP_EOL . $lead->note_interne;
                }

                if ($tiers) {
                    if (!$tiers->email && $lead->email) {
                        $tiers->email = $lead->email;
                    }
                    if (!$tiers->telephone && $lead->telephone) {
                        $tiers->telephone = $lead->telephone;
                    }
                    if (!$tiers->source_leads_id && $lead->source_leads_id) {
                        $tiers->source_leads_id = $lead->source_leads_id;
                    }
                    if (!$tiers->secteur_activite_id && $lead->secteur_activite_id) {
                        $tiers->secteur_activite_id = $lead->secteur_activite_id;
                    }
                    if (!$tiers->taille && $lead->taille) {
                        $tiers->taille = $lead->taille;
                    }
                    if (!$tiers->ville_id && $lead->ville_id) {
                        $tiers->ville_id = $lead->ville_id;
                    }
                    // Le type doit être 'CLIENT' ou 'FOURNISSEUR', pas 'Particulier' ou 'Entreprise'
                    if ($tiers->type !== 'CLIENT') {
                        $tiers->type = 'CLIENT';
                    }
                    if ($tiers->type_tiers !== 'CLIENT') {
                        $tiers->type_tiers = 'CLIENT';
                    }
                    // Mettre à jour type_personne
                    if ($tiers->type_personne !== $typePersonne) {
                        $tiers->type_personne = $typePersonne;
                    }
                    if (!$tiers->adresse) {
                        $tiers->adresse = $adresse;
                    }
                    if (!$tiers->code_postal) {
                        $tiers->code_postal = $codePostal;
                    }
                    $tiers->raison_sociale = $tiers->raison_sociale ?: $raisonSociale;
                    $tiers->notes = $tiers->notes ? trim($tiers->notes . PHP_EOL . $notes) : $notes;
                    $tiers->date_derniere_action = now();
                    $tiers->save();
                } else {
                    Tiers::create([
                        'raison_sociale' => $raisonSociale,
                        'type' => 'CLIENT', // Toujours CLIENT pour un lead gagné
                        'type_tiers' => 'CLIENT',
                        'type_personne' => $typePersonne, // PHYSIQUE ou MORALE selon le type du lead
                        'email' => $lead->email,
                        'telephone' => $telephone,
                        'adresse' => $adresse,
                        'code_postal' => $codePostal,
                        'ville_id' => $lead->ville_id,
                        'source_leads_id' => $lead->source_leads_id,
                        'secteur_activite_id' => $lead->secteur_activite_id,
                        'taille' => $lead->taille,
                        'notes' => $notes,
                        'actif' => true,
                        'date_premier_contact' => $lead->date_derniere_interaction ?? now(),
                        'date_derniere_action' => now(),
                    ]);
                }
            }

            // Mettre à jour l'état
            $lead = $this->leadService->updateLead($updateData, $id);

            // Créer l'historique avec la nouvelle structure
            $description = "État changé de {$ancienEtat} à {$request->etat_lead}";
            if ($request->raison) {
                $description .= " - Raison: {$request->raison}";
            }

            \Asnec\Crm\App\Models\HistoriqueLead::log(
                $id,
                'status_changed',
                $description,
                [
                    'old_status' => $ancienEtat,
                    'new_status' => $request->etat_lead,
                    'reason' => $request->raison
                ]
            );

            return $this->sendSuccessResponse("État du lead modifié avec succès", $lead);
        } catch (Exception $e) {
            Log::error("LeadController::changeEtat - Erreur", [
                'error' => $e->getMessage(),
                'id' => $id,
                'trace' => $e->getTraceAsString()
            ]);
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Chat avec l'IA sur l'analyse des leads CRM
     *
     * @param ChatLeadRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function chat(ChatLeadRequest $request)
    {
        try {
            $data = $request->validated();

            // Récupérer tous les leads avec toutes les relations
            $leads = Lead::with([
                'sourceLead',
                'secteurActivite',
                'agents.personne',
                'contacts',
                'historiques' => function($query) {
                    $query->orderBy('created_at', 'desc')->limit(10);
                },
                'relances' => function($query) {
                    $query->orderBy('date_prevue', 'desc')->limit(10);
                },
                'relances.objetRelance'
            ])
            ->get()
            ->toArray();

            if (empty($leads)) {
                return $this->sendErrorResponse(
                    new Exception("Aucun lead trouvé dans le système")
                );
            }

            // Initialiser le service Mistral AI
            $mistralService = new MistralAIService();

            // Formater le contexte des leads
            $context = $mistralService->formatLeadsContext($leads);

            // Obtenir l'historique de conversation si présent
            $conversationHistory = $data['conversation_history'] ?? [];

            // Construire les messages pour Mistral avec le prompt spécifique aux leads
            $messages = [
                [
                    'role' => 'system',
                    'content' => $mistralService->getLeadsSystemPrompt()
                ]
            ];

            // Ajouter l'historique de conversation si présent
            foreach ($conversationHistory as $historyItem) {
                $messages[] = [
                    'role' => $historyItem['role'] ?? 'user',
                    'content' => $historyItem['content'] ?? ''
                ];
            }

            // Ajouter le contexte des leads et la question actuelle
            $messages[] = [
                'role' => 'user',
                'content' => $context . "\n\n=== QUESTION ===\n" . $data['message']
            ];

            // Appeler l'API Mistral directement (sans passer par la méthode chat)
            $response = \Illuminate\Support\Facades\Http::withHeaders([
                'Authorization' => 'Bearer WVZSZOa3hZrjtSzGtTK8G47F7oSr6bcD',
                'Content-Type' => 'application/json',
            ])->timeout(30)->post('https://api.mistral.ai/v1/chat/completions', [
                'model' => 'mistral-large-latest',
                'messages' => $messages,
                'temperature' => 0.3,
                'max_tokens' => 1000,
            ]);

            if ($response->failed()) {
                Log::error('Mistral API Error for Leads', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                throw new \Exception('Erreur lors de la communication avec Mistral AI: ' . $response->body());
            }

            $responseData = $response->json();

            if (!isset($responseData['choices'][0]['message']['content'])) {
                throw new \Exception('Réponse invalide de Mistral AI');
            }

            $aiResponse = trim($responseData['choices'][0]['message']['content']);

            // Créer le DTO de réponse
            $responseDTO = LeadChatResponseDTO::fromData(
                $aiResponse,
                $leads
            );

            return $this->sendSuccessResponse(
                "Réponse de l'assistant IA CRM",
                $responseDTO->toArray()
            );

        } catch (Exception $e) {
            Log::error('LeadController::chat - Erreur', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->sendErrorResponse($e);
        }
    }
}

