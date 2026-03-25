<?php

namespace Asnec\Projet\App\Services;

use Asnec\Projet\App\Interfaces\IPhaseService;
use Asnec\Projet\App\Models\Phase;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class PhaseService implements IPhaseService
{
    public function lister(int $projetId): Collection
    {
        return Phase::where('projet_id', $projetId)
            ->with(['taches', 'jalons'])
            ->orderBy('ordre')
            ->get();
    }

    public function getById(int $id): ?Phase
    {
        return Phase::with(['taches', 'jalons'])->find($id);
    }

    public function creer(array $data): Phase
    {
        // Calcul automatique de l'ordre si absent
        if (empty($data['ordre'])) {
            $data['ordre'] = Phase::where('projet_id', $data['projet_id'])->max('ordre') + 1;
        }

        return Phase::create($data);
    }

    public function modifier(int $id, array $data): Phase
    {
        $phase = Phase::findOrFail($id);
        unset($data['projet_id']); // immuable après création
        $phase->update($data);
        return $phase->fresh(['taches', 'jalons']);
    }

    public function supprimer(int $id): bool
    {
        $phase = Phase::findOrFail($id);

        // Détacher les tâches de la phase avant suppression (les tâches restent, phase_id → NULL)
        $phase->taches()->update(['phase_id' => null]);
        $phase->jalons()->update(['phase_id' => null]);

        return $phase->delete();
    }

    public function reordonner(int $projetId, array $ordre): bool
    {
        // $ordre = [['id' => 1, 'ordre' => 1], ['id' => 2, 'ordre' => 2], ...]
        return DB::transaction(function () use ($projetId, $ordre) {
            foreach ($ordre as $item) {
                Phase::where('id', $item['id'])
                     ->where('projet_id', $projetId)
                     ->update(['ordre' => $item['ordre']]);
            }
            return true;
        });
    }
}
