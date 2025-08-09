<?php

namespace Asnec\Depenses\App\Interfaces;

interface WorkflowEngagementInterface
{
    public function transfertExpressionDG(array $data): mixed;
    public function transfertExpressionLogistique(array $data): mixed;
    public function transfertBonCommandeDEF(array $data): mixed;
    public function visaBonCommandeDF(array $data): mixed;
    public function transfertBonCommandeDCB(array $data): mixed;
    public function visaBonCommandeDCB(array $data): mixed;
    public function transfertBonCommandeDG(array $data): mixed;
    public function signatureBonCommandeDG(array $data): mixed;
    public function rejetExpressionBesoinDG(array $data): mixed;
    public function rejetBonCommandeDEF(array $data): mixed;
    public function rejetBonCommandeDCB(array $data): mixed;
    public function rejetBonCommandeDG(array $data): mixed;
} 