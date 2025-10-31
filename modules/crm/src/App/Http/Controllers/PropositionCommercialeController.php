<?php

namespace Asnec\Crm\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Asnec\Crm\App\Interfaces\IPropositionCommercialeService;
use Asnec\Crm\App\Http\Requests\StorePropositionCommercialeRequest;
use Asnec\Crm\App\Http\Requests\UpdatePropositionCommercialeRequest;
use Asnec\Crm\App\Http\Requests\StorePrestationRequest;
use Illuminate\Http\Request;

class PropositionCommercialeController extends Controller
{
    protected $propositionService;

    public function __construct(IPropositionCommercialeService $propositionService)
    {
        $this->propositionService = $propositionService;
    }

    /**
     * Liste toutes les propositions commerciales
     */
    public function index()
    {
        try {
            $propositions = $this->propositionService->getAllPropositionsCommerciales();
            return response()->json([
                'status' => true,
                'data' => $propositions,
                'msg' => 'Propositions récupérées avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération des propositions',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupérer les propositions d'une opportunité
     */
    public function getByOpportunite($opportuniteId)
    {
        try {
            $propositions = $this->propositionService->getPropositionsByOpportunite($opportuniteId);
            return response()->json([
                'status' => true,
                'data' => $propositions,
                'msg' => 'Propositions récupérées avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération des propositions',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Afficher une proposition spécifique
     */
    public function show($id)
    {
        try {
            $proposition = $this->propositionService->getPropositionCommercialeById($id);
            return response()->json([
                'status' => true,
                'data' => $proposition,
                'msg' => 'Proposition récupérée avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération de la proposition',
                'data' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Créer une nouvelle proposition commerciale
     */
    public function store(StorePropositionCommercialeRequest $request)
    {
        try {
            $proposition = $this->propositionService->createPropositionCommerciale($request->validated());
            return response()->json([
                'status' => true,
                'data' => $proposition,
                'msg' => 'Proposition commerciale créée avec succès'
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la création de la proposition',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mettre à jour une proposition commerciale
     */
    public function update(UpdatePropositionCommercialeRequest $request, $id)
    {
        try {
            $proposition = $this->propositionService->updatePropositionCommerciale($id, $request->validated());
            return response()->json([
                'status' => true,
                'data' => $proposition,
                'msg' => 'Proposition commerciale mise à jour avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la mise à jour de la proposition',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Supprimer une proposition commerciale
     */
    public function destroy($id)
    {
        try {
            $this->propositionService->deletePropositionCommerciale($id);
            return response()->json([
                'status' => true,
                'msg' => 'Proposition commerciale supprimée avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la suppression de la proposition',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Ajouter une prestation à une proposition
     */
    public function addPrestation(StorePrestationRequest $request, $propositionId)
    {
        try {
            $prestation = $this->propositionService->addPrestation($propositionId, $request->validated());
            return response()->json([
                'status' => true,
                'data' => $prestation,
                'msg' => 'Prestation ajoutée avec succès'
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de l\'ajout de la prestation',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mettre à jour une prestation
     */
    public function updatePrestation(StorePrestationRequest $request, $prestationId)
    {
        try {
            $prestation = $this->propositionService->updatePrestation($prestationId, $request->validated());
            return response()->json([
                'status' => true,
                'data' => $prestation,
                'msg' => 'Prestation mise à jour avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la mise à jour de la prestation',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Supprimer une prestation
     */
    public function deletePrestation($prestationId)
    {
        try {
            $this->propositionService->deletePrestation($prestationId);
            return response()->json([
                'status' => true,
                'msg' => 'Prestation supprimée avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la suppression de la prestation',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Convertir une proposition en facture définitive
     */
    public function convertToFacture($id)
    {
        try {
            $facture = $this->propositionService->convertToFacture($id);
            return response()->json([
                'status' => true,
                'data' => $facture,
                'msg' => 'Proposition convertie en facture avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la conversion',
                'data' => $e->getMessage()
            ], 500);
        }
    }
}

