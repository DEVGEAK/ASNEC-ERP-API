<?php

namespace Asnec\Projet\App\Services;

use Asnec\Projet\App\Interfaces\IJalonService;
use Asnec\Projet\App\Models\Jalon;
use Illuminate\Database\Eloquent\Collection;

class JalonService implements IJalonService
{
    public function lister(int $projetId): Collection
    {
        return Jalon::where('projet_id', $projetId)
            ->with('phase')
            ->orderBy('date_cible')
            ->get();
    }

    public function getById(int $id): ?Jalon
    {
        return Jalon::with('phase')->find($id);
    }

    public function creer(array $data): Jalon
    {
        return Jalon::create($data);
    }

    public function modifier(int $id, array $data): Jalon
    {
        $jalon = Jalon::findOrFail($id);
        unset($data['projet_id']); // immuable
        $jalon->update($data);
        return $jalon->fresh(['phase']);
    }

    public function supprimer(int $id): bool
    {
        return Jalon::findOrFail($id)->delete();
    }

    public function marquerAtteint(int $id): Jalon
    {
        $jalon = Jalon::findOrFail($id);
        $jalon->update([
            'statut'        => 'atteint',
            'date_atteinte' => $jalon->date_atteinte ?? now()->toDateString(),
        ]);
        return $jalon->fresh();
    }

    public function marquerManque(int $id): Jalon
    {
        $jalon = Jalon::findOrFail($id);
        $jalon->update(['statut' => 'manque', 'date_atteinte' => null]);
        return $jalon->fresh();
    }
}
