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

    /**
     * Tarification pour version Standard
     */
    public function pourVersionStandard(VersionTarification $version): static
    {
        return $this->state(fn (array $attributes) => [
            'version_tarification_id' => $version->id,
            'price' => $this->faker->randomFloat(2, 500, 15000), // Prix standard
        ]);
    }

    /**
     * Tarification pour version VIP
     */
    public function pourVersionVip(VersionTarification $version): static
    {
        return $this->state(fn (array $attributes) => [
            'version_tarification_id' => $version->id,
            'price' => $this->faker->randomFloat(2, 10000, 50000), // Prix VIP plus élevé
        ]);
    }

    /**
     * Tarification pour version Urgence
     */
    public function pourVersionUrgence(VersionTarification $version): static
    {
        return $this->state(fn (array $attributes) => [
            'version_tarification_id' => $version->id,
            'price' => $this->faker->randomFloat(2, 2000, 25000), // Prix urgence
        ]);
    }

    /**
     * Tarification peu chère
     */
    public function peuChere(): static
    {
        return $this->state(fn (array $attributes) => [
            'price' => $this->faker->randomFloat(2, 100, 2000),
        ]);
    }

    /**
     * Tarification chère
     */
    public function chere(): static
    {
        return $this->state(fn (array $attributes) => [
            'price' => $this->faker->randomFloat(2, 20000, 100000),
        ]);
    }
}
