<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Services\RapprochementBancaireService;
use App\Traits\AuthUserTrait;
use Illuminate\Http\Request;

class RapprochementBancaireController extends ApiResponse
{
    use AuthUserTrait;

    public function __construct(private RapprochementBancaireService $service) {}

    public function index(Request $request)
    {
        try {
            $entrepriseId = $this->getEntrepriseId() ?? 1;
            $releves = $this->service->index($entrepriseId, $request->all());
            return $this->sendSuccessResponse('Liste des relevés', $releves);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'compte_bancaire_id' => 'required|integer|exists:comptes_bancaires,id',
            'date_debut'         => 'required|date',
            'date_fin'           => 'required|date|after_or_equal:date_debut',
            'solde_ouverture'    => 'required|numeric',
            'solde_fermeture'    => 'required|numeric',
            'notes'              => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->sendErrorResponse($validator->errors()->first());
        }

        try {
            $data = $validator->validated();
            $data['entreprise_id'] = $this->getEntrepriseId() ?? 1;

            $result = $this->service->creer($data);

            if (!$result['success']) {
                return $this->sendErrorResponse($result['message']);
            }

            return $this->sendSuccessResponse('Relevé créé avec succès', $result['releve']);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show(int $id)
    {
        try {
            $result = $this->service->show($id);
            if (!$result['success']) {
                return $this->sendErrorResponse($result['message']);
            }
            return $this->sendSuccessResponse('Relevé récupéré', [
                'releve' => $result['releve'],
                'stats'  => $result['stats'],
            ]);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(Request $request, int $id)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'solde_ouverture' => 'sometimes|numeric',
            'solde_fermeture' => 'sometimes|numeric',
            'notes'           => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->sendErrorResponse($validator->errors()->first());
        }

        try {
            $releve = \Asnec\Comptabilite\App\Models\ReleveBancaire::find($id);
            if (!$releve) return $this->sendErrorResponse('Relevé introuvable');
            if ($releve->statut === 'valide') return $this->sendErrorResponse('Impossible de modifier un relevé validé');

            $releve->update(array_merge($validator->validated(), ['updated_by' => $this->getAuthenticatedUserId()]));
            $stats = $this->service->calculerSoldes($releve->fresh('compteBancaire'));

            return $this->sendSuccessResponse('Relevé mis à jour', ['releve' => $releve, 'stats' => $stats]);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy(int $id)
    {
        try {
            $releve = \Asnec\Comptabilite\App\Models\ReleveBancaire::find($id);
            if (!$releve) return $this->sendErrorResponse('Relevé introuvable');
            if ($releve->statut === 'valide') return $this->sendErrorResponse('Impossible de supprimer un relevé validé');

            $releve->pointages()->delete();
            $releve->delete();

            return $this->sendSuccessResponse('Relevé supprimé');
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function ecritures(Request $request, int $id)
    {
        try {
            $result = $this->service->getEcritures($id, $request->all());
            if (!$result['success']) {
                return $this->sendErrorResponse($result['message']);
            }
            return $this->sendSuccessResponse('Écritures récupérées', [
                'ecritures'   => $result['ecritures'],
                'nb_pointees' => $result['nb_pointees'],
            ]);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function pointer(int $releveId, int $ecritureId)
    {
        try {
            $result = $this->service->pointer($releveId, $ecritureId);
            if (!$result['success']) {
                return $this->sendErrorResponse($result['message']);
            }
            return $this->sendSuccessResponse('Écriture pointée', $result['stats']);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function deposerPointage(int $releveId, int $ecritureId)
    {
        try {
            $result = $this->service->deposerPointage($releveId, $ecritureId);
            if (!$result['success']) {
                return $this->sendErrorResponse($result['message']);
            }
            return $this->sendSuccessResponse('Pointage retiré', $result['stats']);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function valider(int $id)
    {
        try {
            $result = $this->service->valider($id);
            if (!$result['success']) {
                return $this->sendErrorResponse($result['message']);
            }
            return $this->sendSuccessResponse($result['message'], $result['stats']);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function devalider(int $id)
    {
        try {
            $result = $this->service->devalider($id);
            if (!$result['success']) {
                return $this->sendErrorResponse($result['message']);
            }
            return $this->sendSuccessResponse($result['message']);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
