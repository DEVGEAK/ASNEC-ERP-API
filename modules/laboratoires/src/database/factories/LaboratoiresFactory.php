<?php

namespace Asnec\Laboratoires\Database\Factories;

use Asnec\Laboratoires\App\Models\Laboratoires;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\Asnec\Laboratoires\App\Models\Laboratoires>
 */
class LaboratoiresFactory extends Factory
{
    protected $model = Laboratoires::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'description' => $this->faker->text(200),
            'status' => $this->faker->randomElement(['active', 'inactive']),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
