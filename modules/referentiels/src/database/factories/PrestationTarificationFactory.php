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
            'date_fin' => $this->faker->optional(0.7)->dateTimeBetween('now', '+2 years'),
        ];
    }

    /**
     * Liaison prestation-tarification pour une prestation spécifique
     */
    public function pourPrestation(Prestation $prestation): static
    {
        return $this->state(fn (array $attributes) => [
            'prestation_id' => $prestation->id,
        ]);
    }

    /**
     * Liaison avec tarification spécifique
     */
    public function avecTarification(Tarification $tarification): static
    {
        return $this->state(fn (array $attributes) => [
            'tarification_id' => $tarification->id,
        ]);
    }

    /**
     * Liaison prestation-tarification active
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'active',
            'date_fin' => now()->addMonths(12),
        ]);
    }

    /**
     * Liaison prestation-tarification expirée
     */
    public function expiree(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'expirée',
            'date_fin' => now()->subMonths(1),
        ]);
    }

    /**
     * Liaison prestation-tarification prochaine
     */
    public function prochaine(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'prochaine',
            'date_fin' => now()->addMonths(24),
        ]);
    }

    /**
     * Tarification standard
     */
    public function tarifStandard(): static
    {
        return $this->state(fn (array $attributes) => [
            'type_tarif' => 'standard',
        ]);
    }

    /**
     * Tarification VIP
     */
    public function tarifVip(): static
    {
        return $this->state(fn (array $attributes) => [
            'type_tarif' => 'vip',
        ]);
    }

    /**
     * Tarification Urgence (utilise VIP car pas d'option urgence dans l'enum)
     */
    public function tarifUrgence(): static
    {
        return $this->state(fn (array $attributes) => [
            'type_tarif' => 'vip', // Utilise VIP pour représenter urgence
        ]);
    }
}
