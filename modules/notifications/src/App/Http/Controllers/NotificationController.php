<?php

namespace Asnec\Notifications\App\Http\Controllers;

use Asnec\Notifications\App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NotificationController extends Controller
{
    public function __construct(
        protected NotificationService $service
    ) {}

    /**
     * GET /api/v1/notifications/stream
     * SSE — envoie le compteur non-lu + les 5 dernières notifs toutes les 15s.
     * Ferme la connexion après 5 minutes (le frontend reconnecte automatiquement).
     */
    public function stream(Request $request): StreamedResponse
    {
        $userId = $request->user()->id;

        return response()->stream(function () use ($userId) {
            $end = time() + 300; // 5 minutes max

            while (time() < $end) {
                if (connection_aborted()) break;

                $count  = $this->service->getUnreadCount($userId);
                $latest = $this->service->getLatestForUser($userId, 5);

                $payload = json_encode([
                    'unread_count' => $count,
                    'latest'       => $latest,
                ]);

                echo "data: {$payload}\n\n";

                if (ob_get_level() > 0) ob_flush();
                flush();

                sleep(15);
            }
        }, 200, [
            'Content-Type'  => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /**
     * GET /api/v1/notifications
     * Génère les rappels d'activités puis retourne la liste paginée.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $this->service->generateDailyNotifications();

        $lu      = $request->has('lu') ? filter_var($request->get('lu'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) : null;
        $perPage = max(1, (int) $request->get('per_page', 20));

        $notifications = $this->service->getForUser($userId, $lu, $perPage);

        return response()->json(['data' => $notifications]);
    }

    /**
     * GET /api/v1/notifications/count
     * Génère les rappels d'activités puis retourne le compteur non lu.
     */
    public function count(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $this->service->generateDailyNotifications();

        return response()->json([
            'data' => ['unread_count' => $this->service->getUnreadCount($userId)],
        ]);
    }

    /**
     * PUT /api/v1/notifications/{id}/lu
     */
    public function markAsRead(Request $request, int $id): JsonResponse
    {
        $this->service->markAsRead($id, $request->user()->id);

        return response()->json(['message' => 'Notification marquée comme lue']);
    }

    /**
     * PUT /api/v1/notifications/lu-tout
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $this->service->markAllAsRead($request->user()->id);

        return response()->json(['message' => 'Toutes les notifications marquées comme lues']);
    }

    /**
     * DELETE /api/v1/notifications/{id}
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->service->delete($id, $request->user()->id);

        return response()->json(['message' => 'Notification supprimée']);
    }
}
