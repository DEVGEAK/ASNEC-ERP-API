<?php

namespace Asnec\Projet\Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProjetDataSeeder extends Seeder
{
    private int $entrepriseId = 1;
    private array $userIds    = [1, 2, 3];

    public function run(): void
    {
        $this->command->info('Seeding: module Projet...');

        // Prérequis : une entreprise et des utilisateurs doivent exister
        $entreprise = DB::table('entreprises')->first();
        if (!$entreprise) {
            $this->command->warn('ProjetDataSeeder ignoré : aucune entreprise trouvée dans la DB.');
            return;
        }
        $this->entrepriseId = $entreprise->id;

        $users = DB::table('users')->limit(3)->pluck('id')->toArray();
        if (count($users) < 1) {
            $this->command->warn('ProjetDataSeeder ignoré : aucun utilisateur trouvé dans la DB.');
            return;
        }
        // Compléter avec le premier utilisateur si moins de 3
        while (count($users) < 3) {
            $users[] = $users[0];
        }
        $this->userIds = $users;

        $this->seedProjets();

        $this->command->info('Seeding module Projet terminé.');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PROJETS
    // ─────────────────────────────────────────────────────────────────────────

    private function seedProjets(): void
    {
        $now = Carbon::now();

        // ── Projet 1 : Refonte site web ────────────────────────────────────────
        $projet1Id = DB::table('projets')->insertGetId([
            'entreprise_id'     => $this->entrepriseId,
            'parent_id'         => null,
            'created_by'        => $this->userIds[0],
            'chef_projet_id'    => $this->userIds[0],
            'type'              => 'projet',
            'code'              => 'PROJ-2026-001',
            'nom'               => 'Refonte Site Web Corporate',
            'description'       => 'Refonte complète du site web de l\'entreprise avec une nouvelle identité visuelle.',
            'statut'            => 'en_cours',
            'priorite'          => 'haute',
            'visibilite'        => 'prive',
            'date_debut_prevue' => '2026-01-15',
            'date_fin_prevue'   => '2026-06-30',
            'date_debut_reelle' => '2026-01-20',
            'budget_estime'     => 5000000,
            'budget_consomme'   => 1200000,
            'avancement'        => 35,
            'couleur'           => '#1E40AF',
            'est_publique'      => false,
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);

        // ── Projet 2 : Application mobile ─────────────────────────────────────
        $projet2Id = DB::table('projets')->insertGetId([
            'entreprise_id'     => $this->entrepriseId,
            'parent_id'         => null,
            'created_by'        => $this->userIds[0],
            'chef_projet_id'    => $this->userIds[1],
            'type'              => 'projet',
            'code'              => 'PROJ-2026-002',
            'nom'               => 'Application Mobile Client',
            'description'       => 'Développement d\'une application mobile iOS/Android pour les clients.',
            'statut'            => 'planifie',
            'priorite'          => 'normale',
            'visibilite'        => 'prive',
            'date_debut_prevue' => '2026-04-01',
            'date_fin_prevue'   => '2026-12-31',
            'budget_estime'     => 12000000,
            'budget_consomme'   => 0,
            'avancement'        => 0,
            'couleur'           => '#065F46',
            'est_publique'      => false,
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);

        // ── Feuille de route liée au Projet 1 ─────────────────────────────────
        $fdr1Id = DB::table('projets')->insertGetId([
            'entreprise_id'     => $this->entrepriseId,
            'parent_id'         => $projet1Id,
            'created_by'        => $this->userIds[0],
            'chef_projet_id'    => $this->userIds[0],
            'type'              => 'feuille_route',
            'code'              => 'FDR-2026-001',
            'nom'               => 'Roadmap Q1-Q2 2026 — Site Web',
            'description'       => 'Planification détaillée des livrables pour la refonte du site web.',
            'statut'            => 'en_cours',
            'priorite'          => 'haute',
            'visibilite'        => 'prive',
            'date_debut_prevue' => '2026-01-15',
            'date_fin_prevue'   => '2026-06-30',
            'avancement'        => 35,
            'couleur'           => '#7C3AED',
            'est_publique'      => false,
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);

        $this->seedMembres($projet1Id, $projet2Id);
        $this->seedEtiquettes($projet1Id, $projet2Id);
        $this->seedPhases($projet1Id, $projet2Id, $fdr1Id, $now);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // MEMBRES
    // ─────────────────────────────────────────────────────────────────────────

    private function seedMembres(int $projet1Id, int $projet2Id): void
    {
        $now = Carbon::now();

        $membres = [
            // Projet 1
            ['projet_id' => $projet1Id, 'user_id' => $this->userIds[0], 'role' => 'chef_projet',  'is_actif' => true],
            ['projet_id' => $projet1Id, 'user_id' => $this->userIds[1], 'role' => 'developpeur',  'is_actif' => true],
            ['projet_id' => $projet1Id, 'user_id' => $this->userIds[2], 'role' => 'designer',     'is_actif' => true],
            // Projet 2
            ['projet_id' => $projet2Id, 'user_id' => $this->userIds[0], 'role' => 'superviseur',  'is_actif' => true],
            ['projet_id' => $projet2Id, 'user_id' => $this->userIds[1], 'role' => 'chef_projet',  'is_actif' => true],
        ];

        foreach ($membres as $m) {
            DB::table('projets_membres')->insert(array_merge($m, [
                'joined_at'  => $now->toDateString(),
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // ÉTIQUETTES
    // ─────────────────────────────────────────────────────────────────────────

    private function seedEtiquettes(int $projet1Id, int $projet2Id): array
    {
        $now = Carbon::now();

        $etiquettes1 = [
            ['nom' => 'Frontend',    'couleur' => '#3B82F6'],
            ['nom' => 'Backend',     'couleur' => '#10B981'],
            ['nom' => 'Design',      'couleur' => '#F59E0B'],
            ['nom' => 'Urgent',      'couleur' => '#EF4444'],
            ['nom' => 'En révision', 'couleur' => '#8B5CF6'],
        ];

        $etiquettes2 = [
            ['nom' => 'iOS',         'couleur' => '#6366F1'],
            ['nom' => 'Android',     'couleur' => '#22C55E'],
            ['nom' => 'API',         'couleur' => '#F97316'],
        ];

        $ids1 = [];
        foreach ($etiquettes1 as $e) {
            $ids1[] = DB::table('projet_etiquettes')->insertGetId(array_merge($e, [
                'projet_id'  => $projet1Id,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }

        $ids2 = [];
        foreach ($etiquettes2 as $e) {
            $ids2[] = DB::table('projet_etiquettes')->insertGetId(array_merge($e, [
                'projet_id'  => $projet2Id,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }

        return ['projet1' => $ids1, 'projet2' => $ids2];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PHASES, JALONS, TÂCHES
    // ─────────────────────────────────────────────────────────────────────────

    private function seedPhases(int $projet1Id, int $projet2Id, int $fdr1Id, Carbon $now): void
    {
        // ── Phases du Projet 1 ─────────────────────────────────────────────────
        $phase1Id = DB::table('phases')->insertGetId([
            'projet_id'          => $projet1Id,
            'responsable_id'     => $this->userIds[1],
            'nom'                => 'Phase 1 — Analyse & Maquettes',
            'description'        => 'Analyse des besoins, wireframes et maquettes graphiques.',
            'ordre'              => 1,
            'statut'             => 'termine',
            'couleur'            => '#10B981',
            'date_debut_prevue'  => '2026-01-15',
            'date_fin_prevue'    => '2026-02-15',
            'date_debut_reelle'  => '2026-01-20',
            'date_fin_reelle'    => '2026-02-18',
            'created_at'         => $now,
            'updated_at'         => $now,
        ]);

        $phase2Id = DB::table('phases')->insertGetId([
            'projet_id'          => $projet1Id,
            'responsable_id'     => $this->userIds[1],
            'nom'                => 'Phase 2 — Développement',
            'description'        => 'Développement front et back du site web.',
            'ordre'              => 2,
            'statut'             => 'en_cours',
            'couleur'            => '#3B82F6',
            'date_debut_prevue'  => '2026-02-16',
            'date_fin_prevue'    => '2026-05-15',
            'date_debut_reelle'  => '2026-02-20',
            'created_at'         => $now,
            'updated_at'         => $now,
        ]);

        $phase3Id = DB::table('phases')->insertGetId([
            'projet_id'          => $projet1Id,
            'responsable_id'     => $this->userIds[0],
            'nom'                => 'Phase 3 — Tests & Déploiement',
            'description'        => 'Recette, tests UAT et mise en production.',
            'ordre'              => 3,
            'statut'             => 'planifie',
            'couleur'            => '#F59E0B',
            'date_debut_prevue'  => '2026-05-16',
            'date_fin_prevue'    => '2026-06-30',
            'created_at'         => $now,
            'updated_at'         => $now,
        ]);

        // ── Phase de la feuille de route ───────────────────────────────────────
        DB::table('phases')->insertGetId([
            'projet_id'         => $fdr1Id,
            'responsable_id'    => $this->userIds[0],
            'nom'               => 'Milestone Q1 2026',
            'description'       => 'Livrables du premier trimestre.',
            'ordre'             => 1,
            'statut'            => 'en_cours',
            'couleur'           => '#7C3AED',
            'date_debut_prevue' => '2026-01-01',
            'date_fin_prevue'   => '2026-03-31',
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);

        $this->seedJalons($projet1Id, $phase1Id, $phase2Id, $phase3Id, $now);
        $this->seedTaches($projet1Id, $phase1Id, $phase2Id, $now);
    }

    private function seedJalons(int $projetId, int $phase1Id, int $phase2Id, int $phase3Id, Carbon $now): void
    {
        DB::table('jalons')->insert([
            [
                'projet_id'     => $projetId,
                'phase_id'      => $phase1Id,
                'nom'           => 'Validation des maquettes',
                'description'   => 'Validation des maquettes par le client.',
                'date_cible'    => '2026-02-10',
                'date_atteinte' => '2026-02-12',
                'statut'        => 'atteint',
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'projet_id'   => $projetId,
                'phase_id'    => $phase2Id,
                'nom'         => 'Livraison version beta',
                'description' => 'Première version fonctionnelle du site disponible pour les tests internes.',
                'date_cible'  => '2026-04-15',
                'statut'      => 'en_attente',
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
            [
                'projet_id'   => $projetId,
                'phase_id'    => $phase3Id,
                'nom'         => 'Mise en production',
                'description' => 'Déploiement du site en production.',
                'date_cible'  => '2026-06-25',
                'statut'      => 'en_attente',
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
        ]);
    }

    private function seedTaches(int $projetId, int $phase1Id, int $phase2Id, Carbon $now): void
    {
        // ── Tâches phase 1 (terminées) ─────────────────────────────────────────
        $t1 = DB::table('taches')->insertGetId([
            'projet_id'     => $projetId,
            'phase_id'      => $phase1Id,
            'created_by'    => $this->userIds[0],
            'titre'         => 'Rédaction du cahier des charges',
            'description'   => 'Documenter les exigences fonctionnelles et techniques.',
            'statut'        => 'terminee',
            'priorite'      => 'haute',
            'date_debut'    => '2026-01-20',
            'date_echeance' => '2026-01-28',
            'duree_estimee' => 16,
            'duree_reelle'  => 14,
            'ordre'         => 1,
            'completed_at'  => '2026-01-27 17:00:00',
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);

        $t2 = DB::table('taches')->insertGetId([
            'projet_id'     => $projetId,
            'phase_id'      => $phase1Id,
            'created_by'    => $this->userIds[0],
            'titre'         => 'Création des wireframes',
            'description'   => 'Réaliser les wireframes de toutes les pages clés.',
            'statut'        => 'terminee',
            'priorite'      => 'haute',
            'date_debut'    => '2026-01-28',
            'date_echeance' => '2026-02-05',
            'duree_estimee' => 24,
            'duree_reelle'  => 22,
            'ordre'         => 2,
            'completed_at'  => '2026-02-04 16:30:00',
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);

        $t3 = DB::table('taches')->insertGetId([
            'projet_id'     => $projetId,
            'phase_id'      => $phase1Id,
            'created_by'    => $this->userIds[0],
            'titre'         => 'Maquettes graphiques haute fidélité',
            'description'   => 'Design UI complet sur Figma.',
            'statut'        => 'terminee',
            'priorite'      => 'haute',
            'date_debut'    => '2026-02-05',
            'date_echeance' => '2026-02-15',
            'duree_estimee' => 40,
            'duree_reelle'  => 38,
            'ordre'         => 3,
            'completed_at'  => '2026-02-14 18:00:00',
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);

        // ── Tâches phase 2 (en cours) ──────────────────────────────────────────
        $t4 = DB::table('taches')->insertGetId([
            'projet_id'     => $projetId,
            'phase_id'      => $phase2Id,
            'created_by'    => $this->userIds[0],
            'titre'         => 'Mise en place de l\'environnement de développement',
            'description'   => 'Configuration du serveur, CI/CD, environnements dev/staging/prod.',
            'statut'        => 'terminee',
            'priorite'      => 'haute',
            'date_debut'    => '2026-02-20',
            'date_echeance' => '2026-02-25',
            'duree_estimee' => 8,
            'duree_reelle'  => 10,
            'ordre'         => 1,
            'completed_at'  => '2026-02-26 12:00:00',
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);

        $t5 = DB::table('taches')->insertGetId([
            'projet_id'     => $projetId,
            'phase_id'      => $phase2Id,
            'created_by'    => $this->userIds[0],
            'titre'         => 'Développement de la page d\'accueil',
            'description'   => 'Intégration HTML/CSS/JS de la page d\'accueil selon la maquette.',
            'statut'        => 'en_cours',
            'priorite'      => 'haute',
            'date_debut'    => '2026-02-26',
            'date_echeance' => '2026-03-15',
            'duree_estimee' => 32,
            'ordre'         => 2,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);

        $t6 = DB::table('taches')->insertGetId([
            'projet_id'     => $projetId,
            'phase_id'      => $phase2Id,
            'created_by'    => $this->userIds[0],
            'titre'         => 'Développement des pages internes',
            'description'   => 'À propos, services, contact, blog.',
            'statut'        => 'a_faire',
            'priorite'      => 'normale',
            'date_debut'    => '2026-03-16',
            'date_echeance' => '2026-04-10',
            'duree_estimee' => 64,
            'ordre'         => 3,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);

        $t7 = DB::table('taches')->insertGetId([
            'projet_id'     => $projetId,
            'phase_id'      => $phase2Id,
            'created_by'    => $this->userIds[0],
            'titre'         => 'Intégration CMS',
            'description'   => 'Configuration du CMS pour la gestion des contenus.',
            'statut'        => 'a_faire',
            'priorite'      => 'normale',
            'date_debut'    => '2026-04-01',
            'date_echeance' => '2026-04-20',
            'duree_estimee' => 24,
            'ordre'         => 4,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);

        // Sous-tâche de t5
        DB::table('taches')->insert([
            [
                'projet_id'      => $projetId,
                'phase_id'       => $phase2Id,
                'parent_tache_id'=> $t5,
                'created_by'     => $this->userIds[1],
                'titre'          => 'Intégration du carousel hero',
                'statut'         => 'terminee',
                'priorite'       => 'normale',
                'date_echeance'  => '2026-03-05',
                'duree_estimee'  => 8,
                'duree_reelle'   => 6,
                'ordre'          => 1,
                'completed_at'   => '2026-03-04 15:00:00',
                'created_at'     => $now,
                'updated_at'     => $now,
            ],
            [
                'projet_id'      => $projetId,
                'phase_id'       => $phase2Id,
                'parent_tache_id'=> $t5,
                'created_by'     => $this->userIds[1],
                'titre'          => 'Section "Nos services" animée',
                'statut'         => 'en_cours',
                'priorite'       => 'normale',
                'date_echeance'  => '2026-03-12',
                'duree_estimee'  => 10,
                'ordre'          => 2,
                'created_at'     => $now,
                'updated_at'     => $now,
            ],
        ]);

        // ── Assignations ───────────────────────────────────────────────────────
        $assignations = [
            ['tache_id' => $t1, 'user_id' => $this->userIds[0]],
            ['tache_id' => $t2, 'user_id' => $this->userIds[2]],
            ['tache_id' => $t3, 'user_id' => $this->userIds[2]],
            ['tache_id' => $t4, 'user_id' => $this->userIds[1]],
            ['tache_id' => $t5, 'user_id' => $this->userIds[1]],
            ['tache_id' => $t6, 'user_id' => $this->userIds[1]],
            ['tache_id' => $t7, 'user_id' => $this->userIds[1]],
        ];

        foreach ($assignations as $a) {
            DB::table('taches_assignation')->insert(array_merge($a, [
                'assigned_by' => $this->userIds[0],
                'assigned_at' => $now->toDateString(),
                'created_at'  => $now,
                'updated_at'  => $now,
            ]));
        }

        // ── Dépendances ────────────────────────────────────────────────────────
        // t5 dépend de t4, t6 dépend de t5, t7 dépend de t5
        $dependances = [
            ['tache_id' => $t5, 'tache_predecesseur_id' => $t4, 'type' => 'finish_to_start'],
            ['tache_id' => $t6, 'tache_predecesseur_id' => $t5, 'type' => 'finish_to_start'],
            ['tache_id' => $t7, 'tache_predecesseur_id' => $t5, 'type' => 'start_to_start', 'decalage_jours' => 5],
        ];

        foreach ($dependances as $d) {
            DB::table('tache_dependances')->insert(array_merge([
                'decalage_jours' => 0,
            ], $d));
        }

        // ── Commentaires ───────────────────────────────────────────────────────
        $c1 = DB::table('tache_commentaires')->insertGetId([
            'tache_id'   => $t5,
            'user_id'    => $this->userIds[1],
            'contenu'    => 'J\'ai commencé l\'intégration du carousel, quelques ajustements CSS à faire.',
            'created_at' => $now->subDays(5),
            'updated_at' => $now->subDays(5),
        ]);

        DB::table('tache_commentaires')->insert([
            'tache_id'              => $t5,
            'user_id'               => $this->userIds[2],
            'parent_commentaire_id' => $c1,
            'contenu'               => 'OK, j\'ai mis à jour la charte graphique dans Figma pour faciliter l\'intégration.',
            'created_at'            => $now->subDays(4),
            'updated_at'            => $now->subDays(4),
        ]);
    }
}
