<?php

namespace Asnec\Comptabilite\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Asnec\Comptabilite\App\Models\ModesReglement;
use Asnec\Comptabilite\App\Models\JournalComptable;

class ModesReglementSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (!Schema::hasTable('modes_reglement')) {
            $this->command->warn('La table modes_reglement n\'existe pas. Veuillez exécuter les migrations d\'abord.');
            return;
        }

        // Récupérer les journaux comptables disponibles pour les associer
        $journaux = collect();
        if (Schema::hasTable('journaux_comptables')) {
            $journaux = JournalComptable::where('actif', true)->get();
        }

        // Journal pour les paiements en espèces (Caisse)
        $journalCaisse = $journaux->first(function ($j) {
            return $j->type_journal === 'CAISSE';
        }) ?? $journaux->first(function ($j) {
            return stripos($j->code, 'CAISSE') !== false;
        }) ?? null;

        // Journal pour les paiements bancaires (Banque)
        $journalBanque = $journaux->first(function ($j) {
            return $j->type_journal === 'BANQUE';
        }) ?? $journaux->first(function ($j) {
            return stripos($j->code, 'BANQUE') !== false || stripos($j->code, 'BANK') !== false;
        }) ?? null;

        // Journal pour les paiements divers
        $journalDivers = $journaux->first(function ($j) {
            return $j->type_journal === 'DIVERS';
        }) ?? $journaux->first() ?? null;

        $modesReglement = [
            [
                'code' => 'MR000001',
                'name' => 'Espèces',
                'type' => 'Espèces',
                'delai_encaissement' => 0, // Immédiat
                'frais_fixe' => 0,
                'frais_commission' => 0,
                'status' => 'actif',
                'journal_id' => $journalCaisse?->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'MR000002',
                'name' => 'Chèque',
                'type' => 'Chèque',
                'delai_encaissement' => 3, // 3 jours pour l'encaissement
                'frais_fixe' => 0,
                'frais_commission' => 0,
                'status' => 'actif',
                'journal_id' => $journalBanque?->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'MR000003',
                'name' => 'Virement bancaire',
                'type' => 'Virement',
                'delai_encaissement' => 1, // 1 jour
                'frais_fixe' => 0,
                'frais_commission' => 0,
                'status' => 'actif',
                'journal_id' => $journalBanque?->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'MR000004',
                'name' => 'Carte bancaire',
                'type' => 'Carte bancaire',
                'delai_encaissement' => 2, // 2 jours
                'frais_fixe' => 0,
                'frais_commission' => 0.025, // 2.5% de commission
                'status' => 'actif',
                'journal_id' => $journalBanque?->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'MR000005',
                'name' => 'Mobile Money',
                'type' => 'Mobile Money',
                'delai_encaissement' => 0, // Immédiat
                'frais_fixe' => 0,
                'frais_commission' => 0.02, // 2% de commission
                'status' => 'actif',
                'journal_id' => $journalDivers?->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'MR000006',
                'name' => 'Traite',
                'type' => 'Traite',
                'delai_encaissement' => 30, // 30 jours
                'frais_fixe' => 0,
                'frais_commission' => 0,
                'status' => 'actif',
                'journal_id' => $journalBanque?->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'MR000007',
                'name' => 'Lettre de change',
                'type' => 'Lettre de change',
                'delai_encaissement' => 60, // 60 jours
                'frais_fixe' => 0,
                'frais_commission' => 0,
                'status' => 'actif',
                'journal_id' => $journalBanque?->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        foreach ($modesReglement as $mode) {
            // Vérifier si le mode de règlement existe déjà (par code)
            $existing = ModesReglement::where('code', $mode['code'])->first();
            
            if (!$existing) {
                ModesReglement::create($mode);
                $this->command->info("Mode de règlement créé : {$mode['name']} ({$mode['code']})");
            } else {
                // Mettre à jour si le journal_id n'est pas défini
                if (!$existing->journal_id && $mode['journal_id']) {
                    $existing->update(['journal_id' => $mode['journal_id']]);
                    $this->command->info("Mode de règlement mis à jour : {$mode['name']} (journal_id ajouté)");
                } else {
                    $this->command->line("Mode de règlement déjà existant : {$mode['name']} ({$mode['code']})");
                }
            }
        }

        $this->command->info('Seeder des modes de règlement terminé avec succès.');
    }
}

