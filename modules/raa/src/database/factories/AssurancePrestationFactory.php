<?php

namespace Modules\Raa\Database\factories;

use Asnec\Raa\App\Models\Assurance;
use Asnec\Raa\App\Models\AssurancePrestation;
use Asnec\Referentiels\App\Models\Prestation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\Asnec\Raa\App\Models\AssurancePrestation>
 */
class AssurancePrestationFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = AssurancePrestation::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'assurance_id' => Assurance::inRandomOrder()->first()?->id,
            'prestation_id' => Prestation::inRandomOrder()->first()?->id,
            'taux' => $this->faker->randomFloat(2, 20, 95), // Taux entre 20% et 95%
        ];
    }

    /**
     * Indique une couverture élevée pour cette prestation
     */
    public function couvertureElevee(): static
    {
        return $this->state(fn (array $attributes) => [
            'taux' => $this->faker->randomFloat(2, 80, 95),
        ]);
    }

    /**
     * Indique une couverture moyenne pour cette prestation
     */
    public function couvertureMoyenne(): static
    {
        return $this->state(fn (array $attributes) => [
            'taux' => $this->faker->randomFloat(2, 50, 80),
        ]);
    }

    /**
     * Indique une couverture faible pour cette prestation
     */
    public function couvertureFaible(): static
    {
        return $this->state(fn (array $attributes) => [
            'taux' => $this->faker->randomFloat(2, 20, 50),
        ]);
    }

    /**
     * Indique une couverture complète (100%)
     */
    public function couvertureComplete(): static
    {
        return $this->state(fn (array $attributes) => [
            'taux' => 100.00,
        ]);
    }

    /**
     * Indique aucune couverture (0%)
     */
    public function aucuneCouverture(): static
    {
        return $this->state(fn (array $attributes) => [
            'taux' => 0.00,
        ]);
    }

    /**
     * Pour une assurance spécifique
     */
    public function pourAssurance(Assurance $assurance): static
    {
        return $this->state(fn (array $attributes) => [
            'assurance_id' => $assurance->id,
        ]);
    }

    /**
     * Pour une prestation spécifique
     */
    public function pourPrestation(Prestation $prestation): static
    {
        return $this->state(fn (array $attributes) => [
            'prestation_id' => $prestation->id,
        ]);
    }

    /**
     * Taux pour consultations (généralement élevé)
     */
    public function consultation(): static
    {
        return $this->state(fn (array $attributes) => [
            'taux' => $this->faker->randomFloat(2, 70, 90),
        ]);
    }

    /**
     * Taux pour hospitalisation (généralement très élevé)
     */
    public function hospitalisation(): static
    {
        return $this->state(fn (array $attributes) => [
            'taux' => $this->faker->randomFloat(2, 85, 100),
        ]);
    }

    /**
     * Taux pour examens (moyennement élevé)
     */
    public function examens(): static
    {
        return $this->state(fn (array $attributes) => [
            'taux' => $this->faker->randomFloat(2, 60, 85),
        ]);
    }

    /**
     * Taux pour médicaments (variable)
     */
    public function medicaments(): static
    {
        return $this->state(fn (array $attributes) => [
            'taux' => $this->faker->randomFloat(2, 40, 80),
        ]);
    }

    /**
     * Taux pour chirurgie (très élevé)
     */
    public function chirurgie(): static
    {
        return $this->state(fn (array $attributes) => [
            'taux' => $this->faker->randomFloat(2, 80, 95),
        ]);
    }
}