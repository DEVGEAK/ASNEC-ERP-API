<?php

namespace Asnec\Referentiels\database\factories;

use Asnec\Referentiels\App\Models\TypeDepartment;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TypeDepartmentFactory extends Factory
{
    protected $model = TypeDepartment::class;

    public function definition(): array
    {
        return [
            'code_type_department_sys' => 'TYPE_DEPT_SYS' . microtime(true) * 10000 . $this->faker->randomNumber(2),
            'code_type_department' => 'TYP' . strtoupper($this->faker->lexify('???')) . $this->faker->randomNumber(3),
            'name' => $this->generateTypeName(),
            'description' => $this->faker->optional(0.7)->sentence(6),
            'slug' => null, // Auto-généré
            'created_by' => User::inRandomOrder()->first()?->id,
            'updated_by' => null,
            'delete_by' => null,
        ];
    }

    private function generateTypeName(): string
    {
        return $this->faker->randomElement([
            'Consultation Externe',
            'Hospitalisation',
            'Urgences',
            'Bloc Opératoire',
            'Réanimation',
            'Soins Intensifs',
            'Laboratoire',
            'Imagerie',
            'Pharmacie',
            'Administration',
            'Logistique',
            'Maintenance',
            'Direction',
            'Formation',
            'Recherche'
        ]) . ' ' . $this->faker->randomNumber(2);
    }


    /**
     * Type pour soins médicaux
     */
    public function soinMedical(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => $this->faker->randomElement([
                'Médecine Générale',
                'Spécialité Médicale',
                'Consultation Spécialisée',
                'Hospitalisation de Jour'
            ]) . ' ' . $this->faker->randomNumber(2),
        ]);
    }

    /**
     * Type pour services techniques
     */
    public function serviceTechnique(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => $this->faker->randomElement([
                'Laboratoire d\'Analyses',
                'Service d\'Imagerie',
                'Plateau Technique',
                'Service de Radiologie'
            ]) . ' ' . $this->faker->randomNumber(2),
        ]);
    }

    /**
     * Type pour services administratifs
     */
    public function serviceAdministratif(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => $this->faker->randomElement([
                'Administration Générale',
                'Gestion des Patients',
                'Services Financiers',
                'Ressources Humaines'
            ]) . ' ' . $this->faker->randomNumber(2),
        ]);
    }
}