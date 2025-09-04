<?php

namespace Asnec\Referentiels\database\factories;

use Asnec\Raa\App\Models\PrestationTarification;
use Asnec\Referentiels\App\Models\Prestation;
use Asnec\Referentiels\App\Models\Tarification;
use Illuminate\Database\Eloquent\Factories\Factory;

class PrestationTarificationFactory extends Factory
{
    protected $model = PrestationTarification::class;

    public function definition(): array
    {
        return [
            'prestation_id' => Prestation::factory(),
            'tarification_id' => Tarification::factory(),
            'status' => $this->faker->randomElement(['active', 'expirée', 'prochaine']),
            'type_tarif' => $this->faker->randomElement(['standard', 'vip']),
        ];
    }
}
