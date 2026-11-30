<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * Quiet Den users come from Albert Pass (WorkOS AuthKit): there is no local
     * password, so the factory creates a WorkOS identity.
     */
    public function definition(): array
    {
        return [
            'workos_user_id' => 'user_'.fake()->uuid(),
            'email' => fake()->unique()->safeEmail(),
            'name' => fake()->name(),
            'email_verified_at' => now(),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * A WorkOS identity that has already signed in.
     */
    public function host(): static
    {
        return $this->state(fn (array $attributes) => ['name' => 'Den Host']);
    }
}
