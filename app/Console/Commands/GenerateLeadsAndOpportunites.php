<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Asnec\Crm\App\Models\Lead;
use Asnec\Crm\App\Models\Opportunite;
use Asnec\Crm\App\Models\SourceLead;
use Asnec\Crm\App\Models\SecteurActiviteTiers;
use Asnec\Crm\App\Models\RaisonPerte;
use Asnec\Facades\ASNEC;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Faker\Factory as Faker;

class GenerateLeadsAndOpportunites extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'crm:generate-test-data {--count=50 : Nombre de leads à générer}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Génère des leads et opportunités de test pour visualiser les statistiques';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $count = (int) $this->option('count');
        $faker = Faker::create('fr_FR');
        
        $this->info("Génération de {$count} leads et opportunités de test...");

        // Récupérer les sources de leads existantes
        $sources = SourceLead::pluck('id')->toArray();
        $secteurs = SecteurActiviteTiers::pluck('id')->toArray();
        $raisonsPerte = RaisonPerte::where('actif', true)->pluck('id')->toArray();
        
        // Créer une raison de perte par défaut si aucune n'existe
        if (empty($raisonsPerte)) {
            $raisonPerteDefaut = RaisonPerte::create([
                'name' => 'Raison de perte par défaut',
                'description' => 'Raison de perte créée automatiquement pour les tests',
                'actif' => true,
            ]);
            $raisonsPerte = [$raisonPerteDefaut->id];
            $this->warn("Aucune raison de perte trouvée. Une raison par défaut a été créée.");
        }

        $types = ['Particulier', 'Entreprise', 'Organisation'];
        $etats = ['NOUVEAU', 'QUALIFIE', 'PROPOSITION', 'GAGNE', 'PERDU', 'STANDBY'];
        $interets = ['FAIBLE', 'MOYEN', 'ELEVE'];
        $tailles = ['1-5', '6-10', '11-20', '20-50', '51-100', '101 +'];
        
        $typesOpportunites = ['Nouveau client', 'Upsell', 'Renouvellement', 'Cross-sell'];
        $etapesPipeline = ['QUALIFIE', 'PROPOSITION', 'GAGNE', 'PERDU', 'STANDBY'];
        $priorites = ['Critique', 'Haute', 'Moyenne', 'Basse'];

        $bar = $this->output->createProgressBar($count);
        $bar->start();

        $leadsGeneres = 0;
        $opportunitesGenerees = 0;

        DB::beginTransaction();
        try {
            for ($i = 0; $i < $count; $i++) {
                // Générer un lead
                $etatLead = $faker->randomElement($etats);
                $type = $faker->randomElement($types);
                $interet = $faker->randomElement($interets);
                
                // Déterminer les dates selon l'état
                $createdAt = Carbon::now()->subDays($faker->numberBetween(1, 90));
                $dateQualifie = null;
                $dateProposition = null;
                $dateGagne = null;
                $datePerdu = null;
                $dateStandby = null;
                
                if (in_array($etatLead, ['QUALIFIE', 'PROPOSITION', 'GAGNE', 'PERDU', 'STANDBY'])) {
                    $dateQualifie = $createdAt->copy()->addDays($faker->numberBetween(1, 5));
                }
                if (in_array($etatLead, ['PROPOSITION', 'GAGNE', 'PERDU'])) {
                    $dateProposition = $dateQualifie->copy()->addDays($faker->numberBetween(1, 10));
                }
                if ($etatLead === 'GAGNE') {
                    $dateGagne = $dateProposition->copy()->addDays($faker->numberBetween(1, 15));
                }
                if ($etatLead === 'PERDU') {
                    $datePerdu = $dateProposition->copy()->addDays($faker->numberBetween(1, 15));
                }
                if ($etatLead === 'STANDBY') {
                    $dateStandby = $dateQualifie->copy()->addDays($faker->numberBetween(1, 10));
                }

                // Générer un email unique
                $email = 'test_' . $faker->unique()->numberBetween(10000, 99999) . '@example.com';

                $leadData = [
                    'code_lead_sys' => ASNEC::generateUniqueCode(
                        model: new Lead(),
                        column: 'code_lead_sys',
                        prefix: 'LED',
                        length: 10
                    ),
                    'nom_complet' => $type === 'Particulier' ? $faker->name() : null,
                    'entreprise' => $type !== 'Particulier' ? $faker->company() : null,
                    'email' => $email,
                    'telephone' => $faker->phoneNumber(),
                    'fonction' => $faker->jobTitle(),
                    'source_leads_id' => !empty($sources) ? $faker->randomElement($sources) : null,
                    'secteur_activite_id' => !empty($secteurs) ? $faker->randomElement($secteurs) : null,
                    'type' => $type,
                    'taille' => $type !== 'Particulier' ? $faker->randomElement($tailles) : null,
                    'interet' => $interet,
                    'etat_lead' => $etatLead,
                    'score' => $faker->numberBetween(0, 100),
                    'budget_estimatif' => $faker->numberBetween(10000, 500000),
                    'budget_valide' => $etatLead === 'GAGNE' ? $faker->numberBetween(10000, 500000) : null,
                    'raison_perte_id' => $etatLead === 'PERDU' && !empty($raisonsPerte) ? $faker->randomElement($raisonsPerte) : null,
                    'date_qualifie' => $dateQualifie,
                    'date_proposition' => $dateProposition,
                    'date_gagne' => $dateGagne,
                    'date_perdu' => $datePerdu,
                    'date_standby' => $dateStandby,
                    'date_derniere_interaction' => Carbon::now()->subDays($faker->numberBetween(0, 30)),
                    'nombre_relance_planifie' => $faker->numberBetween(0, 10),
                    'nombre_relance_realise' => $faker->numberBetween(0, 8),
                    'nombre_activite_planifie' => $faker->numberBetween(0, 15),
                    'nombre_activite_realise' => $faker->numberBetween(0, 12),
                    'nombre_proposition_effectuee' => $faker->numberBetween(0, 5),
                    'note_interne' => $faker->optional()->sentence(),
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ];

                $lead = Lead::create($leadData);
                $leadsGeneres++;

                // Générer une opportunité pour certains leads (environ 40%)
                if ($faker->boolean(40)) {
                    $etapePipeline = $faker->randomElement($etapesPipeline);
                    $typeOpp = $faker->randomElement($typesOpportunites);
                    
                    // Générer le code opportunité
                    $year = now()->year;
                    $lastOpportunite = Opportunite::whereYear('created_at', $year)
                        ->orderByDesc('id')
                        ->first();
                    
                    $lastNumber = 0;
                    if ($lastOpportunite && $lastOpportunite->code_opportunite) {
                        preg_match('/OPP-\d{4}-(\d+)/', $lastOpportunite->code_opportunite, $matches);
                        if (isset($matches[1])) {
                            $lastNumber = (int) $matches[1];
                        }
                    }
                    
                    $newNumber = str_pad($lastNumber + 1, 5, '0', STR_PAD_LEFT);
                    $codeOpportunite = "OPP-{$year}-{$newNumber}";

                    $probabilite = match($etapePipeline) {
                        'QUALIFIE' => 25,
                        'PROPOSITION' => 50,
                        'GAGNE' => 100,
                        'PERDU' => 0,
                        'STANDBY' => $faker->numberBetween(25, 50),
                        default => 25
                    };

                    // Calculer les dates de manière cohérente
                    $dateCreation = $lead->created_at ?? Carbon::now()->subDays($faker->numberBetween(1, 90));
                    $dateCreationCarbon = Carbon::parse($dateCreation);
                    
                    // Date de clôture prévue (toujours après la création)
                    $joursAvantCloturePrevue = $faker->numberBetween(30, 180);
                    $dateCloturePrevue = $dateCreationCarbon->copy()->addDays($joursAvantCloturePrevue);
                    
                    // Pour GAGNE et PERDU, la date de clôture réelle doit être après la création
                    // Elle peut être avant ou après la date prévue, mais toujours après la création
                    $dateClotureReelle = null;
                    if (in_array($etapePipeline, ['GAGNE', 'PERDU'])) {
                        // Minimum 1 jour après la création, maximum 180 jours après
                        $joursApresCreation = $faker->numberBetween(1, 180);
                        $dateClotureReelle = $dateCreationCarbon->copy()->addDays($joursApresCreation);
                        
                        // S'assurer que la date de clôture réelle est bien après la création
                        if ($dateClotureReelle->lte($dateCreationCarbon)) {
                            $dateClotureReelle = $dateCreationCarbon->copy()->addDays(1);
                        }
                    }

                    $opportuniteData = [
                        'code_opportunite' => $codeOpportunite,
                        'nom_opportunite' => "Opportunité - " . ($lead->entreprise ?? $lead->nom_complet),
                        'lead_id' => $lead->id,
                        'tiers_id' => null,
                        'type_opportunite' => $typeOpp,
                        'date_creation' => $dateCreationCarbon->format('Y-m-d H:i:s'),
                        'date_cloture_prevue' => $dateCloturePrevue->format('Y-m-d'),
                        'date_cloture_reelle' => $dateClotureReelle ? $dateClotureReelle->format('Y-m-d') : null,
                        'etape_pipeline' => $etapePipeline,
                        'probabilite' => $probabilite,
                        'budget_estimatif' => $lead->budget_estimatif,
                        'budget_final' => $etapePipeline === 'GAGNE' ? ($lead->budget_valide ?? $lead->budget_estimatif) : null,
                        'raison_perte_id' => $etapePipeline === 'PERDU' && !empty($raisonsPerte) ? $faker->randomElement($raisonsPerte) : null,
                        'priorite' => $faker->randomElement($priorites),
                        'score_priorite' => $faker->numberBetween(0, 100),
                        'motif_perte' => $etapePipeline === 'PERDU' ? $faker->sentence() : null,
                        'description' => $faker->optional()->paragraph(),
                        'created_at' => $dateCreationCarbon,
                        'updated_at' => $dateCreationCarbon,
                    ];

                    Opportunite::create($opportuniteData);
                    $opportunitesGenerees++;
                }

                $bar->advance();
            }

            DB::commit();
            $bar->finish();
            $this->newLine();
            $this->info("✅ Génération terminée avec succès !");
            $this->info("   - {$leadsGeneres} leads générés");
            $this->info("   - {$opportunitesGenerees} opportunités générées");

        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("❌ Erreur lors de la génération : " . $e->getMessage());
            $this->error($e->getTraceAsString());
            return 1;
        }

        return 0;
    }
}
