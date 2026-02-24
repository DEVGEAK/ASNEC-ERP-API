<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AppNotificationController extends Controller
{
    /**
     * Liste des notifications de l'utilisateur connecté.
     * Filtres : ?lu=true|false  ?module=crm  ?per_page=20
     */
    public function index(Request $request): JsonResponse
    {
        $query = AppNotification::pourUser($request->user()->id)
            ->orderByDesc('created_at');

        if ($request->has('lu')) {
            $query->where('lu', filter_var($request->lu, FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->filled('module')) {
            $query->parModule($request->module);
        }

        if ($request->filled('type')) {
            $query->parType($request->type);
        }

        $perPage       = (int) ($request->per_page ?? 20);
        $notifications = $query->paginate(min($perPage, 100));

        return response()->json([
            'status' => true,
            'data'   => $notifications,
        ]);
    }

    /**
     * Compteur de notifications non lues.
     */
    public function count(Request $request): JsonResponse
    {
        $count = AppNotification::pourUser($request->user()->id)
            ->nonLues()
            ->count();

        return response()->json([
            'status' => true,
            'data'   => ['unread_count' => $count],
        ]);
    }

    /**
     * Marquer une notification comme lue.
     */
    public function marquerLu(Request $request, int $id): JsonResponse
    {
        $notification = AppNotification::pourUser($request->user()->id)
            ->findOrFail($id);

        $notification->marquerLu();

        return response()->json([
            'status' => true,
            'data'   => $notification->fresh(),
        ]);
    }

    /**
     * Marquer toutes les notifications comme lues.
     */
    public function marquerToutLu(Request $request): JsonResponse
    {
        $updated = AppNotification::pourUser($request->user()->id)
            ->nonLues()
            ->update(['lu' => true, 'lu_at' => now()]);

        return response()->json([
            'status' => true,
            'msg'    => "{$updated} notification(s) marquée(s) comme lue(s).",
        ]);
    }

    /**
     * Supprimer une notification.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $notification = AppNotification::pourUser($request->user()->id)
            ->findOrFail($id);

        $notification->delete();

        return response()->json([
            'status' => true,
            'msg'    => 'Notification supprimée.',
        ]);
    }

    /**
     * SSE — flux temps réel du compteur de notifications non lues.
     *
     * Le client se connecte avec le Bearer token passé en header via fetch() + ReadableStream.
     * Envoi d'un event toutes les 20 secondes.
     *
     * Format SSE :
     *   data: {"unread_count": 3, "latest": [...], "ts": "2026-02-24T07:00:00Z"}
     */
    public function stream(Request $request): StreamedResponse
    {
        $userId = $request->user()->id;

        return response()->stream(function () use ($userId) {

            // En-tête SSE initial
            echo ": connected\n\n";
            @ob_flush();
            @flush();

            $iteration = 0;

            while (true) {
                // Vérifier si le client a coupé la connexion
                if (connection_aborted()) {
                    break;
                }

                $count = AppNotification::where('user_id', $userId)
                    ->where('lu', false)
                    ->count();

                $latest = AppNotification::where('user_id', $userId)
                    ->where('lu', false)
                    ->latest()
                    ->take(5)
                    ->get(['id', 'module', 'type', 'titre', 'message', 'action_url', 'icon', 'icon_color', 'created_at']);

                $payload = json_encode([
                    'unread_count' => $count,
                    'latest'       => $latest,
                    'ts'           => now()->toISOString(),
                ]);

                echo "data: {$payload}\n\n";
                @ob_flush();
                @flush();

                $iteration++;

                // Pause de 20 secondes entre chaque envoi
                sleep(20);

                // Reconnexion forcée toutes les 5 minutes pour éviter les fuites mémoire
                if ($iteration >= 15) {
                    break;
                }
            }

        }, Response::HTTP_OK, [
            'Content-Type'      => 'text/event-stream',
            'Cache-Control'     => 'no-cache',
            'X-Accel-Buffering' => 'no',   // Désactive le buffering Nginx
            'Connection'        => 'keep-alive',
        ]);
    }
}
