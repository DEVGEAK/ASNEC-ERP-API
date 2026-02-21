<?php

namespace App\Services;

use App\Enums\AI\OpenAIModel;
use App\Enums\AI\OpenAITask;
use App\Exceptions\OpenAIException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Service d'intégration avec l'API OpenAI (GPT-3.5 / GPT-4o Mini / GPT-4o).
 *
 * Ce service centralise toutes les communications avec OpenAI et sélectionne
 * automatiquement le modèle GPT le plus adapté selon la tâche demandée :
 *
 *  ● Textes simples / emails     → GPT-3.5 Turbo  (rapide, économique)
 *  ● Analyses CRM / rapports     → GPT-4o Mini    (bon rapport qualité/prix)
 *  ● Comptabilité / images       → GPT-4o         (précision maximale + vision)
 *
 * ──────────────────────────────────────────────────────────────────────────────
 * Variables .env requises :
 *   OPENAI_API_KEY=sk-prod-...      ← clé de production
 *   OPENAI_API_KEY_DEV=sk-dev-...   ← clé de développement/staging
 * ──────────────────────────────────────────────────────────────────────────────
 *
 * Exemples d'utilisation :
 *
 *   $openai = app(OpenAIService::class);
 *
 *   // 1. Texte simple (email, reformulation)
 *   $reponse = $openai->chat(OpenAITask::SIMPLE_TEXT, 'Résume ce texte : ...');
 *
 *   // 2. Analyse comptable avec system prompt personnalisé
 *   $reponse = $openai->chat(OpenAITask::ACCOUNTING_ANALYSIS, $texte, $systemPrompt);
 *
 *   // 3. Analyse d'une facture scannée (base64 ou URL)
 *   $donnees = $openai->analyzeImage(OpenAITask::IMAGE_INVOICE, $base64, 'Extrais les données.');
 *
 *   // 4. Génération d'un email commercial
 *   $email = $openai->generateEmail($contexteClient, $instructions);
 */
class OpenAIService
{
    /** Endpoint de l'API OpenAI */
    private const API_URL = 'https://api.openai.com/v1/chat/completions';

    /** Timeout HTTP en secondes (GPT-4o avec images peut être lent) */
    private const HTTP_TIMEOUT = 60;

    /** Clé API résolue selon l'environnement (production ou développement) */
    private readonly string $apiKey;

