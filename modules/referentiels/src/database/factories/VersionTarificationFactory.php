<?php

namespace Asnec\Referentiels\database\factories;

use Asnec\Referentiels\App\Models\VersionTarification;
use Illuminate\Database\Eloquent\Factories\Factory;

class VersionTarificationFactory extends Factory
{
    protected $model = VersionTarification::class;

    public function definition(): array
    {
        $year = $this->faker->numberBetween(2020, 2030);
        $month = $this->faker->numberBetween(1, 12);
        
        return [
            'version' => $year . '.' . $month,
            'date_debut' => $this->faker->dateTimeBetween("$year-01-01", "$year-12-31"),
            'date_fin' => $this->faker->optional(0.3)->dateTimeBetween("$year-01-01", "$year-12-31"),
        ];
    }
}
