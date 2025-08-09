<?php

namespace Asnec\Users\database\seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FonctionAgentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $fonction_agent = [
          ["fonction_id"=>1,"agent_id"=>1,"created_at"=>now(),"updated_at"=>now()],
          ["fonction_id"=>2,"agent_id"=>2,"created_at"=>now(),"updated_at"=>now()],
          ["fonction_id"=>3,"agent_id"=>3,"created_at"=>now(),"updated_at"=>now()],
        ];

        foreach ($fonction_agent as $fonction) {
            DB::table('fonction_agent')->insert($fonction);
        }
    }
}
