<?php

namespace Asnec\Projet\App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjetResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'entreprise_id'     => $this->entreprise_id,
            'parent_id'         => $this->parent_id,
            'tiers_id'          => $this->tiers_id,
            'chef_projet_id'    => $this->chef_projet_id,
            'type'              => $this->type,
            'code'              => $this->code,
            'nom'               => $this->nom,
            'description'       => $this->description,
            'statut'            => $this->statut,
            'priorite'          => $this->priorite,
            'visibilite'        => $this->visibilite,
            'date_debut_prevue' => $this->date_debut_prevue?->toDateString(),
            'date_fin_prevue'   => $this->date_fin_prevue?->toDateString(),
            'date_debut_reelle' => $this->date_debut_reelle?->toDateString(),
            'date_fin_reelle'   => $this->date_fin_reelle?->toDateString(),
            'budget_estime'     => $this->budget_estime,
            'budget_consomme'   => $this->budget_consomme,
            'avancement'        => $this->avancement,
            'couleur'           => $this->couleur,
            'est_publique'      => $this->est_publique,
            'est_archive'       => $this->estArchive(),
            'archived_at'       => $this->archived_at?->toDateTimeString(),
            'nb_membres'        => $this->whenLoaded('membres', fn() => $this->membres->count()),
            'nb_phases'         => $this->whenLoaded('phases', fn() => $this->phases->count()),
            'nb_taches'         => $this->whenLoaded('taches', fn() => $this->taches->count()),
            'etiquettes'        => EtiquetteResource::collection($this->whenLoaded('etiquettes')),
            'created_at'        => $this->created_at?->toDateTimeString(),
            'updated_at'        => $this->updated_at?->toDateTimeString(),
        ];
    }
}
