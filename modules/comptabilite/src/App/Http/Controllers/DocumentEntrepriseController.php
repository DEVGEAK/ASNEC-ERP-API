<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Asnec\Comptabilite\App\Models\DocumentEntreprise;
use Illuminate\Support\Str;

class DocumentEntrepriseController extends Controller
{
    public function index(Request $request)
    {
        $entrepriseId = $request->query('entreprise_id');

        $query = DocumentEntreprise::query();

        if ($entrepriseId) {
            $query->where('entreprise_id', $entrepriseId);
        }

        $documents = $query->orderBy('created_at', 'desc')->get();

        return response()->json([
            'status' => true,
            'data' => $documents
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:10240', // 10MB max
            'entreprise_id' => 'required|exists:entreprises,id',
            'type_document' => 'nullable|string|max:50',
            'description' => 'nullable|string',
            'date_document' => 'nullable|date',
            'date_expiration' => 'nullable|date|after:date_document',
        ]);

        try {
            $file = $request->file('file');
            $entrepriseId = $request->input('entreprise_id');

            // Générer un nom de fichier unique
            $originalName = $file->getClientOriginalName();
            $extension = $file->getClientOriginalExtension();
            $nameWithoutExtension = pathinfo($originalName, PATHINFO_FILENAME);
            $uniqueName = Str::slug($nameWithoutExtension) . '-' . time() . '.' . $extension;

            // Stocker le fichier
            $path = $file->storeAs('documents/entreprises/' . $entrepriseId, $uniqueName, 'public');

            // Créer l'enregistrement en base de données
            $document = DocumentEntreprise::create([
                'entreprise_id' => $entrepriseId,
                'type_document' => $request->input('type_document', 'AUTRE'),
                'nom_fichier' => $originalName,
                'chemin_fichier' => Storage::url($path),
                'extension' => $extension,
                'taille' => $file->getSize(),
                'description' => $request->input('description'),
                'date_document' => $request->input('date_document'),
                'date_expiration' => $request->input('date_expiration'),
            ]);

            return response()->json([
                'status' => true,
                'msg' => 'Document téléchargé avec succès',
                'data' => $document
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors du téléchargement du document',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function show($id)
    {
        $document = DocumentEntreprise::find($id);

        if (!$document) {
            return response()->json([
                'status' => false,
                'msg' => 'Document non trouvé'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => $document
        ]);
    }

    public function update(Request $request, $id)
    {
        $document = DocumentEntreprise::find($id);

        if (!$document) {
            return response()->json([
                'status' => false,
                'msg' => 'Document non trouvé'
            ], 404);
        }

        $request->validate([
            'type_document' => 'nullable|string|max:50',
            'description' => 'nullable|string',
            'date_document' => 'nullable|date',
            'date_expiration' => 'nullable|date|after:date_document',
        ]);

        $document->update($request->only([
            'type_document',
            'description',
            'date_document',
            'date_expiration'
        ]));

        return response()->json([
            'status' => true,
            'msg' => 'Document mis à jour avec succès',
            'data' => $document
        ]);
    }

    public function destroy($id)
    {
        $document = DocumentEntreprise::find($id);

        if (!$document) {
            return response()->json([
                'status' => false,
                'msg' => 'Document non trouvé'
            ], 404);
        }

        try {
            // Supprimer le fichier physique
            $path = str_replace('/storage/', '', $document->chemin_fichier);
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }

            // Supprimer l'enregistrement
            $document->delete();

            return response()->json([
                'status' => true,
                'msg' => 'Document supprimé avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la suppression du document',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function download($id)
    {
        $document = DocumentEntreprise::find($id);

        if (!$document) {
            return response()->json([
                'status' => false,
                'msg' => 'Document non trouvé'
            ], 404);
        }

        $path = str_replace('/storage/', '', $document->chemin_fichier);

        if (!Storage::disk('public')->exists($path)) {
            return response()->json([
                'status' => false,
                'msg' => 'Fichier non trouvé sur le serveur'
            ], 404);
        }

        return Storage::disk('public')->download($path, $document->nom_fichier);
    }
}
