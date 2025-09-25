<?php

namespace Asnec\Referentiels\database\seeders;

use Asnec\Referentiels\App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $donnees = [
            //groups groupes
            ["name" => "Gestion des groupes", "slug" => "menu-group", "status" => 1, "parent" => null, "module_id" => 9, "code_permission_sys" => "USR-GRP-MENU"], // 1
            ["name" => "Liste des groupes", "slug" => "list-group", "status" => 1, "parent" => 1, "module_id" => 9, "code_permission_sys" => "USR-GRP-LIST"], // 2
            ["name" => "Ajout des groupes", "slug" => "create-group", "status" => 1, "parent" => 1, "module_id" => 9, "code_permission_sys" => "USR-GRP-CREATE"], // 3
            ["name" => "Modification des groupes", "slug" => "update-group", "status" => 1, "parent" => 1, "module_id" => 9, "code_permission_sys" => "USR-GRP-UPDATE"], // 4
            ["name" => "Suppression des groupes", "slug" => "delete-group", "status" => 1, "parent" => 1, "module_id" => 9, "code_permission_sys" => "USR-GRP-DELETE"], // 5
            ["name" => "Affichage des groupes", "slug" => "show-group", "status" => 1, "parent" => 1, "module_id" => 9, "code_permission_sys" => "USR-GRP-SHOW"], // 6

            //users utilisateurs
            ["name" => "Gestion des utilisateurs", "slug" => "menu-user", "status" => 1, "parent" => null, "module_id" => 9, "code_permission_sys" => "USR-USER-MENU"], // 7
            ["name" => "Liste des utilisateurs", "slug" => "list-user", "status" => 1, "parent" => 7, "module_id" => 9, "code_permission_sys" => "USR-USER-LIST"], // 8
            ["name" => "Ajout des utilisateurs", "slug" => "create-user", "status" => 1, "parent" => 7, "module_id" => 9, "code_permission_sys" => "USR-USER-CREATE"], // 9
            ["name" => "Modification des utilisateurs", "slug" => "update-user", "status" => 1, "parent" => 7, "module_id" => 9, "code_permission_sys" => "USR-USER-UPDATE"], // 10
            ["name" => "Suppression des utilisateurs", "slug" => "delete-user", "status" => 1, "parent" => 7, "module_id" => 9, "code_permission_sys" => "USR-USER-DELETE"], // 11
            ["name" => "Affichage des utilisateurs", "slug" => "show-user", "status" => 1, "parent" => 7, "module_id" => 9, "code_permission_sys" => "USR-USER-SHOW"], // 12

            //roles roles
            ["name" => "Gestion des rôles", "slug" => "menu-role", "status" => 1, "parent" => null, "module_id" => 9, "code_permission_sys" => "USR-ROLE-MENU"], // 13
            ["name" => "Liste des rôles", "slug" => "list-role", "status" => 1, "parent" => 13, "module_id" => 9, "code_permission_sys" => "USR-ROLE-LIST"], // 14
            ["name" => "Ajout des rôles", "slug" => "create-role", "status" => 1, "parent" => 13, "module_id" => 9, "code_permission_sys" => "USR-ROLE-CREATE"], // 15
            ["name" => "Modification des rôles", "slug" => "update-role", "status" => 1, "parent" => 13, "module_id" => 9, "code_permission_sys" => "USR-ROLE-UPDATE"], // 16
            ["name" => "Suppression des rôles", "slug" => "delete-role", "status" => 1, "parent" => 13, "module_id" => 9, "code_permission_sys" => "USR-ROLE-DELETE"], // 17
            ["name" => "Affichage des rôles", "slug" => "show-role", "status" => 1, "parent" => 13, "module_id" => 9, "code_permission_sys" => "USR-ROLE-SHOW"], // 18

            //permissions permissions
            ["name" => "Gestion des permissions", "slug" => "menu-permission", "status" => 1, "parent" => null, "module_id" => 9, "code_permission_sys" => "USR-PERM-MENU"], // 19
            ["name" => "Liste des permissions", "slug" => "list-permission", "status" => 1, "parent" => 19, "module_id" => 9, "code_permission_sys" => "USR-PERM-LIST"], // 20
            
            // ajouts divers
            ["name" => "Permissions Admin", "slug" => "menu-admin", "status" => 1, "parent" => null, "module_id" => 16, "code_permission_sys" => "GEN-DASH-ADM"],//21
            ["name" => "Dashboard SIC", "slug" => "dash-sic", "status" => 1, "parent" => 21, "module_id" => 16, "code_permission_sys" => "GEN-DASH-SIC"],//22
            ["name" => "Administration système", "slug" => "admin-system", "status" => 1, "parent" => 21, "module_id" => 16, "code_permission_sys" => "ADM-SYS"],//23
            ["name" => "Administration référentiel", "slug" => "admin-referentiel", "status" => 1, "parent" => 21, "module_id" => 16, "code_permission_sys" => "ADM-REF"],//24
        ];

        foreach ($donnees as $fonc) {
            Permission::create($fonc);
        }
    }
}
