<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class ApiResponse extends Controller
{
    /**
     * Vérifie si l'utilisateur a une permission spécifique.
     *
     * @param string $ability La permission à vérifier
     * @return JsonResponse|null
     */
    public function checkPermission(string $ability): JsonResponse|null
    {
        if (!Gate::allows($ability)) {
            return response()->json([
                "code" => "401",
                "msg" => ["Vous n'êtes pas autorisé à effectuer cette opération"]
            ], 401);
        }
        return null;
    }

    /**
     * Envoie une réponse de succès.
     * @return JsonResponse
     */
    public function sendSuccessResponse($message, $data = [], $status = 200): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            "status" => true,
            "msg" => $message,
            "data"  => $data
        ], $status);
    }

    /**
     * Envoie une réponse d'erreur.
     * @return JsonResponse
     */
    public function sendErrorResponse($message, $data = [], $status = 400): \Illuminate\Http\JsonResponse
    {
        // Si $message est une Exception, extraire le message
        if ($message instanceof \Exception) {
            $message = $message->getMessage();
        }
        
        return response()->json([
            "status" => false,
            "msg" => $message,
            "data"  => $data
        ], $status);
    }

    /**
     * Envoie une réponse d'exception.
     *
     * @param \Exception $e L'exception à retourner
     * @return JsonResponse
     */
    public function sendExceptionResponse(\Exception $e): \Illuminate\Http\JsonResponse
    {
        Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
        return response()->json([
            "status" => false,
            "msg" => "Une erreur s'est produite",
            "errors" => $e->getMessage()
        ], 500);
    }

    /**
     * Réponse en cas de permission refusée.
     *
     * @return JsonResponse
     */
    protected function permissionDeniedResponse(): JsonResponse
    {
        return response()->json([
            "code" => "401",
            "msg" => ["Vous n'êtes pas autorisé à effectuer cette opération"]
        ], 401);
    }

    /**
     * Cette ressource n'est pas disponible dans votre departement.
     *
     * @return JsonResponse
     */
    protected function departmentDeniedResponse(): JsonResponse
    {
        return response()->json([
            "code" => "403",
            "msg" => ["Cette ressource n'est pas disponible dans votre département"]
        ], 403);
    }
}
