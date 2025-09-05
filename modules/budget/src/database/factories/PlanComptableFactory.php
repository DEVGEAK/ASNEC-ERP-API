<?php

namespace Asnec\Budget\Database\Factories;

use Asnec\Budget\App\Models\PlanComptable;
use Illuminate\Database\Eloquent\Factories\Factory;

class PlanComptableFactory extends Factory
{
    protected $model = PlanComptable::class;

    public function definition(): array
    {
        return [
            'code_plan_comptable' => $this->faker->optional()->regexify('[A-Z]{2}[0-9]{3}'),
            'libelle' => $this->faker->sentence(3),
            'code' => $this->faker->unique()->regexify('[A-Z]{2}[0-9]{3}'),
            'niveau' => $this->faker->numberBetween(0, 5),
            'parent_id' => null,
            'created_by' => 1,
        ];
    }

    public function withParent(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'parent_id' => PlanComptable::factory()->create()->id,
            ];
        });
    }

    public function level(int $level): static
    {
        return $this->state(function (array $attributes) use ($level) {
            return [
                'niveau' => $level,
            ];
        });
    }
}
