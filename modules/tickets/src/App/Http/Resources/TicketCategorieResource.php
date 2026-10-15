<?php

namespace Asnec\Tickets\App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class TicketCategorieResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'     => $this->id,
            'nom'    => $this->nom,
            'couleur'=> $this->couleur,
            'icone'  => $this->icone,
            'ordre'  => $this->ordre,
            'actif'  => $this->actif,
        ];
    }
}
