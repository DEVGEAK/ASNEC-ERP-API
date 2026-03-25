<?php

namespace Asnec\Projet\App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjetDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'entreprise_id'     => $this->entreprise_id,
            'parent_id'         => $this->parent_id,
            'tiers_id'          => $this->tiers_id,
            'facture_id'        => $this->facture_id,
            'created_by'        => $this->created_by,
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

            'membres' => $this->whenLoaded('membres', fn() => $this->membres->map(fn($m) => [
                'user_id'    => $m->user_id,
                'role'       => $m->role,
                'joined_at'  => $m->joined_at,
                'is_actif'   => $m->is_actif,
            ])),

            'phases'     => PhaseResource::collection($this->whenLoaded('phases')),
            'jalons'     => JalonResource::collection($this->whenLoaded('jalons')),
            'etiquettes' => EtiquetteResource::collection($this->whenLoaded('etiquettes')),

            'feuilles_de_route' => $this->whenLoaded('feuillesDeRoute', fn() =>
                ProjetResource::collection($this->feuillesDeRoute)
            ),

            'stats' => [
                'nb_membres'       => $this->whenLoaded('membres', fn() => $this->membres->count()),
                'nb_phases'        => $this->whenLoaded('phases', fn() => $this->phases->count()),
                'nb_jalons'        => $this->whenLoaded('jalons', fn() => $this->jalons->count()),
                'nb_taches'        => $this->whenLoaded('taches', fn() => $this->taches->count()),
                'nb_taches_terminees' => $this->whenLoaded('taches', fn() => $this->taches->where('statut', 'terminee')->count()),
            ],

            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}
