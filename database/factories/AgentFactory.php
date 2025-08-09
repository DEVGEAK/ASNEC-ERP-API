<?php

namespace Database\Factories;

use App\Models\Agent;
use App\Models\Personne;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Agent>
 */
class AgentFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Agent::class;
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'personne_id' => Personne::factory(),
            'matricule' => $this->faker->unique()->numerify('AG####'),
            'email' => $this->faker->optional()->safeEmail(),
            'telephone' => $this->faker->numerify('0##########'),
            'adresse' => $this->faker->optional()->address(),
            'fonction' => $this->faker->jobTitle(),
            'date_embauche' => $this->faker->dateTimeBetween('-10 years', 'now'),
            'date_fin_embauche' => $this->faker->optional()->dateTimeBetween('now', '+5 years'),
            'email_professionnel' => $this->faker->optional()->safeEmail(),
            'agents_status' => $this->faker->randomElement(['Actif', 'En congé', 'Retraité']),
            'type_contrat' => $this->faker->randomElement(['CDI', 'CDD', 'Stage', 'Apprentissage', 'Interim']),
            'horaire_travail' => $this->faker->randomElement(['Temps plein', 'Temps partiel']),
        ];
    }

    /**
     * Indicate that the agent is active.
     */
    public function actif(): static
    {
        return $this->state(fn (array $attributes) => [
            'agents_status' => 'Actif',
            'date_fin_embauche' => null,
        ]);
    }

    /**
     * Indicate that the agent is on leave.
     */
    public function enConge(): static
    {
        return $this->state(fn (array $attributes) => [
            'agents_status' => 'En congé',
        ]);
    }

    /**
     * Indicate that the agent is retired.
     */
    public function retraite(): static
    {
        return $this->state(fn (array $attributes) => [
            'agents_status' => 'Retraité',
            'date_fin_embauche' => $this->faker->dateTimeBetween('-5 years', 'now'),
        ]);
    }

    /**
     * Indicate that the agent has a CDI contract.
     */
    public function cdi(): static
    {
        return $this->state(fn (array $attributes) => [
            'type_contrat' => 'CDI',
        ]);
    }

    /**
     * Indicate that the agent has a CDD contract.
     */
    public function cdd(): static
    {
        return $this->state(fn (array $attributes) => [
            'type_contrat' => 'CDD',
        ]);
    }

    /**
     * Indicate that the agent has a stage contract.
     */
    public function stage(): static
    {
        return $this->state(fn (array $attributes) => [
            'type_contrat' => 'Stage',
        ]);
    }

    /**
     * Indicate that the agent has a specific person.
     */
    public function withPersonne(Personne $personne): static
    {
        return $this->state(fn (array $attributes) => [
            'personne_id' => $personne->id,
        ]);
    }

    /**
     * Indicate that the agent works full time.
     */
    public function tempsPlein(): static
    {
        return $this->state(fn (array $attributes) => [
            'horaire_travail' => 'Temps plein',
        ]);
    }

    /**
     * Indicate that the agent works part time.
     */
    public function tempsPartiel(): static
    {
        return $this->state(fn (array $attributes) => [
            'horaire_travail' => 'Temps partiel',
        ]);
    }
} 