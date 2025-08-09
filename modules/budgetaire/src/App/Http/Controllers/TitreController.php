<?php

namespace Asnec\Budgetaire\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Budgetaire\App\Models\Titre;
use Illuminate\Http\Request;
use Exception;

class TitreController extends ApiResponse
{
    public function index()
    {
        try {
            $titres = Titre::all();
            return $this->sendSuccessResponse("Liste des titres récupérée avec succès", $titres);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function create()
    {
        return view('budgetaire::titres.create');
    }

    public function store(Request $request)
    {
        try {
            $request->validate([
                'code' => 'required|string|unique:titres',
                'titre' => 'required|string|unique:titres'
            ]);

            $titre = Titre::create($request->all());
            return $this->sendSuccessResponse("Titre créé avec succès", $titre);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show(Titre $titre)
    {
        try {
            return $this->sendSuccessResponse("Titre récupéré avec succès", $titre);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function edit(Titre $titre)
    {
        return view('budgetaire::titres.edit', compact('titre'));
    }

    public function update(Request $request, Titre $titre)
    {
        try {
            $request->validate([
                'code' => 'required|string|unique:titres,code,' . $titre->id,
                'titre' => 'required|string|unique:titres,titre,' . $titre->id
            ]);

            $titre->update($request->all());
            return $this->sendSuccessResponse("Titre mis à jour avec succès", $titre);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy(Titre $titre)
    {
        try {
            $titre->delete();
            return $this->sendSuccessResponse("Titre supprimé avec succès");
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
