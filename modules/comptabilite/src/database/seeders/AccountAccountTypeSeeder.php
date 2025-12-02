<?php

namespace Asnec\Comptabilite\Database\Seeders;

use Illuminate\Database\Seeder;
use Asnec\Comptabilite\App\Models\AccountAccountType;
use Illuminate\Support\Facades\DB;

class AccountAccountTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Vérifier si des types de comptes existent déjà
        if (AccountAccountType::count() > 0) {
            $this->command->info('Des types de comptes existent déjà. Seeder ignoré.');
            return;
        }

        $this->command->info('Création des types de comptes...');

        $accountTypes = [
            [
                'name' => 'Autre',
                'type' => 'other',
                'internal_group' => null,
                'include_initial_balance' => false,
                'closing_type' => 'none',
                'note' => 'Type générique pour comptes divers',
            ],
            [
                'name' => 'Clients',
                'type' => 'receivable',
                'internal_group' => 'asset',
                'include_initial_balance' => true,
                'closing_type' => 'balance',
                'note' => 'Comptes clients, lettrable',
            ],
            [
                'name' => 'Fournisseurs',
                'type' => 'payable',
                'internal_group' => 'liability',
                'include_initial_balance' => true,
                'closing_type' => 'balance',
                'note' => 'Comptes fournisseurs, lettrable',
            ],
            [
                'name' => 'Banque / Caisse',
                'type' => 'liquidity',
                'internal_group' => 'asset',
                'include_initial_balance' => true,
                'closing_type' => 'balance',
                'note' => 'Comptes de trésorerie',
            ],
            [
                'name' => 'Actif',
                'type' => 'asset',
                'internal_group' => 'asset',
                'include_initial_balance' => true,
                'closing_type' => 'balance',
                'note' => 'Comptes d\'actifs (stocks, immobilisations)',
            ],
            [
                'name' => 'Passif',
                'type' => 'liability',
                'internal_group' => 'liability',
                'include_initial_balance' => true,
                'closing_type' => 'balance',
                'note' => 'Comptes de dettes ou engagements',
            ],
            [
                'name' => 'Capitaux propres',
                'type' => 'equity',
                'internal_group' => 'equity',
                'include_initial_balance' => true,
                'closing_type' => 'balance',
                'note' => 'Capital, réserves',
            ],
            [
                'name' => 'Produits',
                'type' => 'income',
                'internal_group' => 'income',
                'include_initial_balance' => false,
                'closing_type' => 'years_results',
                'note' => 'Ventes, autres produits',
            ],
            [
                'name' => 'Charges',
                'type' => 'expense',
                'internal_group' => 'expense',
                'include_initial_balance' => false,
                'closing_type' => 'years_results',
                'note' => 'Achats, frais',
            ],
            [
                'name' => 'Hors bilan',
                'type' => 'off_balance',
                'internal_group' => 'off_balance',
                'include_initial_balance' => false,
                'closing_type' => 'none',
                'note' => 'Engagements hors bilan',
            ],
        ];

        foreach ($accountTypes as $accountType) {
            DB::table('account_account_type')->insert(array_merge($accountType, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }

        $this->command->info('✅ ' . count($accountTypes) . ' type(s) de compte(s) créé(s) avec succès !');
    }
}

