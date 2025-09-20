<?php

namespace Asnec\Consultations\Database\Factories;

use Asnec\Consultations\App\Models\Consultations;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\Asnec\Consultations\App\Models\Consultations>
 */
class ConsultationsFactory extends Factory
{
    protected $model = Consultations::class;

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
