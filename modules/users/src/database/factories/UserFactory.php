<?php

namespace Modules\Users\Database\factories;

use App\Models\Agent;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\Asnec\Users\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = User::class;
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'username' => $this->faker->unique()->userName(),
            'email' => $this->faker->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'pin' => Hash::make('123456'),
            'status' => $this->faker->randomElement(['active', 'inactive']),
            'account_activation_start_date' => $this->faker->optional()->dateTimeBetween('-1 year', 'now'),
            'account_expiration_date' => $this->faker->optional()->dateTimeBetween('now', '+1 year'),
            'last_login_at' => $this->faker->optional()->dateTimeBetween('-1 month', 'now'),
            'last_action_at' => $this->faker->optional()->dateTimeBetween('-1 day', 'now'),
            'agent_id' => Agent::factory(),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the user is active.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'active',
        ]);
    }

    /**
     * Indicate that the user is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'inactive',
        ]);
    }

    /**
     * Indicate that the user has a specific agent.
     */
    public function withAgent(Agent $agent): static
    {
        return $this->state(fn (array $attributes) => [
            'agent_id' => $agent->id,
        ]);
    }

    /**
     * Indicate that the user has an expired account.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'account_expiration_date' => $this->faker->dateTimeBetween('-1 year', 'now'),
        ]);
    }

    /**
     * Indicate that the user has a future expiration date.
     */
    public function notExpired(): static
    {
        return $this->state(fn (array $attributes) => [
            'account_expiration_date' => $this->faker->dateTimeBetween('now', '+1 year'),
        ]);
    }
} 