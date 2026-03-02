<?php

namespace Asnec\Messagerie\App\Http\Controllers;

use Asnec\Messagerie\App\Services\MessageService;
use Asnec\Messagerie\Events\UtilisateurFrappe;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class MessageController extends Controller
{
    public function __construct(protected MessageService $service) {}

    /** GET /api/v1/messages — Boîte de réception */
    public function index(Request $request): JsonResponse
    {
        $data = $this->service->getBoiteReception(
            $request->user()->id,
            (int) $request->get('per_page', 20)
        );

        return response()->json(['data' => $data]);
    }

    /** GET /api/v1/messages/envoi — Boîte d'envoi */
    public function envoi(Request $request): JsonResponse
    {
        $data = $this->service->getBoiteEnvoi(
            $request->user()->id,
            (int) $request->get('per_page', 20)
        );

        return response()->json(['data' => $data]);
    }

    /** GET /api/v1/messages/count — Nombre de messages non lus */
    public function count(Request $request): JsonResponse
    {
        return response()->json([
            'data' => ['unread_count' => $this->service->getUnreadCount($request->user()->id)],
        ]);
    }

    /** GET /api/v1/messages/{id} — Détail d'un message */
    public function show(Request $request, int $id): JsonResponse
    {
        $message = $this->service->getMessage($id, $request->user()->id);

        if (!$message) {
            return response()->json(['message' => 'Message introuvable'], 404);
        }

        $this->service->markAsRead($id, $request->user()->id);

        return response()->json(['data' => $message]);
    }

    /** POST /api/v1/messages — Envoyer un message */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'sujet'                    => 'required|string|max:255',
            'corps'                    => 'required|string',
            'priorite'                 => 'in:haute,normale,faible',
            'destinataires'            => 'required|array|min:1',
            'destinataires.*.user_id'  => 'required|integer|exists:users,id',
            'destinataires.*.type'     => 'in:a,cc',
        ]);

        $message = $this->service->sendMessage($request->user()->id, $request->all());

        return response()->json(['data' => $message], 201);
    }

    /** PUT /api/v1/messages/lu-tout — Tout marquer comme lu */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $this->service->markAllAsRead($request->user()->id);

        return response()->json(['message' => 'Tous les messages marqués comme lus']);
    }

    /** PUT /api/v1/messages/{id}/lu — Marquer un message comme lu */
    public function markAsRead(Request $request, int $id): JsonResponse
    {
        $this->service->markAsRead($id, $request->user()->id);

        return response()->json(['message' => 'Message marqué comme lu']);
    }

    /** PUT /api/v1/messages/{id}/favori — Basculer le favori */
    public function toggleFavori(Request $request, int $id): JsonResponse
    {
        $favori = $this->service->toggleFavori($id, $request->user()->id);

        return response()->json(['data' => ['favori' => $favori]]);
    }

    /** POST /api/v1/messages/{id}/reponses — Répondre à un message */
    public function reply(Request $request, int $id): JsonResponse
    {
        $request->validate(['corps' => 'required|string']);

        $reponse = $this->service->reply($id, $request->user()->id, $request->corps);

        return response()->json([
            'data' => $reponse->load('expediteur.agent.personne'),
        ], 201);
    }

    /** DELETE /api/v1/messages/{id} — Archiver un message */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->service->archiver($id, $request->user()->id);

        return response()->json(['message' => 'Message archivé']);
    }

    /** POST /api/v1/messages/{id}/frappe — Indicateur de frappe (éphémère) */
    public function frappe(Request $request, int $id): JsonResponse
    {
        $user     = $request->user();
        $personne = $user->agent?->personne;
        $nom      = $personne
            ? trim(($personne->prenom ?? '') . ' ' . ($personne->nom ?? ''))
            : $user->username;

        broadcast(new UtilisateurFrappe($id, $user->id, $nom));

        return response()->json(['ok' => true]);
    }
}
