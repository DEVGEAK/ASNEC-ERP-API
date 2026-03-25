<?php

namespace Asnec\Projet\Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder de démonstration pour la vue Roadmap Gantt.
 *
 * Crée un projet "ERP Platform 2026" avec :
 *   - 5 phases couvrant Jan → Oct 2026
 *   - 20 tâches réparties avec date_debut + date_echeance
 *   - 10 jalons de phase (diamants sur les barres)
 *   - 5 jalons globaux sans phase (drapeaux au-dessus de l'axe)
 *
 * Usage : php artisan db:seed --class="Asnec\Projet\Database\Seeders\RoadmapDemoSeeder"
 */
class RoadmapDemoSeeder extends Seeder
{
    private int   $entrepriseId = 1;
    private array $userIds      = [1, 2, 3];

    public function run(): void
    {
        $this->command->info('Seeding: RoadmapDemo...');

        // ── Nettoyage idempotent ───────────────────────────────────────────────
        $existing = DB::table('projets')
            ->where('entreprise_id', $this->entrepriseId)
            ->where('code', 'PROJ-2026-ERP')
            ->first();

        if ($existing) {
            $projetIds = DB::table('projets')
                ->where('entreprise_id', $this->entrepriseId)
                ->where(fn ($q) => $q->where('id', $existing->id)->orWhere('parent_id', $existing->id))
                ->pluck('id');

            $tacheIds = DB::table('taches')->whereIn('projet_id', $projetIds)->pluck('id');
            DB::table('taches_assignation')->whereIn('tache_id', $tacheIds)->delete();
            DB::table('tache_dependances')->whereIn('tache_id', $tacheIds)->delete();
            DB::table('taches')->whereIn('projet_id', $projetIds)->delete();
            DB::table('jalons')->whereIn('projet_id', $projetIds)->delete();
            DB::table('phases')->whereIn('projet_id', $projetIds)->delete();
            DB::table('projets_membres')->whereIn('projet_id', $projetIds)->delete();
            DB::table('projets')->whereIn('id', $projetIds)->delete();

            $this->command->info('  -> Donnees existantes supprimees.');
        }

        $now = Carbon::now();

        // ── Projet principal ───────────────────────────────────────────────────
        $projetId = DB::table('projets')->insertGetId([
            'entreprise_id'     => $this->entrepriseId,
            'parent_id'         => null,
            'created_by'        => $this->userIds[0],
            'chef_projet_id'    => $this->userIds[0],
            'type'              => 'projet',
            'code'              => 'PROJ-2026-ERP',
            'nom'               => 'ERP Platform — Déploiement 2026',
            'description'       => 'Déploiement complet de la plateforme ERP ASNEC : comptabilité, RH, ventes, achats et reporting. Projet structuré en 5 phases de janvier à octobre 2026.',
            'statut'            => 'en_cours',
            'priorite'          => 'urgente',
            'visibilite'        => 'equipe',
            'date_debut_prevue' => '2026-01-05',
            'date_fin_prevue'   => '2026-10-31',
            'date_debut_reelle' => '2026-01-08',
            'budget_estime'     => 45000000,
            'budget_consomme'   => 12500000,
            'avancement'        => 28,
            'couleur'           => '#1E3A5F',
            'est_publique'      => false,
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);

        // ── Membres ────────────────────────────────────────────────────────────
        $membres = [
            ['user_id' => $this->userIds[0], 'role' => 'chef_projet'],
            ['user_id' => $this->userIds[1], 'role' => 'membre'],
            ['user_id' => $this->userIds[2], 'role' => 'membre'],
        ];
        foreach ($membres as $m) {
            DB::table('projets_membres')->insertOrIgnore([
                'projet_id'  => $projetId,
                'user_id'    => $m['user_id'],
                'role'       => $m['role'],
                'date_ajout' => '2026-01-05',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // ── Jalons globaux (sans phase → drapeaux au-dessus de l'axe) ──────────
        DB::table('jalons')->insert([
            [
                'projet_id'   => $projetId,
                'phase_id'    => null,
                'nom'         => 'Kick-off projet',
                'description' => 'Réunion de lancement officiel avec toutes les parties prenantes.',
                'date_cible'  => '2026-01-08',
                'date_atteinte' => '2026-01-08',
                'statut'      => 'atteint',
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
            [
                'projet_id'   => $projetId,
                'phase_id'    => null,
                'nom'         => 'Revue architecturale',
                'description' => 'Validation de l\'architecture technique par le DSI.',
                'date_cible'  => '2026-02-14',
                'date_atteinte' => '2026-02-17',
                'statut'      => 'atteint',
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
            [
                'projet_id'   => $projetId,
                'phase_id'    => null,
                'nom'         => 'Comité de pilotage Q1',
                'description' => 'Bilan du premier trimestre — avancement vs planning.',
                'date_cible'  => '2026-03-28',
                'date_atteinte' => null,
                'statut'      => 'manque',
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
            [
                'projet_id'   => $projetId,
                'phase_id'    => null,
                'nom'         => 'Comité de pilotage Q2',
                'description' => 'Bilan mi-parcours — décisions sur le périmètre final.',
                'date_cible'  => '2026-06-30',
                'date_atteinte' => null,
                'statut'      => 'en_attente',
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
            [
                'projet_id'   => $projetId,
                'phase_id'    => null,
                'nom'         => 'Go-live ERP complet',
                'description' => 'Mise en production de tous les modules — fin de projet.',
                'date_cible'  => '2026-10-20',
                'date_atteinte' => null,
                'statut'      => 'en_attente',
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
        ]);

        // ── Phases & contenu ───────────────────────────────────────────────────
        $this->seedPhase1($projetId, $now);
        $this->seedPhase2($projetId, $now);
        $this->seedPhase3($projetId, $now);
        $this->seedPhase4($projetId, $now);
        $this->seedPhase5($projetId, $now);

        $this->command->info('  → Projet "' . 'ERP Platform — Déploiement 2026' . '" créé (id: ' . $projetId . ')');
        $this->command->info('RoadmapDemo seeding terminé.');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PHASE 1 — Cadrage & Architecture  (Jan → Fév 2026) — TERMINÉE
    // ─────────────────────────────────────────────────────────────────────────

    private function seedPhase1(int $projetId, Carbon $now): void
    {
        $phaseId = DB::table('phases')->insertGetId([
            'projet_id'         => $projetId,
            'responsable_id'    => $this->userIds[0],
            'nom'               => 'Cadrage & Architecture',
            'description'       => 'Analyse des besoins métier, définition de l\'architecture technique et POC des modules critiques.',
            'ordre'             => 1,
            'statut'            => 'terminee',
            'couleur'           => '#10B981',
            'date_debut_prevue' => '2026-01-05',
            'date_fin_prevue'   => '2026-02-20',
            'date_debut_reelle' => '2026-01-08',
            'date_fin_reelle'   => '2026-02-21',
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);

        // Tâches
        $this->insertTache($projetId, $phaseId, 1, [
            'titre'         => 'Analyse des besoins métier',
            'statut'        => 'terminee',
            'priorite'      => 'urgente',
            'date_debut'    => '2026-01-08',
            'date_echeance' => '2026-01-20',
            'duree_estimee' => 32,
            'duree_reelle'  => 28,
            'completed_at'  => '2026-01-19 17:00:00',
        ], $now);

        $this->insertTache($projetId, $phaseId, 2, [
            'titre'         => 'Architecture technique SI',
            'statut'        => 'terminee',
            'priorite'      => 'urgente',
            'date_debut'    => '2026-01-15',
            'date_echeance' => '2026-02-05',
            'duree_estimee' => 40,
            'duree_reelle'  => 42,
            'completed_at'  => '2026-02-06 15:00:00',
        ], $now);

        $this->insertTache($projetId, $phaseId, 3, [
            'titre'         => 'POC module comptabilité',
            'statut'        => 'terminee',
            'priorite'      => 'haute',
            'date_debut'    => '2026-01-22',
            'date_echeance' => '2026-02-12',
            'duree_estimee' => 24,
            'duree_reelle'  => 20,
            'completed_at'  => '2026-02-10 12:00:00',
        ], $now);

        $this->insertTache($projetId, $phaseId, 4, [
            'titre'         => 'Rédaction du cahier des charges',
            'statut'        => 'terminee',
            'priorite'      => 'haute',
            'date_debut'    => '2026-02-05',
            'date_echeance' => '2026-02-18',
            'duree_estimee' => 16,
            'duree_reelle'  => 16,
            'completed_at'  => '2026-02-18 18:00:00',
        ], $now);

        // Jalons de phase
        DB::table('jalons')->insert([
            [
                'projet_id'     => $projetId,
                'phase_id'      => $phaseId,
                'nom'           => 'CDC validé',
                'date_cible'    => '2026-01-22',
                'date_atteinte' => '2026-01-22',
                'statut'        => 'atteint',
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'projet_id'     => $projetId,
                'phase_id'      => $phaseId,
                'nom'           => 'Architecture approuvée',
                'date_cible'    => '2026-02-10',
                'date_atteinte' => '2026-02-12',
                'statut'        => 'atteint',
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PHASE 2 — Module Comptabilité  (Fév → Avr 2026) — EN COURS
    // ─────────────────────────────────────────────────────────────────────────

    private function seedPhase2(int $projetId, Carbon $now): void
    {
        $phaseId = DB::table('phases')->insertGetId([
            'projet_id'         => $projetId,
            'responsable_id'    => $this->userIds[1],
            'nom'               => 'Module Comptabilité',
            'description'       => 'Développement du module comptabilité : plan comptable, journaux, écritures, rapports et clôture d\'exercice.',
            'ordre'             => 2,
            'statut'            => 'en_cours',
            'couleur'           => '#3B82F6',
            'date_debut_prevue' => '2026-02-16',
            'date_fin_prevue'   => '2026-04-30',
            'date_debut_reelle' => '2026-02-18',
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);

        $this->insertTache($projetId, $phaseId, 1, [
            'titre'         => 'Plan comptable & paramétrages',
            'statut'        => 'terminee',
            'priorite'      => 'urgente',
            'date_debut'    => '2026-02-18',
            'date_echeance' => '2026-03-05',
            'duree_estimee' => 24,
            'duree_reelle'  => 22,
            'completed_at'  => '2026-03-04 16:00:00',
        ], $now);

        $this->insertTache($projetId, $phaseId, 2, [
            'titre'         => 'Saisie & validation des écritures',
            'statut'        => 'en_cours',
            'priorite'      => 'haute',
            'date_debut'    => '2026-03-01',
            'date_echeance' => '2026-03-28',
            'duree_estimee' => 40,
        ], $now);

        $this->insertTache($projetId, $phaseId, 3, [
            'titre'         => 'Rapports financiers (bilan, CR)',
            'statut'        => 'en_cours',
            'priorite'      => 'haute',
            'date_debut'    => '2026-03-15',
            'date_echeance' => '2026-04-10',
            'duree_estimee' => 32,
        ], $now);

        $this->insertTache($projetId, $phaseId, 4, [
            'titre'         => 'Clôture d\'exercice & lettrage',
            'statut'        => 'a_faire',
            'priorite'      => 'normale',
            'date_debut'    => '2026-04-01',
            'date_echeance' => '2026-04-25',
            'duree_estimee' => 20,
        ], $now);

        DB::table('jalons')->insert([
            [
                'projet_id'     => $projetId,
                'phase_id'      => $phaseId,
                'nom'           => 'Beta comptabilité',
                'date_cible'    => '2026-03-20',
                'date_atteinte' => null,
                'statut'        => 'manque',
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'projet_id'   => $projetId,
                'phase_id'    => $phaseId,
                'nom'         => 'Recette client compta',
                'date_cible'  => '2026-04-18',
                'date_atteinte' => null,
                'statut'      => 'en_attente',
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PHASE 3 — Module RH & Paie  (Mar → Mai 2026) — EN COURS
    // ─────────────────────────────────────────────────────────────────────────

    private function seedPhase3(int $projetId, Carbon $now): void
    {
        $phaseId = DB::table('phases')->insertGetId([
            'projet_id'         => $projetId,
            'responsable_id'    => $this->userIds[2],
            'nom'               => 'Module RH & Paie',
            'description'       => 'Gestion des employés, calcul de la paie, congés, absences et déclarations sociales.',
            'ordre'             => 3,
            'statut'            => 'en_cours',
            'couleur'           => '#F59E0B',
            'date_debut_prevue' => '2026-03-02',
            'date_fin_prevue'   => '2026-05-31',
            'date_debut_reelle' => '2026-03-05',
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);

        $this->insertTache($projetId, $phaseId, 1, [
            'titre'         => 'Gestion des employés & organigramme',
            'statut'        => 'terminee',
            'priorite'      => 'haute',
            'date_debut'    => '2026-03-05',
            'date_echeance' => '2026-03-22',
            'duree_estimee' => 24,
            'duree_reelle'  => 20,
            'completed_at'  => '2026-03-21 17:00:00',
        ], $now);

        $this->insertTache($projetId, $phaseId, 2, [
            'titre'         => 'Moteur de calcul de la paie',
            'statut'        => 'en_cours',
            'priorite'      => 'urgente',
            'date_debut'    => '2026-03-18',
            'date_echeance' => '2026-04-15',
            'duree_estimee' => 48,
        ], $now);

        $this->insertTache($projetId, $phaseId, 3, [
            'titre'         => 'Congés, absences & planning',
            'statut'        => 'a_faire',
            'priorite'      => 'normale',
            'date_debut'    => '2026-04-07',
            'date_echeance' => '2026-05-02',
            'duree_estimee' => 32,
        ], $now);

        $this->insertTache($projetId, $phaseId, 4, [
            'titre'         => 'Déclarations sociales (CNSS, IR)',
            'statut'        => 'a_faire',
            'priorite'      => 'haute',
            'date_debut'    => '2026-04-20',
            'date_echeance' => '2026-05-25',
            'duree_estimee' => 24,
        ], $now);

        DB::table('jalons')->insert([
            [
                'projet_id'   => $projetId,
                'phase_id'    => $phaseId,
                'nom'         => 'Paie pilote (mois test)',
                'date_cible'  => '2026-04-05',
                'date_atteinte' => null,
                'statut'      => 'en_attente',
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
            [
                'projet_id'   => $projetId,
                'phase_id'    => $phaseId,
                'nom'         => 'Livraison RH v1',
                'date_cible'  => '2026-05-20',
                'date_atteinte' => null,
                'statut'      => 'en_attente',
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PHASE 4 — Module Ventes & CRM  (Mai → Juil 2026) — À VENIR
    // ─────────────────────────────────────────────────────────────────────────

    private function seedPhase4(int $projetId, Carbon $now): void
    {
        $phaseId = DB::table('phases')->insertGetId([
            'projet_id'         => $projetId,
            'responsable_id'    => $this->userIds[1],
            'nom'               => 'Module Ventes & CRM',
            'description'       => 'Gestion des clients, devis, factures, relances et suivi commercial.',
            'ordre'             => 4,
            'statut'            => 'a_venir',
            'couleur'           => '#8B5CF6',
            'date_debut_prevue' => '2026-05-04',
            'date_fin_prevue'   => '2026-07-25',
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);

        $this->insertTache($projetId, $phaseId, 1, [
            'titre'         => 'Gestion des tiers (clients & prospects)',
            'statut'        => 'a_faire',
            'priorite'      => 'haute',
            'date_debut'    => '2026-05-04',
            'date_echeance' => '2026-05-25',
            'duree_estimee' => 20,
        ], $now);

        $this->insertTache($projetId, $phaseId, 2, [
            'titre'         => 'Devis & factures automatisés',
            'statut'        => 'a_faire',
            'priorite'      => 'haute',
            'date_debut'    => '2026-05-20',
            'date_echeance' => '2026-06-20',
            'duree_estimee' => 40,
        ], $now);

        $this->insertTache($projetId, $phaseId, 3, [
            'titre'         => 'Pipeline commercial & relances',
            'statut'        => 'a_faire',
            'priorite'      => 'normale',
            'date_debut'    => '2026-06-10',
            'date_echeance' => '2026-07-10',
            'duree_estimee' => 28,
        ], $now);

        $this->insertTache($projetId, $phaseId, 4, [
            'titre'         => 'Tableaux de bord commerciaux',
            'statut'        => 'a_faire',
            'priorite'      => 'normale',
            'date_debut'    => '2026-07-01',
            'date_echeance' => '2026-07-22',
            'duree_estimee' => 16,
        ], $now);

        DB::table('jalons')->insert([
            [
                'projet_id'   => $projetId,
                'phase_id'    => $phaseId,
                'nom'         => 'Demo Ventes v1',
                'date_cible'  => '2026-06-15',
                'date_atteinte' => null,
                'statut'      => 'en_attente',
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
            [
                'projet_id'   => $projetId,
                'phase_id'    => $phaseId,
                'nom'         => 'Go-live Ventes',
                'date_cible'  => '2026-07-20',
                'date_atteinte' => null,
                'statut'      => 'en_attente',
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PHASE 5 — Tests & Déploiement  (Juil → Oct 2026) — À VENIR
    // ─────────────────────────────────────────────────────────────────────────

    private function seedPhase5(int $projetId, Carbon $now): void
    {
        $phaseId = DB::table('phases')->insertGetId([
            'projet_id'         => $projetId,
            'responsable_id'    => $this->userIds[0],
            'nom'               => 'Tests & Déploiement',
            'description'       => 'Tests d\'intégration bout en bout, recette UAT avec les équipes métier, formation et mise en production.',
            'ordre'             => 5,
            'statut'            => 'a_venir',
            'couleur'           => '#EF4444',
            'date_debut_prevue' => '2026-07-27',
            'date_fin_prevue'   => '2026-10-20',
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);

        $this->insertTache($projetId, $phaseId, 1, [
            'titre'         => 'Tests d\'intégration inter-modules',
            'statut'        => 'a_faire',
            'priorite'      => 'urgente',
            'date_debut'    => '2026-07-27',
            'date_echeance' => '2026-08-25',
            'duree_estimee' => 56,
        ], $now);

        $this->insertTache($projetId, $phaseId, 2, [
            'titre'         => 'Recette UAT avec les équipes métier',
            'statut'        => 'a_faire',
            'priorite'      => 'urgente',
            'date_debut'    => '2026-08-17',
            'date_echeance' => '2026-09-20',
            'duree_estimee' => 48,
        ], $now);

        $this->insertTache($projetId, $phaseId, 3, [
            'titre'         => 'Formation des utilisateurs finaux',
            'statut'        => 'a_faire',
            'priorite'      => 'haute',
            'date_debut'    => '2026-09-07',
            'date_echeance' => '2026-09-30',
            'duree_estimee' => 32,
        ], $now);

        $this->insertTache($projetId, $phaseId, 4, [
            'titre'         => 'Migration des données legacy',
            'statut'        => 'a_faire',
            'priorite'      => 'urgente',
            'date_debut'    => '2026-09-15',
            'date_echeance' => '2026-10-05',
            'duree_estimee' => 40,
        ], $now);

        $this->insertTache($projetId, $phaseId, 5, [
            'titre'         => 'Déploiement en production',
            'statut'        => 'a_faire',
            'priorite'      => 'urgente',
            'date_debut'    => '2026-10-06',
            'date_echeance' => '2026-10-18',
            'duree_estimee' => 16,
        ], $now);

        DB::table('jalons')->insert([
            [
                'projet_id'   => $projetId,
                'phase_id'    => $phaseId,
                'nom'         => 'Fin recette UAT',
                'date_cible'  => '2026-09-22',
                'date_atteinte' => null,
                'statut'      => 'en_attente',
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
            [
                'projet_id'   => $projetId,
                'phase_id'    => $phaseId,
                'nom'         => 'Mise en production',
                'date_cible'  => '2026-10-12',
                'date_atteinte' => null,
                'statut'      => 'en_attente',
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // HELPERS
    // ─────────────────────────────────────────────────────────────────────────

    private function insertTache(int $projetId, int $phaseId, int $ordre, array $data, Carbon $now): int
    {
        return DB::table('taches')->insertGetId(array_merge([
            'projet_id'      => $projetId,
            'phase_id'       => $phaseId,
            'parent_tache_id'=> null,
            'created_by'     => $this->userIds[0],
            'description'    => null,
            'duree_reelle'   => null,
            'completed_at'   => null,
            'ordre'          => $ordre,
            'created_at'     => $now,
            'updated_at'     => $now,
        ], $data));
    }
}
