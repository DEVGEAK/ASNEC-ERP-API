<?php

namespace Asnec\Messagerie\App\Http\Controllers;

use Asnec\Messagerie\App\Models\PushSubscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class PushSubscriptionController extends Controller
{
    /** POST /api/v1/push/subscribe — Enregistrer ou mettre à jour une subscription push */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'endpoint'   => 'required|string',
            'p256dh_key' => 'required|string',
            'auth_key'   => 'required|string',
        ]);

        PushSubscription::updateOrCreate(
            ['endpoint' => $request->endpoint],
            [
                'user_id'    => $request->user()->id,
                'p256dh_key' => $request->p256dh_key,
                'auth_key'   => $request->auth_key,
            ]
        );

        return response()->json(['message' => 'Subscription enregistrée'], 201);
    }

    /** DELETE /api/v1/push/subscribe — Supprimer la subscription push */
    public function destroy(Request $request): JsonResponse
    {
        $request->validate(['endpoint' => 'required|string']);

        PushSubscription::where('user_id', $request->user()->id)
            ->where('endpoint', $request->endpoint)
            ->delete();

        return response()->json(['message' => 'Subscription supprimée']);
    }
}
