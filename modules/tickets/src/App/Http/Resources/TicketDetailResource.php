<?php

namespace Asnec\Tickets\App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class TicketDetailResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'              => $this->id,
            'ref'             => $this->ref,
            'titre'           => $this->titre,
            'description'     => $this->description,
            'statut'          => $this->statut,
            'priorite'        => $this->priorite,
            'categorie'       => $this->whenLoaded('categorie', fn() => $this->categorie ? [
                'id'    => $this->categorie->id,
                'nom'   => $this->categorie->nom,
                'couleur'=> $this->categorie->couleur,
                'icone' => $this->categorie->icone,
            ] : null),
            'createur'        => $this->whenLoaded('createur', fn() => [
                'id'    => $this->createur->id,
                'name'  => $this->createur->username,
                'email' => $this->createur->email,
            ]),
            'agent'           => $this->whenLoaded('agent', fn() => $this->agent ? [
                'id'    => $this->agent->id,
                'name'  => $this->agent->username,
                'email' => $this->agent->email,
            ] : null),
            'equipe'          => $this->whenLoaded('equipe', fn() => $this->equipe ? [
                'id'     => $this->equipe->id,
                'nom'    => $this->equipe->nom,
                'type'   => $this->equipe->type,
                'agents' => $this->equipe->relationLoaded('agents')
                    ? $this->equipe->agents->map(fn($a) => [
                        'id'   => $a->id,
                        'name' => trim(($a->personne?->nom ?? '') . ' ' . ($a->personne?->prenom ?? '')) ?: "Agent #{$a->id}",
                    ])->values()->toArray()
                    : [],
            ] : null),
            'tiers'           => $this->whenLoaded('tiers', fn() => $this->tiers ? [
                'id'    => $this->tiers->id,
                'nom'   => $this->tiers->nom,
                'email' => $this->tiers->email,
            ] : null),
            'projet'          => $this->whenLoaded('projet', fn() => $this->projet ? [
                'id'     => $this->projet->id,
                'nom'    => $this->projet->nom,
                'statut' => $this->projet->statut,
            ] : null),
            'date_echeance'   => $this->date_echeance?->toISOString(),
            'date_resolution' => $this->date_resolution?->toISOString(),
            'temps_passe'     => $this->temps_passe,
            'commentaires'    => $this->whenLoaded('commentaires', fn() =>
                $this->commentaires->map(fn($c) => [
                    'id'        => $c->id,
                    'contenu'   => $c->contenu,
                    'type'      => $c->type,
                    'parent_id' => $c->parent_id,
                    'auteur'    => ['id' => $c->auteur->id, 'name' => $c->auteur->username],
                    'created_at'=> $c->created_at->toISOString(),
                ])
            ),
            'historique'      => $this->whenLoaded('historique', fn() =>
                $this->historique->map(fn($h) => [
                    'id'              => $h->id,
                    'champ_modifie'   => $h->champ_modifie,
                    'ancienne_valeur' => $h->ancienne_valeur,
                    'nouvelle_valeur' => $h->nouvelle_valeur,
                    'user'            => ['id' => $h->user->id, 'name' => $h->user->username],
                    'created_at'      => $h->created_at->toISOString(),
                ])
            ),
            'documents'       => $this->whenLoaded('documents', fn() =>
                $this->documents->map(fn($d) => [
                    'id'           => $d->id,
                    'titre'        => $d->titre,
                    'nom_original' => $d->nom_original,
                    'mime_type'    => $d->mime_type,
                    'taille'       => $d->taille,
                    'created_at'   => $d->created_at->toISOString(),
                ])
            ),
            'created_at'      => $this->created_at->toISOString(),
            'updated_at'      => $this->updated_at->toISOString(),
        ];
    }
}
