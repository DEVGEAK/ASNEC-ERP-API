<?php

namespace Asnec\Referentiels\database\seeders;

use Asnec\Referentiels\App\Models\Module;
use Illuminate\Database\Seeder;

class ModuleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $modules = [
            [
                'libelle' => 'dépense',
                'slug' => 'depense',
                'code_module_sys' => 'DEP001'
            ], // 1
            [
                'libelle' => 'recette',
                'slug' => 'recette',
                'code_module_sys' => 'REC001'
            ], // 2
            [
                'libelle' => 'comptabilité',
                'slug' => 'comptabilite',
                'code_module_sys' => 'CPT001'
            ], // 3
            [
                'libelle' => 'budgétaire',
                'slug' => 'budgetaire',
                'code_module_sys' => 'BDG001'
            ], // 4
            [
                'libelle' => 'consultation-externe',
                'slug' => 'consultation-externe',
                'code_module_sys' => 'CEX001'
            ], // 5
            [
                'libelle' => 'gestion de rendez-vous',
                'slug' => 'gestion-rendez-vous',
                'code_module_sys' => 'GRV001'
            ], // 6
            [
                'libelle' => 'hospitalisation',
                'slug' => 'hospitalisation',
                'code_module_sys' => 'HOS001'
            ], // 7
            [
                'libelle' => 'caisse',
                'slug' => 'caisse',
                'code_module_sys' => 'CAI001'
            ], // 8
            [
                'libelle' => 'utilisateurs',
                'slug' => 'users',
                'code_module_sys' => 'USR001'
            ], // 9
            [
                'libelle' => 'pharmacie',
                'slug' => 'pharmacie',
                'code_module_sys' => 'PHA001'
            ], // 10
            [
                'libelle' => 'laboratoire',
                'slug' => 'laboratoire',
                'code_module_sys' => 'LAB001'
            ], // 11
            [
                'libelle' => 'ressources humaines',
                'slug' => 'ressources-humaines',
                'code_module_sys' => 'RH001'
            ], // 12
            [
                'libelle' => 'stock et inventaire',
                'slug' => 'stock-inventaire',
                'code_module_sys' => 'STK001'
            ], // 13
            [
                'libelle' => 'gynecologie',
                'slug' => 'gynecologie',
                'code_module_sys' => 'GYN001'
            ], // 14
            [
                'libelle' => 'urgences',
                'slug' => 'urgences',
                'code_module_sys' => 'URG001'
            ], // 15
            [
                'libelle' => 'Administration',
                'slug' => 'administration',
                'code_module_sys' => 'ADM001'
            ], // 16
        ];

        foreach ($modules as $data) {
            Module::create($data);
        }
    }
}
