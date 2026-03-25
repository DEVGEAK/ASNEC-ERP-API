<?php

namespace Asnec\Projet\App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JalonResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'projet_id'     => $this->projet_id,
            'phase_id'      => $this->phase_id,
            'nom'           => $this->nom,
            'description'   => $this->description,
            'date_cible'    => $this->date_cible?->toDateString(),
            'date_atteinte' => $this->date_atteinte?->toDateString(),
            'statut'        => $this->statut,
            'est_depasse'   => $this->estDepasse(),
            'created_at'    => $this->created_at?->toDateTimeString(),
            'updated_at'    => $this->updated_at?->toDateTimeString(),
        ];
    }
}
