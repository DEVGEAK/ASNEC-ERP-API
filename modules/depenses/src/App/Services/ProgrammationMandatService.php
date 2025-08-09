<?php

namespace Asnec\Depenses\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Depenses\App\Models\Mandat;
use Asnec\Depenses\App\Models\ProgrammationMandat;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class ProgrammationMandatService
{
    use AuthUserTrait;

    protected $relations = [
        'mandat' => [
            'documentEngagement',
            'ligneBudgetaire',
            'createdBy',
            'updatedBy'
        ],
        'created_by',
        'updated_by'
    ];

    public function getAllProgrammations(): Collection
    {
        return ProgrammationMandat::with($this->relations)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getProgrammationById(int $id): ProgrammationMandat
    {
        return ProgrammationMandat::with($this->relations)
            ->findOrFail($id);
    }

    public function getProgrammationsByMandatId(int $mandatId): Collection
    {
        return ProgrammationMandat::with($this->relations)
            ->where('mandat_id', $mandatId)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function createProgrammation(array $data): ProgrammationMandat
    {
        try {
            return DB::transaction(function () use ($data) {
                // Vérifier si le mandat existe
                $mandat = Mandat::findOrFail($data['mandat_id']);

                // Vérifier si le mandat est dans un état valide pour la programmation
                if ($mandat->etat_paiement !== 'instance_paiement') {
                    throw new \Exception("Le mandat doit être en instance de paiement pour être programmé");
                }

                // Créer la programmation
                $programmation = ProgrammationMandat::create([
                    'mandat_id' => $data['mandat_id'],
                    'date_programmation' => $data['date_programmation'],
                    'montant' => $data['montant'] ?? $mandat->montant,
                    'status_traitement' => 'en_attente',
                    'commentaire' => $data['commentaire'] ?? null,
                    'created_by' => $this->getAuthenticatedUserId()
                ]);

                // Mettre à jour l'état du mandat
                $mandat->update([
                    'etat_programmation' => 'programme',
                ]);

                return $programmation;
            });
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function updateProgrammation(array $data, int $id): ProgrammationMandat
    {
        try {
            return DB::transaction(function () use ($data, $id) {
                $programmation = ProgrammationMandat::findOrFail($id);

                // Vérifier si la programmation peut être modifiée
                if ($programmation->status_traitement === 'paye') {
                    throw new \Exception("Impossible de modifier une programmation déjà payée");
                }

                $programmation->update([
                    'date_programmation' => $data['date_programmation'] ?? $programmation->date_programmation,
                    'montant' => $data['montant'] ?? $programmation->montant,
                    'status_traitement' => $data['status_traitement'] ?? $programmation->status_traitement,
                    'commentaire' => $data['commentaire'] ?? $programmation->commentaire,
                    'updated_by' => $this->getAuthenticatedUserId()
                ]);

                return $programmation->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error("Erreur lors de la mise à jour de la programmation: " . $e->getMessage());
            throw $e;
        }
    }

    public function deleteProgrammation(int $id): bool
    {
        try {
            $programmation = ProgrammationMandat::findOrFail($id);

            // Vérifier si la programmation peut être supprimée
            if ($programmation->status_traitement === 'paye') {
                throw new \Exception("Impossible de supprimer une programmation déjà payée");
            }

            // Mettre à jour l'état du mandat si c'était la seule programmation
            $mandat = $programmation->mandat;
            $autresProgrammations = ProgrammationMandat::where('mandat_id', $mandat->id)
                ->where('id', '!=', $id)
                ->exists();

            if (!$autresProgrammations) {
                $mandat->update([
                    'etat_programmation' => 'en_attente',
                    'updated_by' => $this->getAuthenticatedUserId()
                ]);
            }

            return $programmation->delete();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error("Erreur lors de la suppression de la programmation: " . $e->getMessage());
            throw $e;
        }
    }

    public function updateStatus(int $id, string $status): ProgrammationMandat
    {
        try {
            $programmation = ProgrammationMandat::findOrFail($id);

            // Vérifier si le nouveau statut est valide
            $statusValides = ['en_attente', 'programme', 'paye', 'rejete', 'reporte'];
            if (!in_array($status, $statusValides)) {
                throw new \Exception("Statut invalide");
            }

            $programmation->update([
                'status_traitement' => $status,
                'updated_by' => $this->getAuthenticatedUserId()
            ]);

            // Si le statut est 'paye', mettre à jour l'état du mandat
            if ($status === 'paye') {
                $mandat = $programmation->mandat;
                $mandat->update([
                    'etat_paiement' => 'paye',
                    'etat_programmation' => 'termine',
                    'updated_by' => $this->getAuthenticatedUserId()
                ]);
            }

            return $programmation->load($this->relations);
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error("Erreur lors de la mise à jour du statut: " . $e->getMessage());
            throw $e;
        }
    }
} 