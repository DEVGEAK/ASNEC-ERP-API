<?php

namespace Asnec\Referentiels\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Interfaces\TypeTicketInterface;
use Asnec\Referentiels\App\Models\TypeTicket;
use Illuminate\Database\Eloquent\Collection;

class TypeTicketService implements TypeTicketInterface
{
    use AuthUserTrait;

    public function getAllTypeTickets(): Collection
    {
        return TypeTicket::with(['created_by', 'updated_by'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getTypeTicketById(int $id): TypeTicket
    {
        return TypeTicket::with(['created_by', 'updated_by', 'tickets'])
            ->findOrFail($id);
    }

    public function createTypeTicket(array $data): TypeTicket
    {
        $data['created_by'] = $this->getAuthenticatedUserId();
        $data['status'] = $data['status'] ?? true;

        return TypeTicket::create($data);
    }

    public function updateTypeTicket(array $data, int $id): TypeTicket
    {
        $typeTicket = TypeTicket::findOrFail($id);

        $data['updated_by'] = $this->getAuthenticatedUserId();

        $typeTicket->update($data);

        return $typeTicket;
    }

    public function deleteTypeTicket(int $id): bool
    {
        $typeTicket = TypeTicket::findOrFail($id);

        // Vérifier s'il y a des tickets liés
        if ($typeTicket->tickets()->count() > 0) {
            throw new \Exception('Impossible de supprimer ce type de ticket car il est utilisé par des tickets.');
        }

        return $typeTicket->delete();
    }
}