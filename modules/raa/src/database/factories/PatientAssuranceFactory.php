<?php

namespace Modules\Raa\Database\factories;

use Asnec\Raa\App\Models\Assurance;
use Asnec\Raa\App\Models\Patient;
use Asnec\Raa\App\Models\PatientAssurance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\Asnec\Raa\App\Models\PatientAssurance>
 */
class PatientAssuranceFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = PatientAssurance::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'patient_id' => Patient::inRandomOrder()->first()?->id,
            'assurance_id' => Assurance::inRandomOrder()->first()?->id,
        ];
    }

    /**
     * Pour un patient spécifique
     */
    public function pourPatient(Patient $patient): static
    {
        return $this->state(fn (array $attributes) => [
            'patient_id' => $patient->id,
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
}