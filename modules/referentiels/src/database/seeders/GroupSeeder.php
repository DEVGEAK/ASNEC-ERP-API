<?php

namespace Asnec\Referentiels\database\seeders;

use Asnec\Referentiels\App\Models\Group;
use Illuminate\Database\Seeder;

class GroupSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $groups = [
            ['name' => 'Médécin spécialiste', 'description' => 'Groupe des médécin spécialiste', 'code_group_sys' => 'MED-SPEC'], // 1
            ['name' => 'Médécin généraliste', 'description' => 'Groupe des médécin généraliste', 'code_group_sys' => 'MED-GENE'], // 2
            ['name' => 'Infirmier', 'description' => 'Groupe des infirmiers', 'code_group_sys' => 'INF-001'], // 3
            ['name' => 'Sage-femme', 'description' => 'Groupe des sage-femmes', 'code_group_sys' => 'SAG-FEM'], // 4
            ['name' => 'Pharmacien', 'description' => 'Groupe des pharmaciens', 'code_group_sys' => 'PHA-001'], // 5
            ['name' => 'Laborantin', 'description' => 'Groupe des laborantins', 'code_group_sys' => 'LAB-001'], // 6
            ['name' => 'Radiologue', 'description' => 'Groupe des radiologues', 'code_group_sys' => 'RAD-001'], // 7
            ['name' => 'Anesthésiste', 'description' => 'Groupe des anesthésistes', 'code_group_sys' => 'ANE-001'], // 8
            ['name' => 'Chirurgien', 'description' => 'Groupe des chirurgiens', 'code_group_sys' => 'CHI-001'], // 9
            ['name' => 'Gynécologue', 'description' => 'Groupe des gynécologues', 'code_group_sys' => 'GYN-001'], // 10
            ['name' => 'Pédiatre', 'description' => 'Groupe des pédiatres', 'code_group_sys' => 'PED-001'], // 11
            ['name' => 'Ophtalmologue', 'description' => 'Groupe des ophtalmologues', 'code_group_sys' => 'OPH-001'], // 12
            ['name' => 'Dentiste', 'description' => 'Groupe des dentistes', 'code_group_sys' => 'DEN-001'], // 13
            ['name' => 'Kinésithérapeute', 'description' => 'Groupe des kinésithérapeutes', 'code_group_sys' => 'KIN-001'], // 14
            ['name' => 'Psychologue', 'description' => 'Groupe des psychologues', 'code_group_sys' => 'PSY-001'], // 15
            ['name' => 'Sociologue', 'description' => 'Groupe des sociologues', 'code_group_sys' => 'SOC-001'], // 16
            ['name' => 'Epidémiologiste', 'description' => 'Groupe des épidémiologistes', 'code_group_sys' => 'EPI-001'], // 17
            ['name' => 'Biostatisticien', 'description' => 'Groupe des biostatisticiens', 'code_group_sys' => 'BIO-STA'], // 18
            ['name' => 'Chercheur', 'description' => 'Groupe des chercheurs', 'code_group_sys' => 'CHE-001'], // 19
        ];

        foreach ($groups as $group) {
            Group::create($group);
        }
    }
}
