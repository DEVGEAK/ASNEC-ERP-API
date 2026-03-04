<?php

namespace Asnec\Comptabilite\App\Interfaces\Achat;

use Asnec\Comptabilite\App\Http\Requests\Achat\AchatEcritureRequest;
use Illuminate\Http\JsonResponse;

interface IAchatEcritureController
{
    public function genererEcritureFactureCredit(int $factureId): JsonResponse;

    public function genererEcritureDecaissementCredit(int $paiementId): JsonResponse;

    public function genererEcritureComptant(AchatEcritureRequest $request): JsonResponse;

    public function genererEcritureDecaissementAcompte(AchatEcritureRequest $request): JsonResponse;

    public function genererEcritureAvoir(int $avoirId): JsonResponse;

    public function genererEcritureImputationAvoir(AchatEcritureRequest $request): JsonResponse;

    public function genererEcritureRemboursementAvoir(int $avoirId, AchatEcritureRequest $request): JsonResponse;

    public function genererEcritureFactureIntracommunautaire(int $factureId): JsonResponse;
}
