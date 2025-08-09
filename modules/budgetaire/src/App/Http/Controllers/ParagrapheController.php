<?php

namespace Asnec\Budgetaire\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Budgetaire\App\Models\Paragraphe;
use Asnec\Budgetaire\App\Models\Article;
use Illuminate\Http\Request;
use Exception;

class ParagrapheController extends ApiResponse
{
    public function index()
    {
        try {
            $paragraphes = Paragraphe::with('article')->get();
            return $this->sendSuccessResponse("Liste des paragraphes récupérée avec succès", $paragraphes);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function create()
    {
        $articles = Article::all();
        return view('budgetaire::paragraphes.create', compact('articles'));
    }

    public function store(Request $request)
    {
        try {
            $request->validate([
                'code' => 'required|string|unique:paragraphes',
                'titre' => 'required|string|unique:paragraphes',
                'article_id' => 'required|exists:articles,id'
            ]);

            $paragraphe = Paragraphe::create($request->all());
            return $this->sendSuccessResponse("Paragraphe créé avec succès", $paragraphe);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show(Paragraphe $paragraphe)
    {
        try {
            $paragraphe->load('article');
            return $this->sendSuccessResponse("Paragraphe récupéré avec succès", $paragraphe);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function edit(Paragraphe $paragraphe)
    {
        $articles = Article::all();
        return view('budgetaire::paragraphes.edit', compact('paragraphe', 'articles'));
    }

    public function update(Request $request, Paragraphe $paragraphe)
    {
        try {
            $request->validate([
                'code' => 'required|string|unique:paragraphes,code,' . $paragraphe->id,
                'titre' => 'required|string|unique:paragraphes,titre,' . $paragraphe->id,
                'article_id' => 'required|exists:articles,id'
            ]);

            $paragraphe->update($request->all());
            return $this->sendSuccessResponse("Paragraphe mis à jour avec succès", $paragraphe);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy(Paragraphe $paragraphe)
    {
        try {
            $paragraphe->delete();
            return $this->sendSuccessResponse("Paragraphe supprimé avec succès");
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
