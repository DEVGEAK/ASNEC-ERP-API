<?php

namespace Asnec\Crm\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Crm\App\Http\Request\StoreTiersRequest;
use Asnec\Crm\App\Http\Request\UpdateTiersRequest;
use Asnec\Crm\App\Models\Tiers;
use Asnec\Crm\App\Services\TiersService;
use Exception;
use Illuminate\Http\Request;

class TiersController extends ApiResponse
{
    protected TiersService $tiersService;

    public function __construct(TiersService $tiersService)
    {
        $this->tiersService = $tiersService;
    }
    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only(['actif', 'type', 'type_personne', 'statut', 'search']);
            $tiers = $this->tiersService->filterTiers($filters);
            return $this->sendSuccessResponse("Liste des tiers", $tiers);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer les tiers avec pagination et filtres avancés
     */
    public function getTiersFiltered(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only([
                'search',
                'type_tiers',
                'type',
                'actif',
                'secteur_activite_id',
                'source_leads_id',
                'ville_id',
                'taille',
                'date_start',
                'date_end',
                'sort_by',
                'sort_order'
            ]);

            $perPage = $request->input('per_page', 20);
            $tiers = $this->tiersService->getTiersWithFilters($filters, $perPage);

            return $this->sendSuccessResponse("Liste des tiers filtrés", $tiers);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $tiers = $this->tiersService->getAllTiers($id);
            
            // Convertir en array avec toutes les relations
            $tiersArray = $tiers->toArray();
            
            // S'assurer que les relations sont présentes
            if ($tiers->ville) {
                $tiersArray['ville'] = $tiers->ville->toArray();
            }
            if ($tiers->sourceLead) {
                $tiersArray['sourceLead'] = $tiers->sourceLead->toArray();
            }
            if ($tiers->secteurActivite) {
                $tiersArray['secteurActivite'] = $tiers->secteurActivite->toArray();
            }
            
            return $this->sendSuccessResponse("Tiers trouvé", $tiersArray);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function store(StoreTiersRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $tiers = $this->tiersService->createTiers($request->validated());
            return $this->sendSuccessResponse("Tiers créé", $tiers);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function update(UpdateTiersRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $tiers = $this->tiersService->updateTiers($request->validated(), $id);
            return $this->sendSuccessResponse("Tiers modifié", $tiers);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $tiers = Tiers::findOrFail($id);
            
            $tiers->deleted_by = auth()->id();
            $tiers->save();
            $tiers->delete();
            
            return $this->sendSuccessResponse("Tiers supprimé", $tiers);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getClients(): \Illuminate\Http\JsonResponse
    {
        try {
            $clients = $this->tiersService->getClients();
            return $this->sendSuccessResponse("Liste des clients", $clients);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getProspects(): \Illuminate\Http\JsonResponse
    {
        try {
            $prospects = $this->tiersService->getProspects();
            return $this->sendSuccessResponse("Liste des prospects", $prospects);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getFournisseurs(): \Illuminate\Http\JsonResponse
    {
        try {
            $fournisseurs = $this->tiersService->getFournisseurs();
            return $this->sendSuccessResponse("Liste des fournisseurs", $fournisseurs);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getByType($type): \Illuminate\Http\JsonResponse
    {
        try {
            $tiers = $this->tiersService->getTiersByType($type);
            return $this->sendSuccessResponse("Tiers par type", $tiers);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getActiveTiers(): \Illuminate\Http\JsonResponse
    {
        try {
            $tiers = $this->tiersService->getActiveTiers();
            return $this->sendSuccessResponse("Tiers actifs", $tiers);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function convertProspectToClient($id): \Illuminate\Http\JsonResponse
    {
        try {
            $tiers = Tiers::findOrFail($id);

            if ($tiers->type !== 'PROSPECT') {
                throw new Exception("Ce tiers n'est pas un prospect");
            }

            $tiers->update([
                'type' => 'CLIENT',
                'statut' => 'CONVERTI',
                'date_derniere_action' => now(),
                'updated_by' => auth()->id()
            ]);

            return $this->sendSuccessResponse("Prospect converti en client", $tiers);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Convertir un tiers vers un nouveau type
     */
    public function convertirTiers(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $request->validate([
                'nouveau_type' => 'required|in:PROSPECT,CLIENT,FOURNISSEUR',
                'notes' => 'nullable|string|max:1000'
            ]);

            $result = $this->tiersService->convertirTiers(
                $id,
                $request->nouveau_type,
                $request->notes
            );

            return $this->sendSuccessResponse($result['message'], $result);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Désactiver un statut spécifique d'un tiers
     */
    public function desactiverStatut(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $request->validate([
                'type' => 'required|in:PROSPECT,CLIENT,FOURNISSEUR'
            ]);

            $success = $this->tiersService->desactiverStatut($id, $request->type);

            return $this->sendSuccessResponse(
                "Statut {$request->type} désactivé avec succès",
                ['success' => $success]
            );
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Obtenir l'historique des statuts d'un tiers
     */
    public function getHistoriqueStatuts($id): \Illuminate\Http\JsonResponse
    {
        try {
            $historique = $this->tiersService->getHistoriqueStatuts($id);
            return $this->sendSuccessResponse("Historique des statuts", $historique);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Obtenir les statistiques des conversions
     */
    public function getStatistiquesConversions(): \Illuminate\Http\JsonResponse
    {
        try {
            $statistiques = $this->tiersService->getStatistiquesConversions();
            return $this->sendSuccessResponse("Statistiques des conversions", $statistiques);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Obtenir les types de conversion possibles pour un tiers
     */
    public function getConversionsPossibles($id): \Illuminate\Http\JsonResponse
    {
        try {
            $tiers = Tiers::with('statutsActifs')->findOrFail($id);
            $typesActifs = $tiers->getTypesStatutsActifs();

            $conversionsPossibles = [];

            // Prospect peut devenir Client ou Fournisseur
            if (in_array('PROSPECT', $typesActifs) || $tiers->type === 'PROSPECT') {
                if (!in_array('CLIENT', $typesActifs)) {
                    $conversionsPossibles[] = [
                        'type' => 'CLIENT',
                        'libelle' => 'Convertir en Client',
                        'description' => 'Le prospect devient un client'
                    ];
                }
                if (!in_array('FOURNISSEUR', $typesActifs)) {
                    $conversionsPossibles[] = [
                        'type' => 'FOURNISSEUR',
                        'libelle' => 'Convertir en Fournisseur',
                        'description' => 'Le prospect devient un fournisseur'
                    ];
                }
            }

            // Client peut devenir Fournisseur
            if (in_array('CLIENT', $typesActifs) && !in_array('FOURNISSEUR', $typesActifs)) {
                $conversionsPossibles[] = [
                    'type' => 'FOURNISSEUR',
                    'libelle' => 'Ajouter le statut Fournisseur',
                    'description' => 'Le client devient aussi fournisseur'
                ];
            }

            return $this->sendSuccessResponse(
                "Conversions possibles pour {$tiers->raison_sociale}",
                [
                    'tiers' => $tiers,
                    'types_actifs' => $typesActifs,
                    'conversions_possibles' => $conversionsPossibles
                ]
            );
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}

