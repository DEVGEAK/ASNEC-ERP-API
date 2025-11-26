<?php

namespace Asnec\Crm\Database\Seeders;

use Illuminate\Database\Seeder;
use Asnec\Crm\App\Models\CrmParametre;
use Illuminate\Support\Facades\DB;

class CrmParametreSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Désactiver toutes les configurations existantes
        DB::table('crm_parametres')->update(['is_active' => false]);

        // Créer une configuration par défaut
        CrmParametre::create([
            // Couleurs pour les leads - Niveau d'intérêt
            'lead_interet_eleve_couleur' => '#10b981',  // green-500
            'lead_interet_moyen_couleur' => '#f97316',  // orange-500
            'lead_interet_faible_couleur' => '#3b82f6', // blue-500

            // Couleurs pour les opportunités - Priorité
            'opportunite_priorite_critique_couleur' => '#ef4444', // red-500
            'opportunite_priorite_haute_couleur' => '#f97316',     // orange-500
            'opportunite_priorite_moyenne_couleur' => '#3b82f6',   // blue-500
            'opportunite_priorite_basse_couleur' => '#6b7280',     // gray-500

            // Métadonnées
            'is_active' => true,
            'created_by' => 1,
            'updated_by' => 1,
        ]);

        $this->command->info('✅ Paramètres CRM créés avec succès !');
        $this->command->info('🎨 Couleurs configurées :');
        $this->command->info('   Leads - Intérêt Élevé: Vert (#10b981)');
        $this->command->info('   Leads - Intérêt Moyen: Orange (#f97316)');
        $this->command->info('   Leads - Intérêt Faible: Bleu (#3b82f6)');
        $this->command->info('   Opportunités - Priorité Critique: Rouge (#ef4444)');
        $this->command->info('   Opportunités - Priorité Haute: Orange (#f97316)');
        $this->command->info('   Opportunités - Priorité Moyenne: Bleu (#3b82f6)');
        $this->command->info('   Opportunités - Priorité Basse: Gris (#6b7280)');
    }
}
