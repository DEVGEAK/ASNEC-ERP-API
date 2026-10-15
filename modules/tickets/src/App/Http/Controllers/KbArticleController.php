<?php

namespace Asnec\Tickets\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Tickets\App\Models\KbArticle;
use Asnec\Tickets\App\Models\KbCategorie;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KbArticleController extends ApiResponse
{
    use AuthUserTrait;

    // GET /tickets/kb/categories
    public function indexCategories(): JsonResponse
    {
        try {
            $categories = KbCategorie::withCount('articles')->orderBy('nom')->get();
            return $this->sendSuccessResponse('Catégories KB', $categories);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    // POST /tickets/kb/categories
    public function storeCategorie(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nom'     => 'required|string|max:60|unique:ticket_kb_categories,nom',
            'couleur' => 'sometimes|string|max:20',
        ]);

        try {
            $cat = KbCategorie::create($data);
            return $this->sendSuccessResponse('Catégorie créée', $cat);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    // PATCH /tickets/kb/categories/{id}
    public function updateCategorie(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'nom'     => 'sometimes|string|max:60|unique:ticket_kb_categories,nom,' . $id,
            'couleur' => 'sometimes|string|max:20',
        ]);

        try {
            $cat = KbCategorie::findOrFail($id);
            $cat->update($data);
            return $this->sendSuccessResponse('Catégorie mise à jour', $cat->fresh());
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    // DELETE /tickets/kb/categories/{id}
    public function destroyCategorie(int $id): JsonResponse
    {
        try {
            KbCategorie::findOrFail($id)->delete();
            return $this->sendSuccessResponse('Catégorie supprimée');
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    // GET /tickets/kb/articles
    public function index(Request $request): JsonResponse
    {
        try {
            $q = $request->query('q');
            $categorieId = $request->query('categorie_id');
            $statut = $request->query('statut');

            $query = KbArticle::with(['categorie', 'auteur'])
                ->when($q, fn($qb) => $qb->where('titre', 'like', "%{$q}%"))
                ->when($categorieId, fn($qb) => $qb->where('categorie_id', $categorieId))
                ->when($statut, fn($qb) => $qb->where('statut', $statut))
                ->orderByDesc('updated_at');

            $articles = $query->get()->map(fn($a) => [
                'id'         => $a->id,
                'titre'      => $a->titre,
                'contenu'    => $a->contenu,
                'statut'     => $a->statut,
                'vues'       => $a->vues,
                'utilite'    => $a->utilite,
                'updated_at' => $a->updated_at,
                'categorie'  => $a->categorie ? ['id' => $a->categorie->id, 'nom' => $a->categorie->nom, 'couleur' => $a->categorie->couleur] : null,
                'auteur'     => ['id' => $a->auteur->id, 'username' => $a->auteur->username],
            ]);

            return $this->sendSuccessResponse('Articles KB', $articles);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    // GET /tickets/kb/articles/{id}
    public function show(int $id): JsonResponse
    {
        try {
            $article = KbArticle::with(['categorie', 'auteur'])->findOrFail($id);
            return $this->sendSuccessResponse('Article KB', [
                'id'         => $article->id,
                'titre'      => $article->titre,
                'contenu'    => $article->contenu,
                'statut'     => $article->statut,
                'vues'       => $article->vues,
                'utilite'    => $article->utilite,
                'updated_at' => $article->updated_at,
                'categorie'  => $article->categorie ? ['id' => $article->categorie->id, 'nom' => $article->categorie->nom, 'couleur' => $article->categorie->couleur] : null,
                'auteur'     => ['id' => $article->auteur->id, 'username' => $article->auteur->username],
            ]);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    // POST /tickets/kb/articles
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'titre'       => 'required|string|max:255',
            'contenu'     => 'nullable|string',
            'categorie_id'=> 'nullable|exists:ticket_kb_categories,id',
            'statut'      => 'in:brouillon,publie',
        ]);

        try {
            $data['auteur_id'] = $this->getAuthenticatedUserId();
            $data['statut']    = $data['statut'] ?? 'brouillon';
            $article = KbArticle::create($data);
            $article->load(['categorie', 'auteur']);
            return $this->sendSuccessResponse('Article créé', $article);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    // PATCH /tickets/kb/articles/{id}
    public function update(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'titre'        => 'sometimes|string|max:255',
            'contenu'      => 'sometimes|nullable|string',
            'categorie_id' => 'sometimes|nullable|exists:ticket_kb_categories,id',
            'statut'       => 'sometimes|in:brouillon,publie',
        ]);

        try {
            $article = KbArticle::findOrFail($id);
            $article->update($data);
            $article->load(['categorie', 'auteur']);
            return $this->sendSuccessResponse('Article mis à jour', $article);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    // DELETE /tickets/kb/articles/{id}
    public function destroy(int $id): JsonResponse
    {
        try {
            KbArticle::findOrFail($id)->delete();
            return $this->sendSuccessResponse('Article supprimé');
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
