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
     * SignalTeardown has no local passwords: sign-in is WorkOS AuthKit through
     * the shared Albert Pass application. The factory creates a WorkOS-backed
     * user; `password` is never set.
     */
    public function definition(): array
    {
        return [
            'workos_id' => 'workos_'.Str::random(12),
            'email' => fake()->unique()->safeEmail(),
            'name' => fake()->name(),
            'role' => 'free',
            'email_verified_at' => now(),
        ];
    }

    /**
     * A user whose Pilot subscription is active.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'paid',
        ]);
    }
}
