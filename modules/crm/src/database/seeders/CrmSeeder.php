<?php

namespace Asnec\Crm\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;

class CrmSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('🌱 Début du seeding du module CRM...');

        // Ordre d'exécution important pour respecter les dépendances
        $this->seedSourceLeads();
        $this->seedSecteurActivitesTiers();
        $this->seedTypeActivitesTiers();
        $this->seedTypeRelanceTiers();
        $this->seedTypeNoteTiers();
        $this->seedObjetRelances();
        $this->seedPays();
        $this->seedVilles();
        $this->seedLeads();
        $this->seedLeadsAgents();
        $this->seedNotes();
        $this->seedSuiviRelancesTiers();
        $this->seedActiviteCrm();
        $this->seedLeadContacts();
        $this->seedHistoriqueLeads();

        $this->command->info('✅ Seeding du module CRM terminé avec succès!');
    }

    private function seedSourceLeads(): void
    {
        $this->command->info('  📌 Seeding: source_leads');

        $sources = [
            ['name' => 'Site Web', 'description' => 'Leads générés depuis le site web'],
            ['name' => 'Réseaux Sociaux', 'description' => 'Facebook, LinkedIn, Twitter, Instagram'],
            ['name' => 'Référencement Naturel (SEO)', 'description' => 'Recherche Google organique'],
            ['name' => 'Publicité Google Ads', 'description' => 'Campagnes PPC Google'],
            ['name' => 'Publicité Facebook Ads', 'description' => 'Campagnes publicitaires Facebook'],
            ['name' => 'Email Marketing', 'description' => 'Campagnes emailing'],
            ['name' => 'Salon Professionnel', 'description' => 'Événements et salons'],
            ['name' => 'Recommandation', 'description' => 'Recommandation client'],
            ['name' => 'Prospection Téléphonique', 'description' => 'Appels sortants'],
            ['name' => 'Partenariat', 'description' => 'Via des partenaires commerciaux'],
        ];

        foreach ($sources as $index => $source) {
            DB::table('source_leads')->insert([
                'code_source_lead_sys' => 'SRC_' . Str::upper(Str::slug($source['name'], '_')),
                'code_source_lead' => 'SRC-' . str_pad($index + 1, 3, '0', STR_PAD_LEFT),
                'name' => $source['name'],
                'slug' => Str::slug($source['name']),
                'description' => $source['description'],
                'status' => true,
                'created_by' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->command->info('    ✓ ' . count($sources) . ' sources de leads créées');
    }

    private function seedSecteurActivitesTiers(): void
    {
        $this->command->info('  📌 Seeding: secteur_activites_tiers');

        $secteurs = [
            ['name' => 'Technologies de l\'information', 'description' => 'IT, Software, Cloud'],
            ['name' => 'Santé et médical', 'description' => 'Hôpitaux, cliniques, laboratoires'],
            ['name' => 'Finance et assurance', 'description' => 'Banques, assurances, fintech'],
            ['name' => 'Commerce et distribution', 'description' => 'Retail, e-commerce, distribution'],
            ['name' => 'Industrie manufacturière', 'description' => 'Production, fabrication'],
            ['name' => 'Construction et immobilier', 'description' => 'BTP, promotion immobilière'],
            ['name' => 'Éducation et formation', 'description' => 'Écoles, universités, centres de formation'],
            ['name' => 'Transport et logistique', 'description' => 'Transport, livraison, supply chain'],
            ['name' => 'Hôtellerie et restauration', 'description' => 'Hôtels, restaurants, cafés'],
            ['name' => 'Services professionnels', 'description' => 'Conseil, audit, juridique'],
            ['name' => 'Énergie et environnement', 'description' => 'Énergies renouvelables, environnement'],
            ['name' => 'Télécommunications', 'description' => 'Opérateurs, équipementiers'],
        ];

        foreach ($secteurs as $index => $secteur) {
            DB::table('secteur_activites_tiers')->insert([
                'code_secteur_activite_tiers_sys' => 'SEC_' . Str::upper(Str::slug($secteur['name'], '_')),
                'code_secteur_activite_tiers' => 'SEC-' . str_pad($index + 1, 3, '0', STR_PAD_LEFT),
                'name' => $secteur['name'],
                'slug' => Str::slug($secteur['name']),
                'description' => $secteur['description'],
                'status' => true,
                'created_by' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->command->info('    ✓ ' . count($secteurs) . ' secteurs d\'activité créés');
    }

    private function seedTypeActivitesTiers(): void
    {
        $this->command->info('  📌 Seeding: type_activites_tiers');

        $types = [
            ['name' => 'Appel téléphonique', 'description' => 'Appel entrant ou sortant'],
            ['name' => 'Réunion', 'description' => 'Réunion physique ou virtuelle'],
            ['name' => 'Présentation commerciale', 'description' => 'Démonstration produit/service'],
            ['name' => 'Visite client', 'description' => 'Visite sur site client'],
            ['name' => 'Email', 'description' => 'Échange par email'],
            ['name' => 'Rendez-vous', 'description' => 'Rendez-vous planifié'],
            ['name' => 'Webinaire', 'description' => 'Séminaire en ligne'],
            ['name' => 'Formation', 'description' => 'Session de formation'],
        ];

        foreach ($types as $index => $type) {
            DB::table('type_activites_tiers')->insert([
                'code_type_activite_tiers_sys' => 'TYP_ACT_' . Str::upper(Str::slug($type['name'], '_')),
                'code_type_activite_tiers' => 'ACT-' . str_pad($index + 1, 3, '0', STR_PAD_LEFT),
                'name' => $type['name'],
                'slug' => Str::slug($type['name']),
                'description' => $type['description'],
                'status' => true,
                'created_by' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->command->info('    ✓ ' . count($types) . ' types d\'activités créés');
    }

    private function seedTypeRelanceTiers(): void
    {
        $this->command->info('  📌 Seeding: type_relance_tiers');

        $types = [
            ['name' => 'Relance commerciale', 'description' => 'Suivi commercial régulier'],
            ['name' => 'Relance devis', 'description' => 'Suivi de devis envoyé'],
            ['name' => 'Relance paiement', 'description' => 'Rappel de paiement'],
            ['name' => 'Relance renouvellement', 'description' => 'Renouvellement contrat/abonnement'],
        ];

        foreach ($types as $index => $type) {
            DB::table('type_relance_tiers')->insert([
                'code_type_relance_tiers_sys' => 'TYP_REL_' . Str::upper(Str::slug($type['name'], '_')),
                'code_type_relance_tiers' => 'REL-' . str_pad($index + 1, 3, '0', STR_PAD_LEFT),
                'name' => $type['name'],
                'slug' => Str::slug($type['name']),
                'description' => $type['description'],
                'status' => true,
                'created_by' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->command->info('    ✓ ' . count($types) . ' types de relance créés');
    }

    private function seedTypeNoteTiers(): void
    {
        $this->command->info('  📌 Seeding: type_note_tiers');

        $types = [
            ['name' => 'Note générale', 'description' => 'Note d\'information générale'],
            ['name' => 'Note de suivi', 'description' => 'Suivi des actions'],
            ['name' => 'Note importante', 'description' => 'Information importante'],
            ['name' => 'Compte-rendu', 'description' => 'Compte-rendu de réunion/appel'],
        ];

        foreach ($types as $index => $type) {
            DB::table('type_note_tiers')->insert([
                'code_type_note_tiers_sys' => 'TYP_NOTE_' . Str::upper(Str::slug($type['name'], '_')),
                'code_type_note_tiers' => 'NOTE-' . str_pad($index + 1, 3, '0', STR_PAD_LEFT),
                'name' => $type['name'],
                'slug' => Str::slug($type['name']),
                'description' => $type['description'],
                'status' => true,
                'created_by' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->command->info('    ✓ ' . count($types) . ' types de note créés');
    }

    private function seedObjetRelances(): void
    {
        $this->command->info('  📌 Seeding: objet_relances');

        $objets = [
            ['name' => 'Suivi de devis', 'description' => 'Relance après envoi de devis'],
            ['name' => 'Prise de nouvelles', 'description' => 'Contact de courtoisie'],
            ['name' => 'Présentation produit', 'description' => 'Proposition de démonstration'],
            ['name' => 'Renouvellement contrat', 'description' => 'Échéance contrat approchant'],
            ['name' => 'Feedback satisfaction', 'description' => 'Recueil de satisfaction client'],
        ];

        foreach ($objets as $objet) {
            DB::table('objet_relances')->insert([
                'name' => $objet['name'],
                'description' => $objet['description'],
                'actif' => true,
                'created_by' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->command->info('    ✓ ' . count($objets) . ' objets de relance créés');
    }

    private function seedPays(): void
    {
        $this->command->info('  📌 Seeding: pays');

        $pays = [
            ['name' => 'France', 'code' => 'FR'],
            ['name' => 'Belgique', 'code' => 'BE'],
            ['name' => 'Suisse', 'code' => 'CH'],
            ['name' => 'Canada', 'code' => 'CA'],
            ['name' => 'Luxembourg', 'code' => 'LU'],
        ];

        foreach ($pays as $p) {
            DB::table('pays')->insert([
                'code_pays_sys' => 'PAYS_' . $p['code'],
                'code_pays' => $p['code'],
                'name' => $p['name'],
                'slug' => Str::slug($p['name']),
                'status' => true,
                'created_by' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->command->info('    ✓ ' . count($pays) . ' pays créés');
    }

    private function seedVilles(): void
    {
        $this->command->info('  📌 Seeding: villes');

        $villes = [
            // France
            ['name' => 'Paris', 'pays' => 'FR'],
            ['name' => 'Lyon', 'pays' => 'FR'],
            ['name' => 'Marseille', 'pays' => 'FR'],
            ['name' => 'Toulouse', 'pays' => 'FR'],
            ['name' => 'Nice', 'pays' => 'FR'],
            // Belgique
            ['name' => 'Bruxelles', 'pays' => 'BE'],
            ['name' => 'Anvers', 'pays' => 'BE'],
            // Suisse
            ['name' => 'Genève', 'pays' => 'CH'],
            ['name' => 'Zurich', 'pays' => 'CH'],
        ];

        foreach ($villes as $index => $ville) {
            $paysId = DB::table('pays')->where('code_pays', $ville['pays'])->value('id');
            
            DB::table('villes')->insert([
                'code_ville_sys' => 'VILLE_' . Str::upper(Str::slug($ville['name'], '_')),
                'code_ville' => 'VIL-' . str_pad($index + 1, 3, '0', STR_PAD_LEFT),
                'name' => $ville['name'],
                'slug' => Str::slug($ville['name']),
                'pays_id' => $paysId,
                'status' => true,
                'created_by' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->command->info('    ✓ ' . count($villes) . ' villes créées');
    }

    private function seedLeads(): void
    {
        $this->command->info('  📌 Seeding: leads');

        $prenoms = ['Jean', 'Marie', 'Pierre', 'Sophie', 'Luc', 'Emma', 'Thomas', 'Julie', 'Alexandre', 'Camille'];
        $noms = ['Dupont', 'Martin', 'Bernard', 'Dubois', 'Thomas', 'Robert', 'Richard', 'Petit', 'Durand', 'Leroy'];
        $entreprises = ['TechCorp', 'InnoSolutions', 'Digital Services', 'Business Plus', 'Smart Company', 'Global Trade', 'Premium Services', 'Expert Consulting', 'Future Tech', 'Success Group'];
        $fonctions = ['Directeur Général', 'Responsable Commercial', 'Chef de Projet', 'Directeur Marketing', 'Responsable Achats'];
        $tailles = ['TPE', 'PME', 'ETI', 'GE'];
        $interets = ['FAIBLE', 'MOYEN', 'ELEVE'];
        $etats = ['NOUVEAU', 'QUALIFIE', 'PROPOSITION', 'GAGNE', 'PERDU', 'STANDBY'];

        $sourceIds = DB::table('source_leads')->pluck('id')->toArray();
        $secteurIds = DB::table('secteur_activites_tiers')->pluck('id')->toArray();

        for ($i = 1; $i <= 50; $i++) {
            $prenom = $prenoms[array_rand($prenoms)];
            $nom = $noms[array_rand($noms)];
            $entreprise = $entreprises[array_rand($entreprises)] . ' ' . $i;

            DB::table('leads')->insert([
                'code_lead_sys' => 'LEAD-' . str_pad($i, 6, '0', STR_PAD_LEFT),
                'nom_complet' => $prenom . ' ' . $nom,
                'entreprise' => $entreprise,
                'email' => strtolower($prenom . '.' . $nom . $i . '@' . Str::slug($entreprise) . '.com'),
                'telephone' => '+33' . rand(600000000, 699999999),
                'fonction' => $fonctions[array_rand($fonctions)],
                'source_leads_id' => $sourceIds[array_rand($sourceIds)],
                'secteur_activite_id' => $secteurIds[array_rand($secteurIds)],
                'taille' => $tailles[array_rand($tailles)],
                'interet' => $interets[array_rand($interets)],
                'etat_lead' => $etats[array_rand($etats)],
                'score' => rand(0, 100),
                'note_interne' => 'Lead généré automatiquement pour test',
                'date_derniere_interaction' => Carbon::now()->subDays(rand(0, 30)),
                'created_by' => 1,
                'created_at' => Carbon::now()->subDays(rand(1, 60)),
                'updated_at' => now(),
            ]);
        }

        $this->command->info('    ✓ 50 leads créés');
    }

    private function seedLeadsAgents(): void
    {
        $this->command->info('  📌 Seeding: leads_agents');

        $leadIds = DB::table('leads')->pluck('id')->toArray();
        $agentIds = DB::table('users')->where('agent_id', '!=', null)->pluck('id')->take(5)->toArray();

        if (empty($agentIds)) {
            $this->command->warn('    ⚠ Aucun agent trouvé, skip leads_agents');
            return;
        }

        $count = 0;
        foreach ($leadIds as $leadId) {
            // Assigner 1 à 3 agents par lead
            $nombreAgents = rand(1, min(3, count($agentIds)));
            
            // Mélanger et prendre des agents uniques
            $shuffledAgents = $agentIds;
            shuffle($shuffledAgents);
            $agentsAssignes = array_slice($shuffledAgents, 0, $nombreAgents);

            foreach ($agentsAssignes as $agentId) {
                // Vérifier si l'assignation existe déjà
                $exists = DB::table('leads_agents')
                    ->where('lead_id', $leadId)
                    ->where('agent_id', $agentId)
                    ->exists();

                if (!$exists) {
                    DB::table('leads_agents')->insert([
                        'lead_id' => $leadId,
                        'agent_id' => $agentId,
                        'date_assignation' => now()->subDays(rand(1, 30)),
                        'actif' => true,
                        'note' => 'Assignation automatique',
                        'created_by' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $count++;
                }
            }
        }

        $this->command->info('    ✓ ' . $count . ' assignations leads-agents créées');
    }

    private function seedNotes(): void
    {
        $this->command->info('  📌 Seeding: notes');

        $leadIds = DB::table('leads')->pluck('id')->take(20)->toArray();
        
        $titres = [
            'Premier contact établi',
            'Intérêt confirmé',
            'Besoin de suivi',
            'Rendez-vous planifié',
            'Devis envoyé',
            'Feedback positif',
            'Points à clarifier',
        ];

        $contenus = [
            'Contact téléphonique très positif. Client intéressé par notre offre.',
            'Email de confirmation envoyé. En attente de retour.',
            'Réunion productive. Besoins bien identifiés.',
            'Client demande des informations complémentaires sur les tarifs.',
            'Présentation effectuée avec succès. Client satisfait.',
        ];

        $count = 0;
        foreach ($leadIds as $leadId) {
            $nombreNotes = rand(1, 3);
            for ($i = 0; $i < $nombreNotes; $i++) {
                DB::table('notes')->insert([
                    'titre' => $titres[array_rand($titres)],
                    'contenu' => $contenus[array_rand($contenus)],
                    'lead_id' => $leadId,
                    'created_by' => 1,
                    'created_at' => Carbon::now()->subDays(rand(1, 30)),
                    'updated_at' => now(),
                ]);
                $count++;
            }
        }

        $this->command->info('    ✓ ' . $count . ' notes créées');
    }

    private function seedSuiviRelancesTiers(): void
    {
        $this->command->info('  📌 Seeding: suivi_relances_tiers');

        $leadIds = DB::table('leads')->pluck('id')->take(15)->toArray();
        $objetRelanceIds = DB::table('objet_relances')->pluck('id')->toArray();

        $priorites = ['BASSE', 'NORMALE', 'HAUTE', 'URGENTE'];
        $statuts = ['PLANIFIE', 'REALISE', 'REPORTE', 'ANNULE'];
        $canaux = ['TEL', 'EMAIL', 'SMS', 'COURRIER', 'VISITE'];

        $count = 0;
        foreach ($leadIds as $leadId) {
            $nombreRelances = rand(1, 2);
            for ($i = 0; $i < $nombreRelances; $i++) {
                $datePrevue = Carbon::now()->addDays(rand(-10, 20));
                $statut = $statuts[array_rand($statuts)];

                DB::table('suivi_relances_tiers')->insert([
                    'lead_id' => $leadId,
                    'objet_relance_id' => $objetRelanceIds[array_rand($objetRelanceIds)],
                    'priorite' => $priorites[array_rand($priorites)],
                    'statut' => $statut,
                    'date_prevue' => $datePrevue,
                    'date_realisee' => $statut === 'REALISE' ? $datePrevue : null,
                    'prochaine_relance' => $statut === 'REALISE' ? $datePrevue->copy()->addDays(7) : null,
                    'canal_communication' => $canaux[array_rand($canaux)],
                    'contenu_echange' => 'Échange concernant le suivi commercial',
                    'resultat_obtenu' => $statut === 'REALISE' ? 'Contact réussi, client intéressé' : null,
                    'created_by' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $count++;
            }
        }

        $this->command->info('    ✓ ' . $count . ' relances créées');
    }

    private function seedActiviteCrm(): void
    {
        $this->command->info('  📌 Seeding: activite_crm');

        $leadIds = DB::table('leads')->pluck('id')->take(15)->toArray();
        $typeActiviteIds = DB::table('type_activites_tiers')->pluck('id')->toArray();

        $statuts = ['PLANIFIE', 'EN_COURS', 'TERMINE', 'ANNULE'];
        $priorites = ['BASSE', 'NORMALE', 'HAUTE', 'URGENTE'];
        $lieux = ['Bureau client', 'Nos locaux', 'Visioconférence', 'Téléphone'];

        $count = 0;
        foreach ($leadIds as $leadId) {
            $nombreActivites = rand(1, 3);
            for ($i = 0; $i < $nombreActivites; $i++) {
                $dateDebut = Carbon::now()->addDays(rand(-15, 15))->setTime(rand(8, 17), 0);
                $dateFin = $dateDebut->copy()->addHours(rand(1, 3));

                DB::table('activite_crm')->insert([
                    'lead_id' => $leadId,
                    'type_activites_tiers_id' => $typeActiviteIds[array_rand($typeActiviteIds)],
                    'titre' => 'Activité commerciale - Lead #' . $leadId,
                    'description' => 'Activité planifiée dans le cadre du suivi commercial',
                    'statut' => $statuts[array_rand($statuts)],
                    'priorite' => $priorites[array_rand($priorites)],
                    'date_debut' => $dateDebut,
                    'date_fin' => $dateFin,
                    'date_echeance' => $dateDebut->copy()->addDays(1),
                    'lieu' => $lieux[array_rand($lieux)],
                    'created_by' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $count++;
            }
        }

        $this->command->info('    ✓ ' . $count . ' activités CRM créées');
    }

    private function seedLeadContacts(): void
    {
        $this->command->info('  📌 Seeding: lead_contacts');

        $leadIds = DB::table('leads')->pluck('id')->take(20)->toArray();
        
        $prenoms = ['Jean', 'Marie', 'Pierre', 'Sophie', 'Luc', 'Emma', 'Thomas', 'Julie'];
        $noms = ['Dupont', 'Martin', 'Bernard', 'Dubois', 'Thomas', 'Robert'];
        $fonctions = ['Directeur Commercial', 'Responsable Achats', 'Chef de Projet', 'Directeur Technique'];

        $count = 0;
        foreach ($leadIds as $leadId) {
            $nombreContacts = rand(1, 2);
            for ($i = 0; $i < $nombreContacts; $i++) {
                $prenom = $prenoms[array_rand($prenoms)];
                $nom = $noms[array_rand($noms)];

                DB::table('lead_contacts')->insert([
                    'lead_id' => $leadId,
                    'nom' => $nom,
                    'prenom' => $prenom,
                    'email' => strtolower($prenom . '.' . $nom . '@contact-lead' . $leadId . '.com'),
                    'telephone' => '+33' . rand(600000000, 699999999),
                    'fonction' => $fonctions[array_rand($fonctions)],
                    'principal' => $i === 0, // Premier contact = principal
                    'created_by' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $count++;
            }
        }

        $this->command->info('    ✓ ' . $count . ' contacts de leads créés');
    }

    private function seedHistoriqueLeads(): void
    {
        $this->command->info('  📌 Seeding: historique_leads');

        $leadIds = DB::table('leads')->pluck('id')->take(10)->toArray();

        $actions = [
            ['type' => 'lead_created', 'description' => 'Lead créé'],
            ['type' => 'status_changed', 'description' => 'État changé de NOUVEAU à QUALIFIE'],
            ['type' => 'note_added', 'description' => 'Note ajoutée'],
            ['type' => 'contact_added', 'description' => 'Contact ajouté'],
            ['type' => 'agent_assigned', 'description' => 'Agent assigné au lead'],
        ];

        $count = 0;
        foreach ($leadIds as $leadId) {
            $nombreActions = rand(3, 5);
            for ($i = 0; $i < $nombreActions; $i++) {
                $action = $actions[array_rand($actions)];
                
                DB::table('historique_leads')->insert([
                    'lead_id' => $leadId,
                    'user_id' => 1,
                    'action_type' => $action['type'],
                    'entity_type' => null,
                    'entity_id' => null,
                    'description' => $action['description'],
                    'metadata' => json_encode(['user' => 'System', 'auto_generated' => true]),
                    'created_at' => Carbon::now()->subDays(rand(1, 30)),
                    'updated_at' => now(),
                ]);
                $count++;
            }
        }

        $this->command->info('    ✓ ' . $count . ' entrées d\'historique créées');
    }
}
