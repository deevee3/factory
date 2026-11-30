<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 *
 * HoldKeeper has no local password: identity comes from WorkOS AuthKit
 * (the shared Albert Pass application), so the factory seeds a workos_id.
 */
class UserFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'workos_id' => 'user_'.Str::upper(Str::random(10)),
            'email' => fake()->unique()->safeEmail(),
            'name' => fake()->name(),
            'role' => 'user',
            'plan_status' => 'none',
            'credits' => 0,
            'notification_preferences' => [],
            'email_verified_at' => now(),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * A staff account that can work the agent desk.
     */
    public function agent(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'agent',
        ]);
    }

    /**
     * A staff account that can edit rules and roles.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'admin',
        ]);
    }
}
