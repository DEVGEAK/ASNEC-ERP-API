<?php

namespace Asnec\Consultations\Database\factories;

use App\Models\Agent;
use Asnec\Consultations\App\Models\Consultation;
use Asnec\Consultations\App\Models\ConclusionPatient;
use Asnec\Raa\App\Models\Patient;
use Asnec\Raa\App\Models\Reception;
use Asnec\Referentiels\App\Models\Department;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\Asnec\Consultations\App\Models\Consultation>
 */
class ConsultationFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Consultation::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'date_cons' => $this->faker->dateTimeBetween('-30 days', 'now'),
            'observations' => $this->faker->optional(0.8)->paragraph(3),
            'type' => $this->faker->randomElement(['consultation', 'suivi']),
            'statut_reference' => $this->faker->randomElement(['non_traite', 'traite', 'NA']),
            'department_id' => Department::inRandomOrder()->first()?->id,
            'conclusion_patient_id' => null, // Sera rempli par les states si nécessaire
            'agent_id' => Agent::inRandomOrder()->first()?->id,
            'parent_id' => null, // Sera rempli par les states si nécessaire
            'patient_id' => Patient::inRandomOrder()->first()?->id,
            'reception_id' => Reception::inRandomOrder()->first()?->id,
            'conclusion' => $this->faker->optional(0.7)->paragraph(2),
            'created_by' => User::inRandomOrder()->first()?->id,
            'updated_by' => null,
        ];
    }

    /**
     * Configure the model factory.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (Consultation $consultation) {
            // Si c'est un suivi, on peut assigner un parent
            if ($consultation->type === 'suivi' && is_null($consultation->parent_id)) {
                $parent = Consultation::where('type', 'consultation')
                    ->where('patient_id', $consultation->patient_id)
                    ->inRandomOrder()
                    ->first();
                    
                if ($parent) {
                    $consultation->parent_id = $parent->id;
                    $consultation->reception_id = $parent->reception_id;
                }
            }
        });
    }

    /**
     * Indique que la consultation est une consultation initiale
     */
    public function consultation(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'consultation',
            'parent_id' => null,
        ]);
    }

    /**
     * Indique que la consultation est un suivi
     */
    public function suivi(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'suivi',
            'parent_id' => Consultation::where('type', 'consultation')->inRandomOrder()->first()?->id,
        ]);
    }

    /**
     * Indique que la consultation est traitée
     */
    public function traitee(): static
    {
        return $this->state(fn (array $attributes) => [
            'statut_reference' => 'traite',
            'updated_by' => User::inRandomOrder()->first()?->id,
        ]);
    }

    /**
     * Indique que la consultation n'est pas traitée
     */
    public function nonTraitee(): static
    {
        return $this->state(fn (array $attributes) => [
            'statut_reference' => 'non_traite',
        ]);
    }

    /**
     * Indique que la consultation a des observations détaillées
     */
    public function avecObservations(): static
    {
        return $this->state(fn (array $attributes) => [
            'observations' => $this->faker->paragraphs(rand(2, 4), true),
        ]);
    }

    /**
     * Indique que la consultation a une conclusion
     */
    public function avecConclusion(): static
    {
        return $this->state(fn (array $attributes) => [
            'conclusion' => $this->faker->paragraphs(rand(1, 3), true),
        ]);
    }

    /**
     * Indique que la consultation est d'aujourd'hui
     */
    public function aujourdhui(): static
    {
        return $this->state(fn (array $attributes) => [
            'date_cons' => now()->toDateString(),
        ]);
    }

    /**
     * Indique que la consultation est d'hier
     */
    public function hier(): static
    {
        return $this->state(fn (array $attributes) => [
            'date_cons' => now()->subDay()->toDateString(),
        ]);
    }

    /**
     * Indique que la consultation est de cette semaine
     */
    public function cetteSemaine(): static
    {
        return $this->state(fn (array $attributes) => [
            'date_cons' => $this->faker->dateTimeBetween('-7 days', 'now')->format('Y-m-d'),
        ]);
    }

    /**
     * Indique que la consultation est de ce mois
     */
    public function ceMois(): static
    {
        return $this->state(fn (array $attributes) => [
            'date_cons' => $this->faker->dateTimeBetween('-30 days', 'now')->format('Y-m-d'),
        ]);
    }

    /**
     * Indique que la consultation est urgente (liée à une réception urgente)
     */
    public function urgente(): static
    {
        return $this->state(fn (array $attributes) => [
            'reception_id' => Reception::where('urgence', true)->inRandomOrder()->first()?->id,
            'observations' => 'Consultation urgente - ' . $this->faker->paragraph(),
        ]);
    }

    /**
     * Indique que la consultation est pour un patient spécifique
     */
    public function pourPatient(Patient $patient): static
    {
        return $this->state(fn (array $attributes) => [
            'patient_id' => $patient->id,
            'reception_id' => Reception::where('patient_id', $patient->id)->inRandomOrder()->first()?->id,
        ]);
    }

    /**
     * Indique que la consultation est pour une réception spécifique
     */
    public function pourReception(Reception $reception): static
    {
        return $this->state(fn (array $attributes) => [
            'reception_id' => $reception->id,
            'patient_id' => $reception->patient_id,
        ]);
    }

    /**
     * Indique que la consultation est faite par un agent spécifique
     */
    public function parAgent(Agent $agent): static
    {
        return $this->state(fn (array $attributes) => [
            'agent_id' => $agent->id,
        ]);
    }

    /**
     * Indique que la consultation est dans un département spécifique
     */
    public function dansDepartement(Department $department): static
    {
        return $this->state(fn (array $attributes) => [
            'department_id' => $department->id,
        ]);
    }

    /**
     * Indique que la consultation est complète (avec observations et conclusion)
     */
    public function complete(): static
    {
        return $this->state(fn (array $attributes) => [
            'observations' => $this->faker->paragraphs(rand(3, 5), true),
            'conclusion' => $this->faker->paragraphs(rand(2, 3), true),
            'statut_reference' => 'traite',
            'updated_by' => User::inRandomOrder()->first()?->id,
        ]);
    }

    /**
     * Indique que la consultation est en cours (observations mais pas de conclusion)
     */
    public function enCours(): static
    {
        return $this->state(fn (array $attributes) => [
            'observations' => $this->faker->paragraphs(rand(2, 3), true),
            'conclusion' => null,
            'statut_reference' => 'non_traite',
        ]);
    }
}