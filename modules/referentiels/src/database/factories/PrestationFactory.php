<?php

namespace Asnec\Referentiels\database\factories;

use Asnec\Referentiels\App\Models\Prestation;
use Asnec\Referentiels\App\Models\CategoriePrestation;
use Illuminate\Database\Eloquent\Factories\Factory;

class PrestationFactory extends Factory
{
    protected $model = Prestation::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->words(3, true),
            'designation_commerciale' => $this->faker->optional(0.7)->sentence(2),
            'description' => $this->faker->optional(0.8)->paragraph(),
            'slug' => $this->faker->optional(0.6)->slug(),
            'prix' => $this->faker->numberBetween(1000, 50000),
            'type' => $this->faker->randomElement(['ARTICLE', 'SERVICE']),
            'tag' => $this->faker->randomElement(['EXAMEN', 'SOIN', 'MEDICAMENT', 'PRESTATION']),
            'module' => $this->faker->randomElement(['HEALTH', 'ENTREPRISE']),
            'categorie_prestation_id' => CategoriePrestation::inRandomOrder()->first()?->id,
            'is_active' => $this->faker->boolean(80),
            'destine_vente' => $this->faker->boolean(60),
            'acompte_autorise' => $this->faker->boolean(70),
            'created_by' => null,
            'updated_by' => null,
        ];
    }

    /**
     * Indique que la prestation est un article
     */
    public function article(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'ARTICLE',
            'tag' => 'MEDICAMENT',
        ]);
    }

    /**
     * Indique que la prestation est un service
     */
    public function service(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'SERVICE',
            'tag' => 'EXAMEN',
        ]);
    }

    /**
     * Indique que la prestation est active
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => true,
        ]);
    }

    /**
     * Indique que la prestation est inactive
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Indique que la prestation est destinée à la vente
     */
    public function destineVente(): static
    {
        return $this->state(fn (array $attributes) => [
            'destine_vente' => true,
        ]);
    }

    /**
     * Indique que la prestation n'est pas destinée à la vente
     */
    public function nonDestineVente(): static
    {
        return $this->state(fn (array $attributes) => [
            'destine_vente' => false,
        ]);
    }
}
