<?php

namespace Asnec\Budgetaire\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Budgetaire\App\Models\Chapitre;
use Asnec\Budgetaire\App\Models\Titre;
use Illuminate\Http\Request;
use Exception;

class ChapitreController extends ApiResponse
{
    public function index()
    {
        try {
            $chapitres = Chapitre::with('titre')->get();
            return $this->sendSuccessResponse("Liste des chapitres récupérée avec succès", $chapitres);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function create()
    {
        $titres = Titre::all();
        return view('budgetaire::chapitres.create', compact('titres'));
    }

    public function store(Request $request)
    {
        try {
            $request->validate([
                'code' => 'required|string|unique:chapitres',
                'titre' => 'required|string|unique:chapitres',
                'titre_id' => 'required|exists:titres,id'
            ]);

            $chapitre = Chapitre::create($request->all());
            return $this->sendSuccessResponse("Chapitre créé avec succès", $chapitre);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show(Chapitre $chapitre)
    {
        try {
            $chapitre->load('titre');
            return $this->sendSuccessResponse("Chapitre récupéré avec succès", $chapitre);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function edit(Chapitre $chapitre)
    {
        $titres = Titre::all();
        return view('budgetaire::chapitres.edit', compact('chapitre', 'titres'));
    }

    public function update(Request $request, Chapitre $chapitre)
    {
        try {
            $request->validate([
                'code' => 'required|string|unique:chapitres,code,' . $chapitre->id,
                'titre' => 'required|string|unique:chapitres,titre,' . $chapitre->id,
                'titre_id' => 'required|exists:titres,id'
            ]);

            $chapitre->update($request->all());
            return $this->sendSuccessResponse("Chapitre mis à jour avec succès", $chapitre);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy(Chapitre $chapitre)
    {
        try {
            $chapitre->delete();
            return $this->sendSuccessResponse("Chapitre supprimé avec succès");
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
