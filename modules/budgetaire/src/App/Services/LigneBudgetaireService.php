<?php

namespace Asnec\Budgetaire\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Budgetaire\App\Interfaces\LigneBudgetaireInterface;
use Asnec\Budgetaire\App\Models\LigneBudgetaire;
use Asnec\Budgetaire\App\Models\LigneBudgetaireElementDocument;
use Illuminate\Support\Facades\Log;

class LigneBudgetaireService implements LigneBudgetaireInterface
{
    use AuthUserTrait;

    public $relations = ['ligne_budget_elements', 'paragraphe'];


    public function getAll(){
        try {
            return LigneBudgetaire::all();
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllLignesBudgetaires(int $id = null): mixed
    {
        try {
            $ligneElementQuery = LigneBudgetaireElementDocument::with(['initialisation_budget', 'ligne_budgetaire'])
                ->whereHas('initialisation_budget', function($query) {
                    $query->where('etat', '=', 'valide');
                });
            
            if ($id) {
                return $ligneElementQuery->findOrFail($id);
            }
            
            return $ligneElementQuery->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function createLigneBudgetaire(array $data): mixed
    {
        try {
            return LigneBudgetaire::create(array_merge($data, [
                'created_by' => $this->getAuthenticatedUserId(),
                'updated_by' => $this->getAuthenticatedUserId()
            ]));
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param array $data
     * @param int $id
     * @return mixed
     */
    public function updateLigneBudgetaire(array $data, int $id): mixed
    {
        try {
            $ligneBudgetaire = LigneBudgetaire::findOrFail($id);
            $ligneBudgetaire->update(array_merge($data, [
                'updated_by' => $this->getAuthenticatedUserId()
            ]));
            return $ligneBudgetaire;
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Récupère les lignes budgétaires qui ont des éléments de document associés
     * et dont l'initialisation budgétaire est à l'état "valide"
     * @return mixed
     */
    public function getValidBudgetLinesWithElements(): mixed 
{
    try {
          $ligne =   LigneBudgetaireElementDocument::with(['initialisation_budget', 
          'ligne_budgetaire'=>[
            'paragraphe'
          ]
          ])
        ->whereHas('initialisation_budget', function($query) {
            $query->where('etat', '=', 'valide');
        })
        ->get();
        return $ligne;
        } catch (\Exception $e) {
            throw $e;
        }
    }

}
