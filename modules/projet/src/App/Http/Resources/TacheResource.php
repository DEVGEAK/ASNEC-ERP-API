<?php

namespace Asnec\Projet\App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TacheResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'projet_id'        => $this->projet_id,
            'phase_id'         => $this->phase_id,
            'parent_tache_id'  => $this->parent_tache_id,
            'titre'            => $this->titre,
            'statut'           => $this->statut,
            'priorite'         => $this->priorite,
            'date_debut'       => $this->date_debut?->toDateString(),
            'date_echeance'    => $this->date_echeance?->toDateString(),
            'duree_estimee'    => $this->duree_estimee,
            'duree_reelle'     => $this->duree_reelle,
            'ordre'            => $this->ordre,
            'completed_at'     => $this->completed_at?->toDateTimeString(),
            'est_en_retard'    => $this->estEnRetard(),
            'nb_sous_taches'   => $this->whenLoaded('sousTaches', fn() => $this->sousTaches->count()),
            'sousTaches'       => $this->whenLoaded('sousTaches', fn() => TacheResource::collection($this->sousTaches)),
            'assignations'     => $this->whenLoaded('assignations', fn() => $this->assignations->map(fn($a) => [
                'user_id'     => $a->user_id,
                'assigned_at' => $a->assigned_at,
            ])),
            'etiquettes'       => EtiquetteResource::collection($this->whenLoaded('etiquettes')),
            'created_at'       => $this->created_at?->toDateTimeString(),
            'updated_at'       => $this->updated_at?->toDateTimeString(),
        ];
    }
}
