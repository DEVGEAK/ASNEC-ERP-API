<?php

namespace Asnec\Projet\App\Services;

use Asnec\Projet\App\Interfaces\IEtiquetteService;
use Asnec\Projet\App\Models\ProjetEtiquette;
use Asnec\Projet\App\Models\Tache;
use Illuminate\Database\Eloquent\Collection;

class EtiquetteService implements IEtiquetteService
{
    public function lister(int $projetId): Collection
    {
        return ProjetEtiquette::where('projet_id', $projetId)->orderBy('nom')->get();
    }

    public function creer(array $data): ProjetEtiquette
    {
        return ProjetEtiquette::create($data);
    }

    public function modifier(int $id, array $data): ProjetEtiquette
    {
        $etiquette = ProjetEtiquette::findOrFail($id);
        unset($data['projet_id']); // immuable
        $etiquette->update($data);
        return $etiquette->fresh();
    }

    public function supprimer(int $id): bool
    {
        $etiquette = ProjetEtiquette::findOrFail($id);
        // Le cascade sur tache_etiquettes nettoie automatiquement les pivots
        return $etiquette->delete();
    }

    public function attacherATache(int $tacheId, int $etiquetteId): bool
    {
        $tache     = Tache::findOrFail($tacheId);
        $etiquette = ProjetEtiquette::findOrFail($etiquetteId);

        // Vérifier que l'étiquette appartient au même projet que la tâche
        throw_if(
            $etiquette->projet_id !== $tache->projet_id,
            \InvalidArgumentException::class,
            'L\'étiquette n\'appartient pas au même projet que la tâche.'
        );

        $tache->etiquettes()->syncWithoutDetaching([$etiquetteId]);
        return true;
    }

    public function detacherDeTache(int $tacheId, int $etiquetteId): bool
    {
        $tache = Tache::findOrFail($tacheId);
        $tache->etiquettes()->detach($etiquetteId);
        return true;
    }
}
