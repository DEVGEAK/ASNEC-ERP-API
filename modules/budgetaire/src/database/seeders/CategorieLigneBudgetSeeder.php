<?php

namespace Asnec\Budgetaire\database\seeders;

use Asnec\Budgetaire\App\Models\CategorieLigneBudgetaire;
use Asnec\Budgetaire\App\Models\ClasseLigneBudgetaire;
use Illuminate\Database\Seeder;

class CategorieLigneBudgetSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run()
    {
        // Classe 6 - Charges
        $classe6 = ClasseLigneBudgetaire::where('libelle', 'Classe 6 - Charges')->first();
        $categories6 = [
            ['libelle' => '60 - Achats consommés', 'classe_lignes_budgetaire_id' => $classe6->id],
            ['libelle' => '61 - Services extérieurs', 'classe_lignes_budgetaire_id' => $classe6->id],
            ['libelle' => '62 - Autres services extérieurs', 'classe_lignes_budgetaire_id' => $classe6->id],
            ['libelle' => '64 - Charges de personnel', 'classe_lignes_budgetaire_id' => $classe6->id],
            ['libelle' => '65 - Autres charges de gestion courante', 'classe_lignes_budgetaire_id' => $classe6->id],
        ];

        // Classe 7 - Produits
        $classe7 = ClasseLigneBudgetaire::where('libelle', 'Classe 7 - Produits')->first();
        $categories7 = [
            ['libelle' => '70 - Ventes de biens et services produits', 'classe_lignes_budgetaire_id' => $classe7->id],
            ['libelle' => '71 - Subventions d\'exploitation', 'classe_lignes_budgetaire_id' => $classe7->id],
            ['libelle' => '73 - Transferts de charges d\'exploitation', 'classe_lignes_budgetaire_id' => $classe7->id],
            ['libelle' => '75 - Autres produits de gestion courante', 'classe_lignes_budgetaire_id' => $classe7->id],
        ];

        $allCategories = array_merge($categories6, $categories7);

        foreach ($allCategories as $category) {
            CategorieLigneBudgetaire::create($category);
        }
    }
}
