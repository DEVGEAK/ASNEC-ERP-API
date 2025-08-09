<?php

namespace Asnec\Budgetaire\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Budgetaire\App\Models\DocumentStrategique;
use Exception;
use Illuminate\Http\Request;

class DocumentStrategiqueController extends ApiResponse
{
    public function getHierarchieComplete($id): \Illuminate\Http\JsonResponse
    {
        try {
            $pas = DocumentStrategique::where('id', $id)
                ->where('type', 'pas')
                ->with([
                    'elements' => function ($query) {
                        $query->where('type', 'axe')
                            ->with([
                                'enfants' => function ($query) {
                                    $query->where('type', 'objectif');
                                }
                            ]);
                    },
                    'enfants' => function ($query) {
                        $query->where('type', 'ctgmof')
                            ->with([
                                'elements' => function ($query) {
                                    $query->where('type', 'objectif')
                                        ->with('ressources');
                                },
                                'enfants' => function ($query) {
                                    $query->where('type', 'ptap')
                                        ->with([
                                            'elements' => function ($query) {
                                                $query->where('type', 'action')
                                                    ->with('ressources');
                                            }
                                        ]);
                                }
                            ]);
                    }
                ])
                ->first();

            if (!$pas) {
                return $this->sendErrorResponse("Document PAS non trouvé", "Le document PAS avec l'ID {$id} n'existe pas");
            }

            return $this->sendSuccessResponse("Hiérarchie des documents stratégiques récupérée avec succès", $pas);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getDocumentsStrategiques(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $query = DocumentStrategique::query();

            // Filtrer par type si spécifié
            if ($request->has('type')) {
                $query->where('type', $request->type);
            }

            // Charger les relations avec leurs enfants
            $query->with([
                'elements' => function ($query) {
                    $query->with('enfants');
                },
                'enfants' => function ($query) {
                    $query->with([
                        'elements' => function ($query) {
                            $query->with('enfants');
                        },
                        'enfants' => function ($query) {
                            $query->with([
                                'elements' => function ($query) {
                                    $query->with('enfants');
                                }
                            ]);
                        }
                    ]);
                }
            ]);

            $documents = $query->get();

            return $this->sendSuccessResponse(
                "Documents stratégiques récupérés avec succès",
                $documents
            );
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getElementsDocument(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $query = DocumentStrategique::query();

            // Filtrer par type de document si spécifié
            if ($request->has('document_type')) {
                $query->where('type', $request->document_type);
            }

            // Filtrer par type d'élément si spécifié
            if ($request->has('element_type')) {
                $query->whereHas('elements', function ($q) use ($request) {
                    $q->where('type', $request->element_type);
                });
            }

            // Charger les éléments avec leurs enfants
            $query->with([
                'elements' => function ($query) use ($request) {
                    if ($request->has('element_type')) {
                        $query->where('type', $request->element_type);
                    }
                    $query->with([
                        'enfants' => function ($query) {
                            $query->with('ressources');
                        }
                    ]);
                }
            ]);

            $documents = $query->get();

            return $this->sendSuccessResponse(
                "Éléments de document récupérés avec succès",
                $documents
            );
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
} 