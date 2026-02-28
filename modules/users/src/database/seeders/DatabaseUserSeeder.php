<?php

namespace Asnec\Users\database\seeders;

use Illuminate\Database\Seeder;

class DatabaseUserSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AgentSeeder::class,
            UserSeeder::class,
            RolePermissionSeeder::class,
            AgentDepartmentSeeder::class,
            UserGroupSeeder::class,
            UserRoleSeeder::class,
            QualificationAgentSeeder::class,
            FonctionAgentSeeder::class,
        ]);
    }
}
