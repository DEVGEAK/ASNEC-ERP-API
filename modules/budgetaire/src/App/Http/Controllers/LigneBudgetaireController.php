<?php

namespace Asnec\Budgetaire\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Budgetaire\App\Models\LigneBudgetaire;
use Asnec\Budgetaire\App\Models\Paragraphe;
use Asnec\Budgetaire\App\Services\LigneBudgetaireService;
use Exception;
use Illuminate\Http\Request;

class LigneBudgetaireController extends ApiResponse
{
    protected $ligneBudgetaireService;

    public function __construct(LigneBudgetaireService $ligneBudgetaireService)
    {
        $this->ligneBudgetaireService = $ligneBudgetaireService;
    }

    public function getAllLignesBudgetaires()
    {
        try {
            $lignesBudgetaires = $this->ligneBudgetaireService->getAllLignesBudgetaires();
            return $this->sendSuccessResponse("Liste des lignes budgétaires récupérée avec succès", $lignesBudgetaires);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getLigneBudgetaireById($id)
    {
        try {
            $ligneBudgetaire = $this->ligneBudgetaireService->getAllLignesBudgetaires((int) $id);
            return $this->sendSuccessResponse("Ligne budgétaire récupérée avec succès", $ligneBudgetaire);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function createLigneBudgetaire(Request $request)
    {
        try {
            $request->validate([
                'code' => 'required|string|unique:ligne_budgetaires',
                'titre' => 'required|string|unique:ligne_budgetaires',
                'paragraphe_id' => 'required|exists:paragraphes,id',
                'visible_budgetaire' => 'required|boolean'
            ]);

            $ligneBudgetaire = $this->ligneBudgetaireService->createLigneBudgetaire($request->all());
            return $this->sendSuccessResponse("Ligne budgétaire créée avec succès", $ligneBudgetaire);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function updateLigneBudgetaire(Request $request, $id)
    {
        try {
            $request->validate([
                'code' => 'required|string|unique:ligne_budgetaires,code,' . $id,
                'titre' => 'required|string|unique:ligne_budgetaires,titre,' . $id,
                'paragraphe_id' => 'required|exists:paragraphes,id',
                'visible_budgetaire' => 'required|boolean'
            ]);

            $ligneBudgetaire = $this->ligneBudgetaireService->updateLigneBudgetaire($request->all(), (int) $id);
            return $this->sendSuccessResponse("Ligne budgétaire mise à jour avec succès", $ligneBudgetaire);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function deleteLigneBudgetaire($id)
    {
        try {
            $ligneBudgetaire = LigneBudgetaire::findOrFail((int) $id);
            $ligneBudgetaire->delete();
            return $this->sendSuccessResponse("Ligne budgétaire supprimée avec succès");
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getValidBudgetLines()
    {
        try {
            $lignesBudgetaires = $this->ligneBudgetaireService->getValidBudgetLinesWithElements();
            return $this->sendSuccessResponse("Liste des lignes", $lignesBudgetaires);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    // Garder la méthode all() pour la compatibilité
    public function all()
    {
        try {
            $ligne_budgetaire = LigneBudgetaire::all();
            return $this->sendSuccessResponse("Liste des lignes budgétaires récupérée avec succès", $ligne_budgetaire);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function index()
    {
        try {
            $ligne_budgetaire = LigneBudgetaire::whereHas('ligne_budget_elements')
            ->with([
                "ligne_budget_elements" => function($query) {
                    $query->with([
                        "initialisation_budget",
                        "ligne_budgetaire.paragraphe.article.chapitre.titre"
                    ]);
                }
            ])
            ->get();
            return $this->sendSuccessResponse("Liste des lignes budgétaires récupérée avec succès", $ligne_budgetaire);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function create()
    {
        $paragraphes = Paragraphe::all();
        return view('budgetaire::lignes-budgetaires.create', compact('paragraphes'));
    }

    public function show($id)
    {
        try {
            $ligneBudgetaire = LigneBudgetaire::with([
                'paragraphe.article.chapitre.titre'
            ])->where('visible_budgetaire', true)->find($id);
            return $this->sendSuccessResponse("Ligne budgétaire récupérée avec succès", $ligneBudgetaire);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function edit(LigneBudgetaire $ligneBudgetaire)
    {
        $paragraphes = Paragraphe::all();
        return view('budgetaire::lignes-budgetaires.edit', compact('ligneBudgetaire', 'paragraphes'));
    }

    public function update(Request $request, LigneBudgetaire $ligneBudgetaire)
    {
        try {
            $request->validate([
                'code' => 'required|string|unique:lignes_budgetaires,code,' . $ligneBudgetaire->id,
                'titre' => 'required|string|unique:lignes_budgetaires,titre,' . $ligneBudgetaire->id,
                'paragraphe_id' => 'required|exists:paragraphes,id',
                'visible_budgetaire' => 'required|boolean'
            ]);

            $ligneBudgetaire->update($request->all());
            return $this->sendSuccessResponse("Ligne budgétaire mise à jour avec succès", $ligneBudgetaire);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy(LigneBudgetaire $ligneBudgetaire)
    {
        try {
            $ligneBudgetaire->delete();
            return $this->sendSuccessResponse("Ligne budgétaire supprimée avec succès");
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
