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
     * Hookline Review users come from the shared WorkOS Albert Pass identity:
     * there is no local password, so the factory creates a WorkOS identity.
     */
    public function definition(): array
    {
        return [
            'workos_id' => 'user_'.fake()->uuid(),
            'email' => fake()->unique()->safeEmail(),
            'name' => fake()->name(),
            'email_verified_at' => now(),
            'remember_token' => Str::random(10),
        ];
    }
}
