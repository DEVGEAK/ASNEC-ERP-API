<?php

namespace Asnec\Tickets\App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class TicketResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'           => $this->id,
            'ref'          => $this->ref,
            'titre'        => $this->titre,
            'statut'       => $this->statut,
            'priorite'     => $this->priorite,
            'categorie'    => $this->whenLoaded('categorie', fn() => [
                'id'  => $this->categorie->id,
                'nom' => $this->categorie->nom,
                'couleur' => $this->categorie->couleur,
            ]),
            'createur'     => $this->whenLoaded('createur', fn() => [
                'id'   => $this->createur->id,
                'name' => $this->createur->username,
            ]),
            'agent'        => $this->whenLoaded('agent', fn() => $this->agent ? [
                'id'   => $this->agent->id,
                'name' => $this->agent->username,
            ] : null),
            'tiers_id'     => $this->tiers_id,
            'projet_id'    => $this->projet_id,
            'date_echeance'=> $this->date_echeance?->toISOString(),
            'commentaires_count' => $this->whenCounted('commentaires'),
            'created_at'   => $this->created_at->toISOString(),
            'updated_at'   => $this->updated_at->toISOString(),
        ];
    }
}
