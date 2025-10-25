<?php

namespace Asnec\Agenda\App\Traits;

use Asnec\Agenda\App\Models\EvenementAgenda;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasEvenementsAgenda
{
    /**
     * Relation polymorphique vers les événements agenda
     */
    public function evenementsAgenda(): MorphMany
    {
        return $this->morphMany(EvenementAgenda::class, 'source');
    }

    /**
     * Créer un événement agenda à partir du modèle
     */
    public function createEvenementAgenda(array $data): EvenementAgenda
    {
        return $this->evenementsAgenda()->create([
            'titre' => $data['titre'],
            'description' => $data['description'] ?? null,
            'date_debut' => $data['date_debut'],
            'date_fin' => $data['date_fin'] ?? null,
            'toute_journee' => $data['toute_journee'] ?? false,
            'type' => $data['type'],
            'statut' => $data['statut'] ?? 'planifie',
            'priorite' => $data['priorite'] ?? 'normale',
            'module_source' => $this->getModuleSource(),
            'user_id' => $data['user_id'] ?? auth()->id(),
            'participants' => $data['participants'] ?? null,
            'lead_id' => $data['lead_id'] ?? null,
            'opportunite_id' => $data['opportunite_id'] ?? null,
            'tiers_id' => $data['tiers_id'] ?? null,
            'couleur' => $data['couleur'] ?? null,
            'icone' => $data['icone'] ?? null,
            'lieu' => $data['lieu'] ?? null,
            'lien_visio' => $data['lien_visio'] ?? null,
        ]);
    }

    /**
     * Mettre à jour l'événement agenda lié
     */
    public function updateEvenementAgenda(array $data): bool
    {
        $evenement = $this->evenementsAgenda()->first();
        
        if (!$evenement) {
            return false;
        }

        return $evenement->update([
            'titre' => $data['titre'] ?? $evenement->titre,
            'description' => $data['description'] ?? $evenement->description,
            'date_debut' => $data['date_debut'] ?? $evenement->date_debut,
            'date_fin' => $data['date_fin'] ?? $evenement->date_fin,
            'statut' => $data['statut'] ?? $evenement->statut,
            'priorite' => $data['priorite'] ?? $evenement->priorite,
            'lieu' => $data['lieu'] ?? $evenement->lieu,
        ]);
    }

    /**
     * Supprimer l'événement agenda lié
     */
    public function deleteEvenementAgenda(): bool
    {
        return $this->evenementsAgenda()->delete() > 0;
    }

    /**
     * Obtenir le module source (doit être implémenté dans le modèle)
     */
    abstract protected function getModuleSource(): string;
}

