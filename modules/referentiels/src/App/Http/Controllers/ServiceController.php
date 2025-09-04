<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Http\Request\StoreServiceRequest;
use Asnec\Referentiels\App\Http\Request\UpdateServiceRequest;
use Asnec\Referentiels\App\Models\Service;
use Asnec\Referentiels\App\Services\ServiceService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ServiceController extends ApiResponse
{
    protected ServiceService $serviceService;

    public function __construct(ServiceService $serviceService)
    {
        $this->serviceService = $serviceService;
    }

    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only([
                'search', 
                'categories_bien_service_id', 
                'destine_vente', 
                'is_active', 
                'is_free'
            ]);
            $services = $this->serviceService->filterServices($filters);
            return $this->sendSuccessResponse("Liste des services", $services);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $service = $this->serviceService->getAllServices($id);
            return $this->sendSuccessResponse("Service trouvé", $service);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function store(StoreServiceRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $service = $this->serviceService->createService($request->validated());
            return $this->sendSuccessResponse("Service créé avec succès", $service);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function update(UpdateServiceRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $service = $this->serviceService->updateService($request->validated(), $id);
            return $this->sendSuccessResponse("Service modifié avec succès", $service);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            return DB::transaction(function () use ($id) {
                $service = Service::findOrFail($id);

                // Supprimer la prestation associée si elle existe
                if ($service->prestation_id && $service->prestation) {
                    $service->prestation->deleted_by = auth()->id();
                    $service->prestation->save();
                    $service->prestation->delete();
                }

                // Supprimer le service
                $service->deleted_by = auth()->id();
                $service->save();
                $service->delete();

                return $this->sendSuccessResponse("Service supprimé avec succès", $service);
            });
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getActive(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $services = $this->serviceService->getActiveServices();
            return $this->sendSuccessResponse("Services actifs", $services);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getByCategory(Request $request, int $categoryId): \Illuminate\Http\JsonResponse
    {
        try {
            $services = $this->serviceService->getServicesByCategory($categoryId);
            return $this->sendSuccessResponse("Services de la catégorie", $services);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getByDestination(Request $request, string $destination): \Illuminate\Http\JsonResponse
    {
        try {
            $destineVente = $destination === 'vente';
            $services = $this->serviceService->getServicesByDestination($destineVente);
            $message = $destineVente ? "Services destinés à la vente" : "Services non destinés à la vente";
            return $this->sendSuccessResponse($message, $services);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getFree(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $services = $this->serviceService->filterServices(['is_free' => true, 'is_active' => true]);
            return $this->sendSuccessResponse("Services gratuits", $services);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}