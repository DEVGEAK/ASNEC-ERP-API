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
            'version' => $year . '.' . $month . '.' . $this->faker->randomNumber(3),
            'date_debut' => $this->faker->dateTimeBetween("$year-01-01", "$year-12-31"),
            'date_fin' => $this->faker->optional(0.3)->dateTimeBetween("$year-01-01", "$year-12-31"),
        ];
    }

    /**
     * Version tarification Standard
     */
    public function standard(): static
    {
        return $this->state(fn (array $attributes) => [
            'version' => '2024.STANDARD',
            'date_debut' => now()->subMonths(6),
            'date_fin' => null,
        ]);
    }

    /**
     * Version tarification VIP
     */
    public function vip(): static
    {
        return $this->state(fn (array $attributes) => [
            'version' => '2024.VIP',
            'date_debut' => now()->subMonths(3),
            'date_fin' => null,
        ]);
    }

    /**
     * Version tarification Urgence
     */
    public function urgence(): static
    {
        return $this->state(fn (array $attributes) => [
            'version' => '2024.URGENCE',
            'date_debut' => now()->subMonths(1),
            'date_fin' => null,
        ]);
    }
}
