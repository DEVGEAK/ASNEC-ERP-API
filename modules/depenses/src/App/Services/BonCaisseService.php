<?php

namespace Asnec\Depenses\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Depenses\App\Interfaces\BonCaisseInterface;
use Asnec\Depenses\App\Models\BonCaisse;
use Asnec\Depenses\App\Models\Mandat;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BonCaisseService implements BonCaisseInterface
{
    use AuthUserTrait;

    protected $relations = [
        'mandat' => [
            'documentEngagement' => [
                'fournisseur',
            ],
            'createdBy',
            'updatedBy'
        ],
        'createdBy',
        'updatedBy'
    ];

    public function getAllBonCaisses(): Collection
    {
        return BonCaisse::with($this->relations)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getAllBonCaissesByDepartmentId(): Collection
    {
        return BonCaisse::with($this->relations)
            ->whereHas('mandat.documentEngagement.workflow_documents', function ($query) {
                $query->where('department_receive_id', $this->getDepartmentId());
            })
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getBonCaisseById(int $id): mixed
    {
        return BonCaisse::with($this->relations)
            ->findOrFail($id);
    }

    public function createBonCaisse(array $data): mixed
    {
        try {
            // Récupérer le mandat existant
            $mandat = Mandat::findOrFail($data['mandat_id']);

            // Créer le bon de caisse
            $bonCaisse = BonCaisse::create([
                'ref' => $data['ref'] ?? 'BC-' . Str::random(8),
                'date_emission' => $data['date_emission'],
                'montant' => $data['montant'] ?? $mandat->montant,
                'mandat_id' => $mandat->id,
                //'created_by' => $this->getAuthenticatedUserId()
            ]);

            // Mettre à jour l'état de traitement du mandat
            $mandat->update([
                'etat_traitement' => 'etablissement_bon_caisse',
                //'updated_by' => $this->getAuthenticatedUserId()
            ]);

            // Créer l'entrée dans l'historique du document d'engagement
            $mandat->documentEngagement->Historique_documents()->create([
                'motif' => 'Établissement du bon de caisse : ' . $bonCaisse->ref,
                'user_id' => $this->getAuthenticatedUserId(),
                'department_sender_id' => $this->getDepartmentId()
            ]);

            return $bonCaisse->load($this->relations);
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }

    public function updateBonCaisse(array $data, int $id): mixed
    {
        try {
            $bonCaisse = BonCaisse::findOrFail($id);

            // Mise à jour des données de base
            $bonCaisse->update([
                'date_emission' => $data['date_emission'] ?? $bonCaisse->date_emission,
                'montant' => $data['montant'] ?? $bonCaisse->montant,
                'updated_by' => $this->getAuthenticatedUserId()
            ]);

            return $bonCaisse->load($this->relations);
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }

    public function deleteBonCaisse(int $id): bool
    {
        try {
            $bonCaisse = BonCaisse::findOrFail($id);

            // Remettre le mandat à son état précédent
            $mandat = $bonCaisse->mandat;
            if ($mandat) {
                $mandat->update([
                    'etat_traitement' => 'valide', // Retour à l'état validé
                    'updated_by' => $this->getAuthenticatedUserId()
                ]);

                // Créer l'entrée dans l'historique
                $mandat->documentEngagement->Historique_documents()->create([
                    'motif' => 'Suppression du bon de caisse : ' . $bonCaisse->ref,
                    'user_id' => $this->getAuthenticatedUserId(),
                    'department_sender_id' => $this->getDepartmentId()
                ]);
            }

            return $bonCaisse->delete();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }

    public function validerBonCaisse(int $id): mixed
    {
        try {
            $bonCaisse = BonCaisse::findOrFail($id);

            // Vérifier si le mandat associé est dans le bon état
            if (!$bonCaisse->mandat || $bonCaisse->mandat->etat_traitement !== 'etablissement_bon_caisse') {
                throw new \Exception("Le mandat associé doit être en état d'établissement de bon de caisse");
            }

            // Mettre à jour l'état de traitement du mandat
            $bonCaisse->mandat->update([
                'etat_traitement' => 'bon_caisse_valide',
                'updated_by' => $this->getAuthenticatedUserId()
            ]);

            // Créer l'entrée dans l'historique
            $bonCaisse->mandat->documentEngagement->Historique_documents()->create([
                'motif' => 'Validation du bon de caisse : ' . $bonCaisse->ref,
                'user_id' => $this->getAuthenticatedUserId(),
                'department_sender_id' => $this->getDepartmentId()
            ]);

            return $bonCaisse->load($this->relations);
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error("Erreur lors de la validation du bon de caisse: " . $e->getMessage());
            throw $e;
        }
    }

    public function rejeterBonCaisse(int $id): mixed
    {
        try {
            $bonCaisse = BonCaisse::findOrFail($id);

            // Mettre à jour l'état de traitement du mandat
            $bonCaisse->mandat->update([
                'etat_traitement' => 'bon_caisse_rejete',
                'updated_by' => $this->getAuthenticatedUserId()
            ]);

            // Créer l'entrée dans l'historique
            $bonCaisse->mandat->documentEngagement->Historique_documents()->create([
                'motif' => 'Rejet du bon de caisse : ' . $bonCaisse->ref,
                'user_id' => $this->getAuthenticatedUserId(),
                'department_sender_id' => $this->getDepartmentId()
            ]);

            return $bonCaisse->load($this->relations);
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error("Erreur lors du rejet du bon de caisse: " . $e->getMessage());
            throw $e;
        }
    }

    public function traitementBonCaisse(int $id, string $action, ?string $observations = null): mixed
    {
        try {
            $bonCaisse = BonCaisse::findOrFail($id);

            // Vérifier si le bon de caisse est dans un état valide pour le traitement
            if (!$bonCaisse->mandat || $bonCaisse->mandat->etat_traitement !== 'bon_caisse_valide') {
                throw new \Exception("Le bon de caisse doit être validé avant de pouvoir être traité");
            }

            // Définir les nouveaux états selon l'action
            $etatPaiement = $action === 'rejeter' ? 'rejete' : 'instance_paiement';
            $etatTraitement = $action === 'rejeter' ? 'bon_caisse_rejete' : 'paiement_en_cours';

            // Préparer le motif pour l'historique
            $typeAction = $action === 'rejeter' ? 'Rejet du bon de caisse' : 'Mise en instance de paiement du bon de caisse';
            $motif = $observations ? $typeAction . ' : ' . $observations : $typeAction;

            // Mise à jour du mandat
            $bonCaisse->mandat->update([
                'etat_paiement' => $etatPaiement,
                'etat_traitement' => $etatTraitement,
                'observations' => $observations ?? $bonCaisse->mandat->observations,
                'updated_by' => $this->getAuthenticatedUserId()
            ]);

            // Créer l'entrée dans l'historique avec les observations dans le champ motif
            $bonCaisse->mandat->documentEngagement->Historique_documents()->create([
                'motif' => $motif,
                'user_id' => $this->getAuthenticatedUserId(),
                'department_sender_id' => $this->getDepartmentId()
            ]);

            return $bonCaisse->load($this->relations);
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error("Erreur lors du traitement du bon de caisse: " . $e->getMessage());
            throw $e;
        }
    }
}
