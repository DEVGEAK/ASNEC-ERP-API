<?php

namespace Asnec\Projet\App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TacheDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'projet_id'       => $this->projet_id,
            'phase_id'        => $this->phase_id,
            'parent_tache_id' => $this->parent_tache_id,
            'created_by'      => $this->created_by,
            'titre'           => $this->titre,
            'description'     => $this->description,
            'statut'          => $this->statut,
            'priorite'        => $this->priorite,
            'date_debut'      => $this->date_debut?->toDateString(),
            'date_echeance'   => $this->date_echeance?->toDateString(),
            'duree_estimee'   => $this->duree_estimee,
            'duree_reelle'    => $this->duree_reelle,
            'ordre'           => $this->ordre,
            'completed_at'    => $this->completed_at?->toDateTimeString(),
            'est_en_retard'   => $this->estEnRetard(),

            'assignations' => $this->whenLoaded('assignations', fn() => $this->assignations->map(fn($a) => [
                'user_id'     => $a->user_id,
                'assigned_at' => $a->assigned_at,
            ])),

            'dependances' => $this->whenLoaded('dependances', fn() => $this->dependances->map(fn($d) => [
                'tache_predecesseur_id' => $d->tache_predecesseur_id,
                'type'                  => $d->type,
                'decalage_jours'        => $d->decalage_jours,
            ])),

            'commentaires' => $this->whenLoaded('commentaires', fn() => $this->commentaires->map(fn($c) => [
                'id'                   => $c->id,
                'user_id'              => $c->user_id,
                'parent_commentaire_id' => $c->parent_commentaire_id,
                'contenu'              => $c->contenu,
                'est_modifie'          => $c->estModifie(),
                'created_at'           => $c->created_at?->toDateTimeString(),
                'updated_at'           => $c->updated_at?->toDateTimeString(),
                'reponses'             => $c->relationLoaded('reponses') ? $c->reponses->map(fn($r) => [
                    'id'         => $r->id,
                    'user_id'    => $r->user_id,
                    'contenu'    => $r->contenu,
                    'est_modifie' => $r->estModifie(),
                    'created_at' => $r->created_at?->toDateTimeString(),
                ]) : [],
            ])),

            'fichiers' => $this->whenLoaded('fichiers', fn() => $this->fichiers->map(fn($f) => [
                'id'            => $f->id,
                'user_id'       => $f->user_id,
                'nom_original'  => $f->nom_original,
                'chemin'        => $f->chemin,
                'type_mime'     => $f->type_mime,
                'taille'        => $f->taille,
                'taille_formatee' => $f->taille_formatee,
                'is_image'      => $f->isImage(),
                'created_at'    => $f->created_at?->toDateTimeString(),
            ])),

            'sous_taches' => TacheResource::collection($this->whenLoaded('sousTaches')),
            'etiquettes'  => EtiquetteResource::collection($this->whenLoaded('etiquettes')),

            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}
