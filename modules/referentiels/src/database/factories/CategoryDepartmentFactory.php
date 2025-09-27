<?php

namespace Asnec\Referentiels\database\factories;

use Asnec\Referentiels\App\Models\CategoryDepartment;
use Illuminate\Database\Eloquent\Factories\Factory;

class CategoryDepartmentFactory extends Factory
{
    protected $model = CategoryDepartment::class;

    public function definition(): array
    {
        return [
            'name' => $this->generateCategoryName(),
            'description' => $this->faker->sentence(6),
            'created_by' => \Asnec\Users\App\Models\User::inRandomOrder()->first()?->id,
            'updated_by' => null,
        ];
    }

    private function generateCategoryName(): string
    {
        return $this->faker->randomElement([
            'Services Médicaux',
            'Services Chirurgicaux',
            'Services de Diagnostic',
            'Services d\'Urgence',
            'Services de Réanimation',
            'Services Pédiatriques',
            'Services Gériatriques',
            'Services Administratifs',
            'Services Logistiques',
            'Services Techniques',
            'Laboratoires',
            'Imagerie Médicale',
            'Pharmacie et Stockage',
            'Blocs Opératoires',
            'Consultations Externes'
        ]) . ' ' . $this->faker->randomNumber(2);
    }


    /**
     * Catégorie pour services médicaux
     */
    public function serviceMedical(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => $this->faker->randomElement([
                'Services de Médecine Interne',
                'Services de Spécialités Médicales',
                'Services de Consultations',
                'Services de Soins Ambulatoires'
            ]) . ' ' . $this->faker->randomNumber(2),
        ]);
    }

    /**
     * Catégorie pour services chirurgicaux
     */
    public function serviceChirurgical(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => $this->faker->randomElement([
                'Services de Chirurgie Générale',
                'Services de Chirurgie Spécialisée',
                'Blocs Opératoires',
                'Services de Chirurgie Ambulatoire'
            ]) . ' ' . $this->faker->randomNumber(2),
        ]);
    }

    /**
     * Catégorie pour services techniques
     */
    public function serviceTechnique(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => $this->faker->randomElement([
                'Services d\'Imagerie Médicale',
                'Laboratoires d\'Analyses',
                'Services de Radiologie',
                'Services d\'Explorations Fonctionnelles'
            ]) . ' ' . $this->faker->randomNumber(2),
        ]);
    }
}