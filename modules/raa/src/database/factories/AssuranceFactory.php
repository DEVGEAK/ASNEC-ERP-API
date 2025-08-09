<?php

namespace Modules\Raa\Database\factories;

use Asnec\Raa\App\Models\Assurance;
use Asnec\Raa\App\Models\Patient;
use Asnec\Raa\App\Models\TypePatient;
use Asnec\Referentiels\App\Models\Department;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\Asnec\Raa\App\Models\Assurance>
 */
class AssuranceFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Assurance::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->randomElement([
                'CNPS', 'MGPAT', 'CNAMGS', 'ASSUR-IVOIRE', 'SAHAM ASSURANCE', 
                'AXA ASSURANCE', 'SUNU ASSURANCE', 'NSIA ASSURANCE', 'ALLIANZ',
                'COLINA', 'MAACIF', 'GROUPAMA', 'GRAS SAVOYE'
            ]),
            'numero_assurance' => $this->faker->unique()->numerify('ASS######'),
            'assureur_id' => Department::inRandomOrder()->first()?->id,
            'patient_id' => null, // Sera assigné lors de la création du patient
            'taux' => $this->faker->randomFloat(2, 10, 90), // Taux entre 10% et 90%
            'is_active' => $this->faker->boolean(85), // 85% de chance d'être actif
            'taux_globale' => $this->faker->boolean(60), // 60% de chance d'avoir un taux global
            'created_by' => User::inRandomOrder()->first()?->id,
            'updated_by' => null,
            'deleted_by' => null,
            'type_patient_id' => null, // Sera assigné lors de la création
        ];
    }

    /**
     * Indique que l'assurance utilise un taux global
     */
    public function tauxGlobal(): static
    {
        return $this->state(fn (array $attributes) => [
            'taux_globale' => true,
            'taux' => $this->faker->randomFloat(2, 50, 90), // Taux global plus élevé
        ]);
    }

    /**
     * Indique que l'assurance utilise des taux par prestation
     */
    public function tauxParPrestation(): static
    {
        return $this->state(fn (array $attributes) => [
            'taux_globale' => false,
            'taux' => null, // Pas de taux global
        ]);
    }

    /**
     * Indique que l'assurance est inactive
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Indique que l'assurance est de type CNPS (haute couverture)
     */
    public function cnps(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'CNPS',
            'taux_globale' => true,
            'taux' => $this->faker->randomFloat(2, 70, 85),
            'numero_assurance' => 'CNPS' . $this->faker->numerify('######'),
        ]);
    }

    /**
     * Indique que l'assurance est de type MGPAT (moyenne couverture)
     */
    public function mgpat(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'MGPAT',
            'taux_globale' => false,
            'taux' => null,
            'numero_assurance' => 'MGPAT' . $this->faker->numerify('######'),
        ]);
    }

    /**
     * Indique que l'assurance est de type CNAMGS (couverture variable)
     */
    public function cnamgs(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'CNAMGS',
            'taux_globale' => $this->faker->boolean(),
            'taux' => $this->faker->randomFloat(2, 60, 80),
            'numero_assurance' => 'CNAMGS' . $this->faker->numerify('######'),
        ]);
    }

    /**
     * Indique que l'assurance est privée (couverture élevée)
     */
    public function privee(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => $this->faker->randomElement([
                'AXA ASSURANCE', 'SAHAM ASSURANCE', 'SUNU ASSURANCE', 
                'NSIA ASSURANCE', 'ALLIANZ', 'COLINA'
            ]),
            'taux_globale' => true,
            'taux' => $this->faker->randomFloat(2, 80, 95),
        ]);
    }

    /**
     * Indique que l'assurance a une couverture partielle
     */
    public function couverturePartielle(): static
    {
        return $this->state(fn (array $attributes) => [
            'taux_globale' => false,
            'taux' => null,
        ]);
    }

    /**
     * Indique que l'assurance a une couverture complète
     */
    public function couvertureComplete(): static
    {
        return $this->state(fn (array $attributes) => [
            'taux_globale' => true,
            'taux' => $this->faker->randomFloat(2, 85, 100),
        ]);
    }

    /**
     * Assigne l'assurance à un patient spécifique
     */
    public function pourPatient(Patient $patient): static
    {
        return $this->state(fn (array $attributes) => [
            'patient_id' => $patient->id,
        ]);
    }

    /**
     * Assigne l'assurance à un type de patient spécifique
     */
    public function pourTypePatient(TypePatient $typePatient): static
    {
        return $this->state(fn (array $attributes) => [
            'type_patient_id' => $typePatient->id,
            'patient_id' => $typePatient->patient_id,
        ]);
    }

    /**
     * Assigne l'assurance à un assureur spécifique
     */
    public function pourAssureur(Department $assureur): static
    {
        return $this->state(fn (array $attributes) => [
            'assureur_id' => $assureur->id,
        ]);
    }
}