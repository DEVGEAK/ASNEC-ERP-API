<?php

namespace Asnec\Users\database\seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UserGroupSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
        public function run(): void
        {
            $user_group = [
                ['user_id' => 1, 'group_id' => 1], // 1
                ['user_id' => 2, 'group_id' => 2], // 2
                ['user_id' => 3, 'group_id' => 3], // 3
            ];

            foreach ($user_group as $group) {
                DB::table('user_group')->insert($group);
            }
        }
}
