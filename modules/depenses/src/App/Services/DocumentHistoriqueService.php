<?php

namespace Asnec\Depenses\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Depenses\App\Models\DocumentHistorique;
use Illuminate\Support\Facades\Auth;

class DocumentHistoriqueService
{
    use AuthUserTrait;
    /**
     * Crée un nouvel historique de document
     *
     * @param int $documentEngagementId
     * @param string|null $motif
     * @return DocumentHistorique
     */
    public function createHistorique(int $documentEngagementId, ?string $motif = null): DocumentHistorique
    {
        return DocumentHistorique::create([
            'document_engagement_id' => $documentEngagementId,
            'user_id' => $this->getAuthenticatedUserId(),
            'motif' => $motif,
            'department_sender_id' => $this->getDepartmentId(),
        ]);
    }
} 