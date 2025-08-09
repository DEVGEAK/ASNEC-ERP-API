<?php

namespace Asnec\Users\database\seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class QualificationAgentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $qualification_agent = [
            ["qualification_id"=>1,"agent_id"=>1,"created_at"=>now(),"updated_at"=>now()],
            ["qualification_id"=>2,"agent_id"=>2,"created_at"=>now(),"updated_at"=>now()],
            ["qualification_id"=>3,"agent_id"=>3,"created_at"=>now(),"updated_at"=>now()],
        ];

        foreach ($qualification_agent as $qualification) {
             DB::table('qualification_agent')->insert($qualification);
        }
    }
}
