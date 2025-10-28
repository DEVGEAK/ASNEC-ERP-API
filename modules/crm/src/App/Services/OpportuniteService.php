<?php

namespace Asnec\Crm\App\Services;

use Asnec\Crm\App\Interfaces\IOpportuniteService;
use Asnec\Crm\App\Models\Opportunite;
use Asnec\Crm\App\Models\Lead;
use Asnec\Crm\App\Models\HistoriqueOpportunite;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class OpportuniteService implements IOpportuniteService
{
    /**
     * Récupérer toutes les opportunités avec filtres
     */
    public function getAllOpportunites(array $filters = [])
    {
        $query = Opportunite::with(['lead', 'tiers', 'competitors', 'competitorChoisi']);

        // Filtres
        if (isset($filters['etape_pipeline'])) {
            $query->where('etape_pipeline', $filters['etape_pipeline']);
        }

        if (isset($filters['priorite'])) {
            $query->where('priorite', $filters['priorite']);
        }

        if (isset($filters['type_opportunite'])) {
            $query->where('type_opportunite', $filters['type_opportunite']);
        }

        if (isset($filters['lead_id'])) {
            $query->where('lead_id', $filters['lead_id']);
        }

        if (isset($filters['tiers_id'])) {
            $query->where('tiers_id', $filters['tiers_id']);
        }

        if (isset($filters['montant_min'])) {
            $query->where('montant_previsionnel', '>=', $filters['montant_min']);
        }

        if (isset($filters['montant_max'])) {
            $query->where('montant_previsionnel', '<=', $filters['montant_max']);
        }

        if (isset($filters['date_cloture_debut'])) {
            $query->where('date_cloture_prevue', '>=', $filters['date_cloture_debut']);
        }

        if (isset($filters['date_cloture_fin'])) {
            $query->where('date_cloture_prevue', '<=', $filters['date_cloture_fin']);
        }

        // Recherche
        if (isset($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('nom_opportunite', 'like', "%{$search}%")
                  ->orWhere('code_opportunite', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('created_at', 'desc')->get();
    }

    /**
     * Récupérer une opportunité par son ID
     */
    public function getOpportuniteById(int $id)
    {
        if ($id <= 0) {
            throw new \Exception("ID d'opportunité invalide: {$id}");
        }
        
        return Opportunite::with([
            'activites',
            'contacts',
            'historique',
            'lead' => ['secteurActivite', 'sourceLead'],
            'competitorChoisi.opportunitesGagnees',
            'competitors'
        ])->findOrFail($id);
    }

    /**
     * Créer une nouvelle opportunité
     */
    public function createOpportunite(array $data)
    {
        return DB::transaction(function () use ($data) {
            // Générer le code unique si non fourni
            if (!isset($data['code_opportunite'])) {
                $data['code_opportunite'] = $this->generateUniqueCode();
            }

            // Créer l'opportunité
            // L'observer gérera automatiquement :
            // - La création de l'historique
            // - La synchronisation avec le lead
            $opportunite = Opportunite::create($data);

            return $opportunite->load(['lead', 'tiers', 'competitors']);
        });
    }

    /**
     * Mettre à jour une opportunité
     */
    public function updateOpportunite(int $id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            $opportunite = Opportunite::findOrFail($id);
            $oldValues = $opportunite->toArray();

            $opportunite->update($data);

            // Logger les changements
            foreach ($data as $key => $value) {
                if (isset($oldValues[$key]) && $oldValues[$key] != $value) {
                    HistoriqueOpportunite::log(
                        $opportunite->id,
                        'modification',
                        $key,
                        $oldValues[$key],
                        $value
                    );
                }
            }

            // Synchroniser avec lead si nécessaire
            if ($opportunite->lead_id) {
                $this->synchroniserMontantsLead($opportunite);
            }

            return $opportunite->load(['lead', 'tiers', 'competitors']);
        });
    }

    /**
     * Supprimer une opportunité
     */
    public function deleteOpportunite(int $id)
    {
        $opportunite = Opportunite::findOrFail($id);
        
        HistoriqueOpportunite::log(
            $opportunite->id,
            'suppression',
            null,
            null,
            null,
            ['message' => 'Opportunité supprimée']
        );

        return $opportunite->delete();
    }

    /**
     * Créer une opportunité depuis un lead
     */
    public function createFromLead(int $leadId, array $additionalData = [])
    {
        return DB::transaction(function () use ($leadId, $additionalData) {
            $lead = Lead::findOrFail($leadId);

            // Déterminer le montant prévisionnel
            $montantPrevisionnel = $additionalData['montant_previsionnel'] ?? $lead->montant_previsionnel ?? 0;

            $data = array_merge([
                'nom_opportunite' => $additionalData['nom_opportunite'] ?? "Opportunité - {$lead->nom_complet}",
                'lead_id' => $lead->id,
                'tiers_id' => $additionalData['tiers_id'] ?? $lead->tiers_id ?? null,
                'type_opportunite' => $additionalData['type_opportunite'] ?? 'Nouveau client',
                'montant_previsionnel' => $montantPrevisionnel,
                'date_cloture_prevue' => $additionalData['date_cloture_prevue'] ?? now()->addMonth(),
                'etape_pipeline' => 'QUALIFIE',
                'probabilite' => 25.00,
                'priorite' => 'Moyenne',
            ], $additionalData);

            // Créer l'opportunité
            $opportunite = $this->createOpportunite($data);

            // Mettre à jour l'état du lead vers QUALIFIE si ce n'est pas déjà le cas ou mieux
            $etatsAvances = ['QUALIFIE', 'GAGNE'];
            if (!in_array($lead->etat_lead, $etatsAvances)) {
                $lead->update([
                    'etat_lead' => 'QUALIFIE',
                    'montant_previsionnel' => $montantPrevisionnel
                ]);
            } else {
                // Juste mettre à jour le montant si l'état est déjà avancé
                $lead->update([
                    'montant_previsionnel' => $montantPrevisionnel
                ]);
            }

            return $opportunite;
        });
    }

    /**
     * Changer l'étape du pipeline
     */
    public function changerEtapePipeline(int $id, string $nouvelleEtape, ?array $data = null)
    {
        $opportunite = Opportunite::findOrFail($id);
        $ancienneEtape = $opportunite->etape_pipeline;

        // Définir la probabilité selon l'étape
        $probabilites = [
            'QUALIFIE' => 25,
            'PROPOSITION' => 50,
            'NEGOCIATION' => 75,
            'GAGNE' => 100,
            'PERDU' => 0,
            'STANDBY' => $opportunite->probabilite // Garder la probabilité actuelle
        ];

        $updateData = [
            'etape_pipeline' => $nouvelleEtape,
            'probabilite' => $probabilites[$nouvelleEtape] ?? $opportunite->probabilite
        ];

        if ($data) {
            $updateData = array_merge($updateData, $data);
        }

        $opportunite->update($updateData);

        HistoriqueOpportunite::log(
            $opportunite->id,
            'changement_etape',
            'etape_pipeline',
            $ancienneEtape,
            $nouvelleEtape,
            ['probabilite' => $opportunite->probabilite]
        );

        // Synchroniser avec lead si nécessaire
        if ($opportunite->lead_id) {
            $this->synchroniserMontantsLead($opportunite);
        }

        return $opportunite->fresh();
    }

    /**
     * Marquer une opportunité comme gagnée
     */
    public function gagnerOpportunite(int $id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            $opportunite = Opportunite::findOrFail($id);

            $opportunite->update([
                'etape_pipeline' => 'GAGNE',
                'probabilite' => 100,
                'date_cloture_reelle' => $data['date_cloture_reelle'] ?? now(),
                'montant_final' => $data['montant_final'] ?? $opportunite->montant_previsionnel,
            ]);

            HistoriqueOpportunite::log(
                $opportunite->id,
                'gagne',
                'etape_pipeline',
                'PROPOSITION',
                'GAGNE',
                ['montant_final' => $opportunite->montant_final]
            );

            // Synchroniser avec le lead
            if ($opportunite->lead_id) {
                $lead = $opportunite->lead;
                $lead->montant_final = $opportunite->montant_final;
                $lead->save();
            }

            // Mettre à jour les stats des concurrents perdants
            foreach ($opportunite->competitors as $competitor) {
                if ($competitor->pivot->statut !== 'Vainqueur') {
                    $competitor->incrementerDefaites();
                }
            }

            return $opportunite->fresh();
        });
    }

    /**
     * Marquer une opportunité comme perdue
     */
    public function perdreOpportunite(int $id, string $motif, ?int $competitorId = null)
    {
        return DB::transaction(function () use ($id, $motif, $competitorId) {
            $opportunite = Opportunite::findOrFail($id);

            $opportunite->update([
                'etape_pipeline' => 'PERDU',
                'probabilite' => 0,
                'date_cloture_reelle' => now(),
                'motif_perte' => $motif,
                'competitor_choisi_id' => $competitorId,
            ]);

            HistoriqueOpportunite::log(
                $opportunite->id,
                'perdu',
                'etape_pipeline',
                null,
                'PERDU',
                [
                    'motif' => $motif,
                    'competitor_id' => $competitorId
                ]
            );

            // Mettre à jour les stats du concurrent gagnant
            if ($competitorId) {
                $competitor = $opportunite->competitorChoisi;
                $competitor->incrementerVictoires($opportunite->montant_previsionnel);
            }

            return $opportunite->fresh();
        });
    }

    /**
     * Calculer le score de priorité
     */
    public function calculerScore(int $id): int
    {
        $opportunite = Opportunite::findOrFail($id);

        $score = 0;

        // Score selon le montant (max 40 points)
        if ($opportunite->montant_previsionnel >= 100000) {
            $score += 40;
        } elseif ($opportunite->montant_previsionnel >= 50000) {
            $score += 30;
        } elseif ($opportunite->montant_previsionnel >= 10000) {
            $score += 20;
        } else {
            $score += 10;
        }

        // Score selon la probabilité (max 30 points)
        $score += ($opportunite->probabilite / 100) * 30;

        // Score selon la priorité (max 20 points)
        $prioriteScores = [
            'Critique' => 20,
            'Haute' => 15,
            'Moyenne' => 10,
            'Basse' => 5,
        ];
        $score += $prioriteScores[$opportunite->priorite] ?? 10;

        // Score selon la date de clôture (max 10 points)
        $joursRestants = now()->diffInDays($opportunite->date_cloture_prevue, false);
        if ($joursRestants < 0) {
            $score += 10; // Urgent - date dépassée
        } elseif ($joursRestants < 30) {
            $score += 8;
        } elseif ($joursRestants < 90) {
            $score += 5;
        } else {
            $score += 2;
        }

        $opportunite->update(['score_priorite' => $score]);

        return $score;
    }

    /**
     * Obtenir les statistiques
     */
    public function getStatistiques(array $filters = []): array
    {
        $query = Opportunite::query();

        // Appliquer les filtres si fournis
        if (isset($filters['date_debut'])) {
            $query->where('created_at', '>=', $filters['date_debut']);
        }
        if (isset($filters['date_fin'])) {
            $query->where('created_at', '<=', $filters['date_fin']);
        }

        $total = (clone $query)->count();
        $gagnees = (clone $query)->where('etape_pipeline', 'GAGNE')->count();
        $perdues = (clone $query)->where('etape_pipeline', 'PERDU')->count();
        $actives = (clone $query)->actives()->count();

        $caTotal = (clone $query)->sum('montant_previsionnel');
        $caPondere = (clone $query)->actives()->get()->sum('montant_pondere');
        $caGagne = (clone $query)->gagnees()->sum('montant_final');
        $caPerdu = (clone $query)->perdues()->sum('montant_previsionnel');

        $tauxConversion = $total > 0 ? ($gagnees / $total) * 100 : 0;

        return [
            'total' => $total,
            'gagnees' => $gagnees,
            'perdues' => $perdues,
            'actives' => $actives,
            'ca_total' => round($caTotal, 2),
            'ca_pondere' => round($caPondere, 2),
            'ca_gagne' => round($caGagne, 2),
            'ca_perdu' => round($caPerdu, 2),
            'taux_conversion' => round($tauxConversion, 2),
        ];
    }

    /**
     * Obtenir les opportunités d'un lead
     */
    public function getOpportunitesParLead(int $leadId)
    {
        return Opportunite::where('lead_id', $leadId)
            ->with(['tiers', 'competitors'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Obtenir les opportunités d'un tiers
     */
    public function getOpportunitesParTiers(int $tiersId)
    {
        return Opportunite::where('tiers_id', $tiersId)
            ->with(['lead', 'competitors'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Ajouter un concurrent
     */
    public function ajouterCompetitor(int $opportuniteId, int $competitorId, array $pivotData = [])
    {
        $opportunite = Opportunite::findOrFail($opportuniteId);
        
        $opportunite->competitors()->attach($competitorId, array_merge([
            'date_identification' => now(),
            'statut' => 'En compétition',
        ], $pivotData));

        HistoriqueOpportunite::log(
            $opportuniteId,
            'ajout_concurrent',
            null,
            null,
            null,
            ['competitor_id' => $competitorId]
        );

        return $opportunite->fresh(['competitors']);
    }

    /**
     * Retirer un concurrent
     */
    public function retirerCompetitor(int $opportuniteId, int $competitorId)
    {
        $opportunite = Opportunite::findOrFail($opportuniteId);
        $opportunite->competitors()->detach($competitorId);

        HistoriqueOpportunite::log(
            $opportuniteId,
            'retrait_concurrent',
            null,
            null,
            null,
            ['competitor_id' => $competitorId]
        );

        return $opportunite->fresh(['competitors']);
    }

    /**
     * Mettre à jour un concurrent
     */
    public function updateCompetitor(int $opportuniteId, int $competitorId, array $pivotData)
    {
        $opportunite = Opportunite::findOrFail($opportuniteId);
        $opportunite->competitors()->updateExistingPivot($competitorId, $pivotData);

        return $opportunite->fresh(['competitors']);
    }

    /**
     * Obtenir l'historique
     */
    public function getHistorique(int $id)
    {
        return HistoriqueOpportunite::where('opportunite_id', $id)
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Synchroniser les montants avec le lead
     */
    private function synchroniserMontantsLead(Opportunite $opportunite): void
    {
        if (!$opportunite->lead_id) {
            return;
        }

        $lead = $opportunite->lead;
        
        // Synchroniser montant prévisionnel
        $lead->montant_previsionnel = $opportunite->montant_previsionnel;
        
        // Synchroniser montant final si opportunité gagnée
        if ($opportunite->etape_pipeline === 'GAGNE' && $opportunite->montant_final) {
            $lead->montant_final = $opportunite->montant_final;
        }
        
        $lead->save();
    }

    /**
     * Générer un code unique pour l'opportunité
     */
    private function generateUniqueCode(): string
    {
        $year = now()->year;
        $lastOpportunite = Opportunite::whereYear('created_at', $year)
            ->orderByDesc('id')
            ->first();
        
        $lastNumber = 0;
        if ($lastOpportunite && $lastOpportunite->code_opportunite) {
            // Extraire le numéro du code (format: OPP-2025-00123)
            preg_match('/OPP-\d{4}-(\d+)/', $lastOpportunite->code_opportunite, $matches);
            if (isset($matches[1])) {
                $lastNumber = (int) $matches[1];
            }
        }
        
        $newNumber = str_pad($lastNumber + 1, 5, '0', STR_PAD_LEFT);
        return "OPP-{$year}-{$newNumber}";
    }
}
