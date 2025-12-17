<?php

namespace Asnec\Etablissement\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Etablissement\App\Interfaces\EleveInterface;
use Asnec\Etablissement\App\Models\Eleve;
use Illuminate\Support\Facades\Log;

class EleveService implements EleveInterface
{
    use AuthUserTrait;

    public $relations = ['etablissement', 'inscriptions.classe', 'inscriptions.anneeScolaire', 'inscriptions.department'];

    /**
     * Récupère tous les élèves filtrés par department_id de l'utilisateur connecté
     * @param int|null $id
     * @return mixed
     */
    public function getAllEleves(int $id = null): mixed
    {
        $departmentId = $this->getDepartmentId();
        
        $eleveQuery = Eleve::with($this->relations)
            ->where('etablissement_id', $departmentId);
        
        if ($id) {
            return $eleveQuery->findOrFail($id);
        }
        
        return $eleveQuery->orderBy('nom')->orderBy('prenom')->get();
    }

    /**
     * Affiche un élève spécifique
     * @param int $id
     * @return mixed
     */
    public function showEleve(int $id): mixed
    {
        $departmentId = $this->getDepartmentId();
        
        $eleve = Eleve::with($this->relations)
            ->where('etablissement_id', $departmentId)
            ->findOrFail($id);
        
        return $eleve;
    }
}

