<?php

namespace Asnec\Budgetaire\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Budgetaire\App\Models\Article;
use Asnec\Budgetaire\App\Models\Chapitre;
use Illuminate\Http\Request;
use Exception;

class ArticleController extends ApiResponse
{
    public function index()
    {
        try {
            $articles = Article::with('chapitre')->get();
            return $this->sendSuccessResponse("Liste des articles récupérée avec succès", $articles);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function create()
    {
        $chapitres = Chapitre::all();
        return view('budgetaire::articles.create', compact('chapitres'));
    }

    public function store(Request $request)
    {
        try {
            $request->validate([
                'code' => 'required|string|unique:articles',
                'titre' => 'required|string|unique:articles',
                'chapitre_id' => 'required|exists:chapitres,id'
            ]);

            $article = Article::create($request->all());
            return $this->sendSuccessResponse("Article créé avec succès", $article);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show(Article $article)
    {
        try {
            $article->load('chapitre');
            return $this->sendSuccessResponse("Article récupéré avec succès", $article);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function edit(Article $article)
    {
        $chapitres = Chapitre::all();
        return view('budgetaire::articles.edit', compact('article', 'chapitres'));
    }

    public function update(Request $request, Article $article)
    {
        try {
            $request->validate([
                'code' => 'required|string|unique:articles,code,' . $article->id,
                'titre' => 'required|string|unique:articles,titre,' . $article->id,
                'chapitre_id' => 'required|exists:chapitres,id'
            ]);

            $article->update($request->all());
            return $this->sendSuccessResponse("Article mis à jour avec succès", $article);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy(Article $article)
    {
        try {
            $article->delete();
            return $this->sendSuccessResponse("Article supprimé avec succès");
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
