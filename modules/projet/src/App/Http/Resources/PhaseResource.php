<?php

namespace Asnec\Projet\App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PhaseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'projet_id'          => $this->projet_id,
            'responsable_id'     => $this->responsable_id,
            'nom'                => $this->nom,
            'description'        => $this->description,
            'ordre'              => $this->ordre,
            'statut'             => $this->statut,
            'couleur'            => $this->couleur,
            'date_debut_prevue'  => $this->date_debut_prevue?->toDateString(),
            'date_fin_prevue'    => $this->date_fin_prevue?->toDateString(),
            'date_debut_reelle'  => $this->date_debut_reelle?->toDateString(),
            'date_fin_reelle'    => $this->date_fin_reelle?->toDateString(),
            'nb_taches'          => $this->whenLoaded('taches', fn() => $this->taches->count()),
            'taches'             => TacheResource::collection($this->whenLoaded('taches')),
            'jalons'             => JalonResource::collection($this->whenLoaded('jalons')),
            'created_at'         => $this->created_at?->toDateTimeString(),
            'updated_at'         => $this->updated_at?->toDateTimeString(),
        ];
    }
}
