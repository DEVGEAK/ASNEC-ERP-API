<?php

namespace Asnec\Referentiels\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Interfaces\TicketInterface;
use Asnec\Referentiels\App\Models\Ticket;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TicketService implements TicketInterface
{
    use AuthUserTrait;

    public $relations = [
        'typeTicket', 'tiers', 'department', 'createdBy',
        'updatedBy', 'assignedTo', 'resolvedBy', 'closedBy'
    ];

    /**
     * Récupérer tous les tickets
     */
    public function getAllTickets(): Collection
    {
        return Ticket::with($this->relations)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Récupérer un ticket par ID
     */
    public function getTicketById(int $id): Ticket
    {
        return Ticket::with($this->relations)->findOrFail($id);
    }

    /**
     * Créer un nouveau ticket
     */
    public function createTicket(array $data): Ticket
    {
        try {
            \Log::info('🔧 [TicketService] Début création ticket');
            \Log::info('📥 [TicketService] Données reçues:', $data);

            return DB::transaction(function () use ($data) {
                // Définir les valeurs par défaut
                $authUserId = $this->getAuthenticatedUserId();
                \Log::info('👤 [TicketService] User authentifié:', ['user_id' => $authUserId]);

                $data['created_by'] = $authUserId;
                $data['statut'] = $data['statut'] ?? 'nouveau';
                $data['urgence'] = $data['urgence'] ?? 'moyenne';
                $data['impact'] = $data['impact'] ?? 'moyenne';

                // Si date_emission n'est pas fournie, utiliser maintenant
                if (!isset($data['date_emission'])) {
                    $data['date_emission'] = now();
                }

                \Log::info('📋 [TicketService] Données finales avant création:', $data);

                // Vérifier que les relations existent
                if (isset($data['type_ticket_id'])) {
                    $typeExists = \DB::table('type_tickets')->where('id', $data['type_ticket_id'])->exists();
                    \Log::info('🔍 [TicketService] Type ticket existe:', ['id' => $data['type_ticket_id'], 'exists' => $typeExists]);
                }

                if (isset($data['department_id'])) {
                    $deptExists = \DB::table('departments')->where('id', $data['department_id'])->exists();
                    \Log::info('🔍 [TicketService] Department existe:', ['id' => $data['department_id'], 'exists' => $deptExists]);
                }

                $ticket = Ticket::create($data);
                \Log::info('✅ [TicketService] Ticket créé:', ['id' => $ticket->id]);

                // Si le ticket est assigné dès la création, mettre à jour la date d'ouverture
                if (isset($data['assigned_to']) && $data['assigned_to']) {
                    \Log::info('👥 [TicketService] Assignment du ticket:', ['assigned_to' => $data['assigned_to']]);
                    $ticket->update([
                        'statut' => 'ouvert',
                        'date_ouverture' => now()
                    ]);
                }

                $ticketWithRelations = $ticket->load($this->relations);
                \Log::info('🔗 [TicketService] Ticket avec relations chargé');

                return $ticketWithRelations;
            });
        } catch (\Exception $e) {
            \Log::error('❌ [TicketService] Erreur création ticket:', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'data' => $data ?? null
            ]);

            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Mettre à jour un ticket
     */
    public function updateTicket(array $data, int $id): Ticket
    {
        try {
            return DB::transaction(function () use ($data, $id) {
                $ticket = Ticket::findOrFail($id);

                if (!$ticket->isModifiable()) {
                    throw new \Exception('Ce ticket ne peut pas être modifié dans son état actuel');
                }

                $data['updated_by'] = $this->getAuthenticatedUserId();

                $ticket->update($data);

                return $ticket->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Supprimer un ticket
     */
    public function deleteTicket(int $id): bool
    {
        try {
            return DB::transaction(function () use ($id) {
                $ticket = Ticket::findOrFail($id);

                if (!$ticket->isModifiable()) {
                    throw new \Exception('Ce ticket ne peut pas être supprimé dans son état actuel');
                }

                return $ticket->delete();
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Filtrer les tickets selon plusieurs critères
     */
    public function filterTickets(array $filters = []): Collection
    {
        try {
            $query = Ticket::with($this->relations);

            if (isset($filters['statut']) && !empty($filters['statut'])) {
                if (is_array($filters['statut'])) {
                    $query->whereIn('statut', $filters['statut']);
                } else {
                    $query->byStatut($filters['statut']);
                }
            }

            if (isset($filters['priorite']) && !empty($filters['priorite'])) {
                $query->byPriorite($filters['priorite']);
            }

            if (isset($filters['type_ticket_id']) && !empty($filters['type_ticket_id'])) {
                $query->byTypeTicket($filters['type_ticket_id']);
            }

            if (isset($filters['department_id']) && !empty($filters['department_id'])) {
                $query->byDepartment($filters['department_id']);
            }

            if (isset($filters['tiers_id']) && !empty($filters['tiers_id'])) {
                $query->byTiers($filters['tiers_id']);
            }

            if (isset($filters['assigned_to']) && !empty($filters['assigned_to'])) {
                $query->assignedTo($filters['assigned_to']);
            }

            if (isset($filters['created_by']) && !empty($filters['created_by'])) {
                $query->createdBy($filters['created_by']);
            }

            if (isset($filters['date_emission_debut']) && !empty($filters['date_emission_debut'])) {
                $query->where('date_emission', '>=', $filters['date_emission_debut']);
            }

            if (isset($filters['date_emission_fin']) && !empty($filters['date_emission_fin'])) {
                $query->where('date_emission', '<=', $filters['date_emission_fin']);
            }

            if (isset($filters['search']) && !empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function($q) use ($search) {
                    $q->where('numero_ticket', 'LIKE', "%{$search}%")
                      ->orWhere('titre', 'LIKE', "%{$search}%")
                      ->orWhere('description', 'LIKE', "%{$search}%");
                });
            }

            return $query->orderBy('created_at', 'desc')->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Récupérer les tickets par statut
     */
    public function getTicketsByStatut(string $statut): Collection
    {
        return Ticket::with($this->relations)
            ->byStatut($statut)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Récupérer les tickets par priorité
     */
    public function getTicketsByPriorite(string $priorite): Collection
    {
        return Ticket::with($this->relations)
            ->byPriorite($priorite)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Récupérer les tickets par département
     */
    public function getTicketsByDepartment(int $departmentId): Collection
    {
        return Ticket::with($this->relations)
            ->byDepartment($departmentId)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Récupérer les tickets par tiers
     */
    public function getTicketsByTiers(int $tiersId): Collection
    {
        return Ticket::with($this->relations)
            ->byTiers($tiersId)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Récupérer les tickets assignés à un utilisateur
     */
    public function getTicketsAssignedTo(int $userId): Collection
    {
        return Ticket::with($this->relations)
            ->assignedTo($userId)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Récupérer les tickets créés par un utilisateur
     */
    public function getTicketsCreatedBy(int $userId): Collection
    {
        return Ticket::with($this->relations)
            ->createdBy($userId)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Assigner un ticket à un utilisateur
     */
    public function assignerTicket(int $id, int $userId): mixed
    {
        try {
            return DB::transaction(function () use ($id, $userId) {
                $ticket = Ticket::findOrFail($id);

                if (!$ticket->canBeAssigned()) {
                    throw new \Exception('Ce ticket ne peut pas être assigné dans son état actuel');
                }

                $updateData = [
                    'assigned_to' => $userId,
                    'statut' => 'ouvert',
                    'updated_by' => $this->getAuthenticatedUserId(),
                ];

                if (!$ticket->date_ouverture) {
                    $updateData['date_ouverture'] = now();
                }

                $ticket->update($updateData);

                return $ticket->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Prendre en charge un ticket
     */
    public function prendreEnCharge(int $id): mixed
    {
        try {
            return DB::transaction(function () use ($id) {
                $ticket = Ticket::findOrFail($id);

                if (!$ticket->canBeTakenInCharge()) {
                    throw new \Exception('Ce ticket ne peut pas être pris en charge');
                }

                $ticket->update([
                    'statut' => 'en_cours',
                    'date_prise_charge' => now(),
                    'updated_by' => $this->getAuthenticatedUserId(),
                ]);

                return $ticket->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Résoudre un ticket
     */
    public function resoudreTicket(int $id, string $commentaire = null): mixed
    {
        try {
            return DB::transaction(function () use ($id, $commentaire) {
                $ticket = Ticket::findOrFail($id);

                if (!$ticket->canBeResolved()) {
                    throw new \Exception('Ce ticket ne peut pas être résolu');
                }

                $ticket->update([
                    'statut' => 'resolu',
                    'date_resolution' => now(),
                    'resolved_by' => $this->getAuthenticatedUserId(),
                    'updated_by' => $this->getAuthenticatedUserId(),
                ]);

                return $ticket->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Fermer un ticket
     */
    public function fermerTicket(int $id, string $commentaire = null): mixed
    {
        try {
            return DB::transaction(function () use ($id, $commentaire) {
                $ticket = Ticket::findOrFail($id);

                if (!$ticket->canBeClosed()) {
                    throw new \Exception('Ce ticket ne peut pas être fermé');
                }

                $ticket->update([
                    'statut' => 'ferme',
                    'date_fermeture' => now(),
                    'closed_by' => $this->getAuthenticatedUserId(),
                    'updated_by' => $this->getAuthenticatedUserId(),
                ]);

                return $ticket->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Annuler un ticket
     */
    public function annulerTicket(int $id, string $motif = null): mixed
    {
        try {
            return DB::transaction(function () use ($id, $motif) {
                $ticket = Ticket::findOrFail($id);

                if (!$ticket->canBeCancelled()) {
                    throw new \Exception('Ce ticket ne peut pas être annulé');
                }

                $ticket->update([
                    'statut' => 'annule',
                    'updated_by' => $this->getAuthenticatedUserId(),
                ]);

                return $ticket->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Rouvrir un ticket
     */
    public function rouvrirTicket(int $id): mixed
    {
        try {
            return DB::transaction(function () use ($id) {
                $ticket = Ticket::findOrFail($id);

                if (!in_array($ticket->statut, ['ferme', 'annule'])) {
                    throw new \Exception('Seuls les tickets fermés ou annulés peuvent être rouverts');
                }

                $ticket->update([
                    'statut' => 'ouvert',
                    'date_fermeture' => null,
                    'closed_by' => null,
                    'updated_by' => $this->getAuthenticatedUserId(),
                ]);

                return $ticket->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }
}