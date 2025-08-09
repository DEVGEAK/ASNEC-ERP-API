<?php

namespace Asnec\Referentiels\database\seeders;

use Asnec\Referentiels\App\Models\MotifUrgence;
use Illuminate\Database\Seeder;

class MotifUrgenceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $motifsUrgence = [
            ['name' => 'Accident de la route', 'description' => 'Urgence suite à un accident de circulation', 'code_motif_urgence_sys' => 'MOU-ACC-001'],
            ['name' => 'Crise cardiaque', 'description' => 'Infarctus du myocarde ou douleur thoracique aiguë', 'code_motif_urgence_sys' => 'MOU-CAR-001'],
            ['name' => 'AVC (Accident Vasculaire Cérébral)', 'description' => 'Urgence neurologique majeure', 'code_motif_urgence_sys' => 'MOU-AVC-001'],
            ['name' => 'Détresse respiratoire', 'description' => 'Difficulté respiratoire sévère', 'code_motif_urgence_sys' => 'MOU-RES-001'],
            ['name' => 'Hémorragie massive', 'description' => 'Saignement important nécessitant intervention immédiate', 'code_motif_urgence_sys' => 'MOU-HEM-001'],
            ['name' => 'Intoxication', 'description' => 'Empoisonnement ou surdosage médicamenteux', 'code_motif_urgence_sys' => 'MOU-INT-001'],
            ['name' => 'Crise convulsive', 'description' => 'Épilepsie ou convulsions généralisées', 'code_motif_urgence_sys' => 'MOU-CON-001'],
            ['name' => 'Brûlure grave', 'description' => 'Brûlure du 2ème ou 3ème degré étendue', 'code_motif_urgence_sys' => 'MOU-BRU-001'],
            ['name' => 'Choc anaphylactique', 'description' => 'Réaction allergique sévère', 'code_motif_urgence_sys' => 'MOU-ANA-001'],
            ['name' => 'Traumatisme crânien', 'description' => 'Blessure à la tête avec perte de conscience', 'code_motif_urgence_sys' => 'MOU-CRA-001'],
            ['name' => 'Urgence obstétricale', 'description' => 'Complications lors de la grossesse ou accouchement', 'code_motif_urgence_sys' => 'MOU-OBS-001'],
            ['name' => 'Crise psychiatrique', 'description' => 'Urgence en santé mentale', 'code_motif_urgence_sys' => 'MOU-PSY-001'],
            ['name' => 'Hypoglycémie sévère', 'description' => 'Chute brutale du taux de sucre dans le sang', 'code_motif_urgence_sys' => 'MOU-HYP-001'],
            ['name' => 'Urgence chirurgicale', 'description' => 'Nécessite une intervention chirurgicale immédiate', 'code_motif_urgence_sys' => 'MOU-CHI-001'],
        ];

        foreach ($motifsUrgence as $motif) {
            MotifUrgence::create($motif);
        }
    }
}
