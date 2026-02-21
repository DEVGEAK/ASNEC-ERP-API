<?php

namespace App\Exceptions;

use App\Enums\AI\OpenAITask;
use RuntimeException;

/**
 * Exception dédiée aux erreurs du service OpenAI.
 *
 * Permet de distinguer les erreurs OpenAI des autres exceptions applicatives
 * et d'accéder aux détails de la requête ayant échoué (tâche, code HTTP, corps).
 *
 * Utilisation dans un contrôleur :
 *
 *   try {
 *       $result = $openai->chat(OpenAITask::SIMPLE_TEXT, $message);
 *   } catch (OpenAIException $e) {
 *       // Erreur spécifique OpenAI : log + réponse utilisateur adaptée
 *       Log::error('OpenAI échec', ['task' => $e->getTask()->label()]);
 *       return response()->json(['error' => 'Service IA indisponible'], 503);
 *   }
 */
class OpenAIException extends RuntimeException
{
    /**
     * @param string          $message    Message d'erreur lisible en français
     * @param OpenAITask      $task       Tâche qui a provoqué l'erreur
     * @param int             $httpStatus Code HTTP retourné par l'API (0 si pas de réponse réseau)
     * @param string          $apiBody    Corps brut de la réponse API (pour le debug)
     * @param \Throwable|null $previous   Exception précédente (pour le chaînage)
     */
    public function __construct(
        string $message,
        private readonly OpenAITask $task,
        private readonly int $httpStatus = 0,
        private readonly string $apiBody = '',
        \Throwable $previous = null
    ) {
        parent::__construct($message, $httpStatus, $previous);
    }

    /**
     * Retourne la tâche OpenAI qui a provoqué l'erreur.
     * Utile pour adapter le message utilisateur selon le contexte.
     */
    public function getTask(): OpenAITask
    {
        return $this->task;
    }

    /**
     * Retourne le code HTTP de la réponse OpenAI.
     * Exemples : 401 (clé invalide), 429 (rate limit), 500 (erreur serveur).
     * Retourne 0 si l'erreur est survenue avant la réponse réseau.
     */
    public function getHttpStatus(): int
    {
        return $this->httpStatus;
    }

    /**
     * Retourne le corps brut de la réponse OpenAI pour le debug.
     * Peut contenir le message d'erreur détaillé de l'API.
     */
    public function getApiBody(): string
    {
        return $this->apiBody;
    }

    /**
     * Indique si l'erreur est due à un quota/rate limit dépassé (HTTP 429).
     */
    public function isRateLimited(): bool
    {
        return $this->httpStatus === 429;
    }

    /**
     * Indique si l'erreur est due à une clé API invalide ou non autorisée (HTTP 401/403).
     */
    public function isAuthError(): bool
    {
        return in_array($this->httpStatus, [401, 403]);
    }
}
