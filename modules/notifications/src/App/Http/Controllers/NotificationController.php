<?php

namespace Asnec\Notifications\App\Http\Controllers;

use Asnec\Notifications\App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class NotificationController extends Controller
{
    public function __construct(
        protected NotificationService $service
    ) {}

    /**
     * GET /api/v1/notifications
     * Génère les rappels d'activités puis retourne la liste paginée.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $this->service->generateActiviteNotifications();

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

        $this->service->generateActiviteNotifications();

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
