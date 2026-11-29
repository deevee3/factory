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
     * SpendGate users come from WorkOS AuthKit (the shared Albert Pass
     * application): there is no local password, so the factory creates a
     * WorkOS identity instead.
     */
    public function definition(): array
    {
        return [
            'workos_id' => 'user_'.fake()->uuid(),
            'email' => fake()->unique()->safeEmail(),
            'display_name' => fake()->name(),
            'role' => 'free',
            'email_verified_at' => now(),
            'remember_token' => Str::random(10),
        ];
    }
}