    /**
     * Constructeur : sélectionne automatiquement la bonne clé API.
     *
     * En environnement 'production'  → OPENAI_API_KEY
     * En tout autre environnement   → OPENAI_API_KEY_DEV  (local, staging, test…)
     *
     * La distinction est faite via APP_ENV dans le .env.
     */
    public function __construct()
    {
        $this->apiKey = app()->environment('production')
            ? config('services.openai.api_key')
            : config('services.openai.api_key_dev');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // MÉTHODES PUBLIQUES
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Envoie un message texte à OpenAI et retourne la réponse sous forme de chaîne.
     *
     * Le modèle, les tokens max et la température sont déterminés automatiquement
     * par la tâche passée en paramètre — aucune configuration manuelle nécessaire.
     *
     * @param OpenAITask $task         Type de tâche (détermine modèle + tokens + température)
     * @param string     $userMessage  Question ou texte à traiter
     * @param string     $systemPrompt Instructions système (rôle de l'IA, contraintes, format)
     * @param array      $history      Historique de conversation [['role' => '...', 'content' => '...']]
     * @param int|null   $maxTokens    Override max_output_tokens (optionnel, ex: 500-1000)
     *
     * @return string Réponse textuelle d'OpenAI
     *
     * @throws OpenAIException Si la tâche est une tâche image ou si l'API échoue
     */
    public function chat(
        OpenAITask $task,
        string $userMessage,
        string $systemPrompt = '',
        array $history = [],
        ?int $maxTokens = null
    ): string {
        // Empêcher l'appel d'une tâche image via chat() — utiliser analyzeImage()
        if ($task->requiresVision()) {
            throw new OpenAIException(
                "La tâche [{$task->label()}] nécessite analyzeImage(), pas chat(). "
                . "Les tâches IMAGE_INVOICE et IMAGE_DOCUMENT utilisent la vision multimodale.",
                $task
            );
        }

        $config = $task->config();
        if ($maxTokens !== null && $maxTokens >= 1 && $maxTokens <= 4096) {
            $config['max_output_tokens'] = $maxTokens;
        }
        $messages = $this->buildMessages($systemPrompt, $history, $userMessage);

        Log::info('OpenAI chat — début', [
            'task'              => $task->label(),
            'model'             => $config['model']->label(),
            'max_output_tokens' => $config['max_output_tokens'],
            'temperature'       => $config['temperature'],
            'history_count'     => count($history),
        ]);

        $responseData = $this->callApi($task, $config, $messages);

        return trim($responseData['choices'][0]['message']['content'] ?? '');
    }

    /**
     * Analyse une image (facture, document scanné…) et retourne un tableau structuré.
     *
     * L'image peut être fournie sous deux formes :
     *   - URL publique HTTPS  : 'https://example.com/facture.jpg'
     *   - Chaîne base64 brute : sans préfixe data:image (le service l'ajoute automatiquement)
     *
     * La réponse d'OpenAI est attendue en JSON — le service tente de la parser automatiquement.
     * Si le parsing échoue, la réponse brute est retournée dans ['raw' => '...'].
     *
     * @param OpenAITask $task       Doit être IMAGE_INVOICE ou IMAGE_DOCUMENT
     * @param string     $imageInput URL publique HTTPS ou chaîne base64 de l'image
     * @param string     $prompt     Instructions précises sur ce qu'il faut extraire
     * @param string     $mimeType   Type MIME pour le base64 ('image/jpeg', 'image/png', 'image/pdf'…)
     *
     * @return array Données extraites (parsé depuis JSON) ou ['raw' => 'réponse brute']
     *
     * @throws OpenAIException Si la tâche ne supporte pas la vision ou si l'API échoue
     */
    public function analyzeImage(
        OpenAITask $task,
        string $imageInput,
        string $prompt,
        string $mimeType = 'image/jpeg'
    ): array {
        // Seules les tâches image peuvent utiliser cette méthode
        if (! $task->requiresVision()) {
            throw new OpenAIException(
                "La tâche [{$task->label()}] ne supporte pas l'analyse d'images. "
                . "Utilisez OpenAITask::IMAGE_INVOICE ou IMAGE_DOCUMENT.",
                $task
            );
        }

        $config       = $task->config();
        $imageContent = $this->buildImageContent($imageInput, $mimeType);

        // Message utilisateur : image + instructions textuelles
        $messages = [
            [
                'role'    => 'user',
                'content' => [
                    $imageContent,
                    ['type' => 'text', 'text' => $prompt],
                ],
            ],
        ];

        Log::info('OpenAI analyzeImage — début', [
            'task'   => $task->label(),
            'model'  => $config['model']->label(),
            'format' => str_starts_with($imageInput, 'http') ? 'URL' : 'base64',
        ]);

        $responseData = $this->callApi($task, $config, $messages);
        $content      = trim($responseData['choices'][0]['message']['content'] ?? '');

        // Parser automatiquement le JSON retourné par OpenAI
        return $this->parseJsonResponse($content);
    }

    /**
     * Génère un email commercial complet (objet + corps) depuis un contexte et des instructions.
     *
     * Utilise GPT-3.5 Turbo avec une temperature adaptée à la rédaction créative.
     * Retourne le texte formaté prêt à l'envoi via Brevo ou tout autre mailer.
     *
     * Format de réponse garanti :
     *   OBJET: [objet de l'email]
     *
     *   [Corps de l'email]
     *
     * @param string $context      Contexte métier (nom du client, historique, opportunité en cours…)
     * @param string $instructions Consignes spécifiques (ton, longueur, objectif, langue…)
     *
     * @return string Email généré avec objet et corps
     *
     * @throws OpenAIException Si l'API échoue
     */
    public function generateEmail(string $context, string $instructions): string
    {
        $systemPrompt = "Tu es un assistant commercial expert en rédaction d'emails professionnels en français. "
            . "Tu rédiges des emails clairs, personnalisés et efficaces.\n\n"
            . "Format de réponse OBLIGATOIRE (respecter exactement) :\n"
            . "OBJET: [objet de l'email]\n\n"
            . "[Corps de l'email]\n\n"
            . "Règles : ne fournis AUCUN commentaire, AUCUN markdown, AUCUN texte hors du format demandé.";

        $userMessage = "CONTEXTE CLIENT :\n{$context}\n\nINSTRUCTIONS DE RÉDACTION :\n{$instructions}";

        return $this->chat(OpenAITask::EMAIL_GENERATION, $userMessage, $systemPrompt);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // MÉTHODES PRIVÉES
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Construit le tableau de messages pour l'API OpenAI.
     *
     * Ordre : [system prompt] → [historique] → [message utilisateur courant]
     *
     * @param string $systemPrompt Instruction système (peut être vide)
     * @param array  $history      Historique de conversation
     * @param string $userMessage  Message courant de l'utilisateur
     *
     * @return array
     */
    private function buildMessages(string $systemPrompt, array $history, string $userMessage): array
    {
        $messages = [];

        // 1. Prompt système (si fourni)
        if (! empty(trim($systemPrompt))) {
            $messages[] = [
                'role'    => 'system',
                'content' => $systemPrompt,
            ];
        }

        // 2. Historique de la conversation (messages précédents)
        foreach ($history as $entry) {
            if (! empty($entry['role']) && ! empty($entry['content'])) {
                $messages[] = [
                    'role'    => $entry['role'],    // 'user' ou 'assistant'
                    'content' => $entry['content'],
                ];
            }
        }

        // 3. Message courant de l'utilisateur
        $messages[] = [
            'role'    => 'user',
            'content' => $userMessage,
        ];

        return $messages;
    }

    /**
     * Construit le bloc de contenu image pour l'API (format URL ou base64).
     *
     * OpenAI accepte deux formats :
     *   - URL publique HTTPS → { type: 'image_url', image_url: { url: '...' } }
     *   - Base64 data URI    → { type: 'image_url', image_url: { url: 'data:image/...' } }
     *
     * Le niveau de détail est fixé à 'high' pour maximiser la précision d'extraction.
     *
     * @param string $imageInput URL publique ou chaîne base64 brute
     * @param string $mimeType   Type MIME (image/jpeg, image/png, image/webp…)
     *
     * @return array Bloc image formaté pour l'API
     */
    private function buildImageContent(string $imageInput, string $mimeType): array
    {
        // URL publique : transmise telle quelle
        if (str_starts_with($imageInput, 'http://') || str_starts_with($imageInput, 'https://')) {
            return [
                'type'      => 'image_url',
                'image_url' => [
                    'url'    => $imageInput,
                    'detail' => 'high',     // Haute résolution pour l'extraction de données
                ],
            ];
        }

        // Base64 : ajouter le préfixe data URI si absent
        $dataUri = str_starts_with($imageInput, 'data:')
            ? $imageInput
            : "data:{$mimeType};base64,{$imageInput}";

        return [
            'type'      => 'image_url',
            'image_url' => [
                'url'    => $dataUri,
                'detail' => 'high',
            ],
        ];
    }

    /**
     * Exécute l'appel HTTP vers l'API OpenAI et retourne le corps JSON de la réponse.
     *
     * Gère :
     *   - Les erreurs HTTP (401, 429, 500…) → OpenAIException avec détails
     *   - Les réponses invalides (body vide, structure inattendue)
     *   - Le logging des tokens consommés (pour suivi des coûts)
     *   - Les exceptions réseau (timeout, connexion refusée…)
     *
     * @param OpenAITask $task     Pour les logs et les messages d'erreur
     * @param array      $config   Résultat de OpenAITask::config()
     * @param array      $messages Tableau de messages formatés
     *
     * @return array Corps JSON de la réponse OpenAI
     *
     * @throws OpenAIException
     */
    private function callApi(OpenAITask $task, array $config, array $messages): array
    {
        /** @var OpenAIModel $model */
        $model = $config['model'];

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type'  => 'application/json',
            ])
            ->timeout(self::HTTP_TIMEOUT)
            ->post(self::API_URL, [
                'model'       => $model->value,
                'messages'    => $messages,
                'max_tokens'  => $config['max_output_tokens'],
                'temperature' => $config['temperature'],
            ]);

            // ── Gestion des erreurs HTTP ──────────────────────────────────────
            if ($response->failed()) {
                Log::error('OpenAI API — erreur HTTP', [
                    'task'   => $task->label(),
                    'model'  => $model->label(),
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);

                // Message d'erreur adapté selon le code HTTP
                $detail = match ($response->status()) {
                    401, 403 => "Clé API invalide ou non autorisée. Vérifier OPENAI_API_KEY dans le .env.",
                    429      => "Quota ou rate limit dépassé. Réessayer dans quelques secondes.",
                    500, 503 => "Erreur interne du serveur OpenAI. Réessayer ultérieurement.",
                    default  => $response->body(),
                };

                throw new OpenAIException(
                    "OpenAI [{$response->status()}] — {$task->label()} : {$detail}",
                    $task,
                    $response->status(),
                    $response->body()
                );
            }

            $data = $response->json();

            // ── Validation de la structure de réponse ─────────────────────────
            if (empty($data['choices'][0]['message']['content'])) {
                throw new OpenAIException(
                    "Réponse OpenAI vide ou invalide pour la tâche [{$task->label()}].",
                    $task,
                    $response->status(),
                    $response->body()
                );
            }

            // ── Log des tokens consommés (suivi des coûts) ────────────────────
            if (isset($data['usage'])) {
                Log::info('OpenAI usage — tokens', [
                    'task'              => $task->label(),
                    'model'             => $model->label(),
                    'prompt_tokens'     => $data['usage']['prompt_tokens'] ?? 0,
                    'completion_tokens' => $data['usage']['completion_tokens'] ?? 0,
                    'total_tokens'      => $data['usage']['total_tokens'] ?? 0,
                ]);
            }

            return $data;

        } catch (OpenAIException $e) {
            // Remonter sans encapsuler une OpenAIException dans une autre
            throw $e;

        } catch (\Exception $e) {
            // Erreur réseau, timeout, JSON malformé…
            Log::error('OpenAIService — erreur inattendue', [
                'task'    => $task->label(),
                'message' => $e->getMessage(),
            ]);

            throw new OpenAIException(
                "Erreur inattendue lors de l'appel OpenAI ({$task->label()}) : {$e->getMessage()}",
                $task,
                0,
                '',
                $e
            );
        }
    }

    /**
     * Tente de parser une réponse textuelle comme JSON structuré.
     *
     * Stratégie en 3 passes :
     *   1. JSON direct (réponse déjà propre)
     *   2. Extraction depuis un bloc ```json ... ``` (markdown)
     *   3. Extraction du premier objet/tableau { } ou [ ] dans le texte
     *
     * Si aucune passe ne réussit, retourne ['raw' => $content] pour ne pas
     * bloquer le traitement — l'appelant peut décider quoi faire avec le brut.
     *
     * @param string $content Contenu brut retourné par OpenAI
     *
     * @return array Tableau parsé ou ['raw' => 'réponse brute']
     */
    private function parseJsonResponse(string $content): array
    {
        // Passe 1 : JSON direct
        $decoded = json_decode($content, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        // Passe 2 : bloc ```json ... ``` (OpenAI entoure parfois le JSON de markdown)
        if (preg_match('/```json\s*([\s\S]*?)\s*```/i', $content, $matches)) {
            $decoded = json_decode($matches[1], true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
        }

        // Passe 3 : premier objet { } ou tableau [ ] dans la réponse
        if (preg_match('/(\{[\s\S]*\}|\[[\s\S]*\])/u', $content, $matches)) {
            $decoded = json_decode($matches[1], true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
        }

        // Aucune passe réussie : retourner la réponse brute
        Log::warning('OpenAI analyzeImage — réponse non parsable en JSON', [
            'raw_preview' => mb_substr($content, 0, 200),
        ]);

        return ['raw' => $content];
    }
}
