<?php

namespace Asnec\Budgetaire\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Budgetaire\App\Interfaces\CompteBancaireInterface;
use Asnec\Budgetaire\App\Models\CompteBancaire;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CompteBancaireService implements CompteBancaireInterface
{
    use AuthUserTrait;

    public $relations = ['created_by', 'updated_by', 'ligne_budgetaires'];

    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllComptes(int $id = null): mixed
    {
        try {
            $compte = CompteBancaire::with($this->relations);
            if ($id) {
                return $compte->findOrFail($id);
            }
            return $compte->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function createCompte(array $data): mixed
    {
        try {
            DB::beginTransaction();
            
            $lignesBudgetaires = $data['lignes_budgetaires'] ?? [];
            unset($data['lignes_budgetaires']);

            $compte = CompteBancaire::create(array_merge($data, [
                'created_by' => $this->getAuthenticatedUserId(),
                'updated_by' => $this->getAuthenticatedUserId()
            ]));

            if (!empty($lignesBudgetaires)) {
                $this->syncLignesBudgetaires($compte->id, $lignesBudgetaires);
            }

            DB::commit();
            return $compte->load($this->relations);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param array $data
     * @param int $id
     * @return mixed
     */
    public function updateCompte(array $data, int $id): mixed
    {
        try {
            DB::beginTransaction();

            $lignesBudgetaires = $data['lignes_budgetaires'] ?? null;
            unset($data['lignes_budgetaires']);

            $compte = CompteBancaire::findOrFail($id);
            $compte->update(array_merge($data, [
                'updated_by' => $this->getAuthenticatedUserId()
            ]));

            if ($lignesBudgetaires !== null) {
                $this->syncLignesBudgetaires($id, $lignesBudgetaires);
            }

            DB::commit();
            return $compte->load($this->relations);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param int $compteId
     * @param array $lignesBudgetairesIds
     * @return void
     */
    public function syncLignesBudgetaires(int $compteId, array $lignesBudgetairesIds): void
    {
        try {
            $compte = CompteBancaire::findOrFail($compteId);
            $compte->ligne_budgetaires()->sync($lignesBudgetairesIds);
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }
} 