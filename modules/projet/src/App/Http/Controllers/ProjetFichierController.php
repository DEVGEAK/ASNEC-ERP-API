<?php

namespace Asnec\Projet\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Projet\App\Models\Projet;
use Asnec\Projet\App\Models\ProjetFichier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProjetFichierController extends ApiResponse
{
    use AuthUserTrait;

    const ALLOWED_MIMES = [
        'application/pdf', 'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'image/jpeg', 'image/png', 'image/gif', 'image/webp',
        'text/plain', 'text/csv',
        'application/zip', 'application/x-rar-compressed',
    ];

    const MAX_SIZE = 10 * 1024 * 1024; // 10 Mo

    public function index(int $projetId): JsonResponse
    {
        try {
            $fichiers = ProjetFichier::where('projet_id', $projetId)->orderByDesc('created_at')->get();
            return $this->sendSuccessResponse('Fichiers du projet.', $fichiers, 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(Request $request, int $projetId): JsonResponse
    {
        try {
            if (!Projet::find($projetId)) {
                return $this->sendErrorResponse('Projet introuvable.', [], 404);
            }

            if (!$request->hasFile('fichier')) {
                return $this->sendErrorResponse('Aucun fichier fourni.', [], 422);
            }

            $file = $request->file('fichier');

            if ($file->getSize() > self::MAX_SIZE) {
                return $this->sendErrorResponse('Le fichier dépasse la limite de 10 Mo.', [], 422);
            }

            if (!in_array($file->getMimeType(), self::ALLOWED_MIMES)) {
                return $this->sendErrorResponse('Type de fichier non autorisé.', [], 422);
            }

            $nomOriginal = $file->getClientOriginalName();
            $nomStockage = Str::uuid() . '.' . $file->getClientOriginalExtension();
            $chemin      = $file->storeAs('projet/projets/' . $projetId, $nomStockage, 'public');

            $fichier = ProjetFichier::create([
                'projet_id'    => $projetId,
                'uploaded_by'  => $this->getAuthenticatedUserId(),
                'nom_original' => $nomOriginal,
                'nom_stockage' => $nomStockage,
                'chemin'       => $chemin,
                'mime_type'    => $file->getMimeType(),
                'taille'       => $file->getSize(),
            ]);

            return $this->sendSuccessResponse('Fichier uploadé.', $fichier, 201);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy(int $projetId, int $fichierId): JsonResponse
    {
        try {
            $fichier = ProjetFichier::where('projet_id', $projetId)->findOrFail($fichierId);
            Storage::disk('public')->delete($fichier->chemin);
            $fichier->delete();
            return $this->sendSuccessResponse('Fichier supprimé.', ['id' => $fichierId], 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
