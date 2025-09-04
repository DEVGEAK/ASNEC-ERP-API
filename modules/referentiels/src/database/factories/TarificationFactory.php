<?php

namespace Asnec\Referentiels\database\factories;

use Asnec\Referentiels\App\Models\Tarification;
use Asnec\Referentiels\App\Models\VersionTarification;
use Illuminate\Database\Eloquent\Factories\Factory;

class TarificationFactory extends Factory
{
    protected $model = Tarification::class;

    public function definition(): array
    {
        return [
            'version_tarification_id' => VersionTarification::factory(),
            'price' => $this->faker->randomFloat(2, 100, 50000),
        ];
    }
}
