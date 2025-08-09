<?php

namespace Asnec\Users\database\seeders;

use Asnec\Referentiels\app\Models\Permission;
use Asnec\Referentiels\app\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $allPermissions = Permission::all();
        $permissionAdmin = $allPermissions->take(5);
        $permission_medecin = $allPermissions->take(3);

        $roleSys = Role::find(1);
        $roleAdmin = Role::find(2);
        $roleMedecin = Role::find(3);

        $roleSys->permissions()->attach($allPermissions->pluck('id'));
        $roleAdmin->permissions()->attach($permissionAdmin->pluck('id'));
        $roleMedecin->permissions()->attach($permission_medecin->pluck('id'));
    }
}
