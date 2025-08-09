<?php

namespace Asnec\Referentiels\database\seeders;

use Asnec\Referentiels\App\Models\MotifReference;
use Illuminate\Database\Seeder;

class MotifReferenceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $motifsReference = [
            ['name' => 'Consultation spécialisée', 'description' => 'Référence vers un médecin spécialiste', 'code_motif_reference_sys' => 'MOR-SPE-002'],
            ['name' => 'Examens complémentaires', 'description' => 'Nécessité d\'examens approfondis (scanner, IRM, etc.)', 'code_motif_reference_sys' => 'MOR-EXA-001'],
            ['name' => 'Chirurgie programmée', 'description' => 'Intervention chirurgicale planifiée', 'code_motif_reference_sys' => 'MOR-CHI-001'],
            ['name' => 'Hospitalisation', 'description' => 'Admission pour surveillance ou traitement prolongé', 'code_motif_reference_sys' => 'MOR-HOS-001'],
            ['name' => 'Soins intensifs', 'description' => 'Transfert en réanimation ou soins intensifs', 'code_motif_reference_sys' => 'MOR-REA-001'],
            ['name' => 'Dialyse', 'description' => 'Traitement par dialyse', 'code_motif_reference_sys' => 'MOR-DIA-001'],
            ['name' => 'Rééducation', 'description' => 'Kinésithérapie et rééducation fonctionnelle', 'code_motif_reference_sys' => 'MOR-REE-001'],
            ['name' => 'Évacuation sanitaire', 'description' => 'Transfert vers un centre de référence', 'code_motif_reference_sys' => 'MOR-EVA-001'],
        ];

        foreach ($motifsReference as $motif) {
            MotifReference::create($motif);
        }
    }
}
