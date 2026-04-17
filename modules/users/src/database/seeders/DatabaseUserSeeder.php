<?php

namespace Asnec\Users\database\seeders;

use Illuminate\Database\Seeder;

class DatabaseUserSeeder extends Seeder
{
    public function run(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) {
            return;
        }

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
