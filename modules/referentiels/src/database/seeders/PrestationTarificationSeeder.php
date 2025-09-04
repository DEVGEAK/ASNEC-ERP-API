<?php

namespace Asnec\Referentiels\database\seeders;

use Asnec\Raa\App\Models\PrestationTarification;
use Asnec\Referentiels\App\Models\Prestation;
use Asnec\Referentiels\App\Models\Tarification;
use Illuminate\Database\Seeder;

class PrestationTarificationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Récupérer quelques prestations et tarifications existantes
        $prestations = Prestation::take(5)->get();
        $tarifications = Tarification::take(3)->get();

        if ($prestations->isEmpty() || $tarifications->isEmpty()) {
            return;
        }

        $prestationTarifications = [];

        foreach ($prestations as $prestation) {
            foreach ($tarifications as $tarification) {
                $prestationTarifications[] = [
                    'prestation_id' => $prestation->id,
                    'tarification_id' => $tarification->id,
                    'status' => $this->getRandomStatus(),
                    'type_tarif' => $this->getRandomTypeTarif(),
                ];
            }
        }

        foreach ($prestationTarifications as $data) {
            PrestationTarification::create($data);
        }
    }

    private function getRandomStatus(): string
    {
        $statuses = ['active', 'expirée', 'prochaine'];
        return $statuses[array_rand($statuses)];
    }

    private function getRandomTypeTarif(): string
    {
        $types = ['standard', 'vip'];
        return $types[array_rand($types)];
    }
}
