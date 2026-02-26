<?php

namespace Asnec\SettingsErp\Database\Seeders;

use Asnec\SettingsErp\App\Models\EmailConfiguration;
use Illuminate\Database\Seeder;

class EmailConfigurationSeeder extends Seeder
{
    public function run(): void
    {
        $configs = [
            [
                'nom'         => 'temps de rappel avant event',
                'module'      => 'crm',
                'tag'         => 'RAPPEL_EMAIL_EVENTS',
                'valeur'      => 10,
                'jour_rappel' => 1,
            ],
        ];

        foreach ($configs as $config) {
            EmailConfiguration::updateOrCreate(
                ['tag' => $config['tag']],
                $config
            );
        }
    }
}
