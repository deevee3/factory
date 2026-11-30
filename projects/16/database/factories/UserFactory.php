<?php

namespace Database\Factories;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * Dock Decision signs in through WorkOS only: there is no local password,
     * so the factory creates a WorkOS-backed fisherman plus their co-op profile.
     */
    public function definition(): array
    {
        return [
            'workos_id' => 'user_'.Str::uuid()->toString(),
            'email' => $this->faker->unique()->safeEmail(),
            'display_name' => $this->faker->name(),
            'role' => 'free',
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (User $user): void {
            Profile::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'workos_user_id' => $user->workos_id,
                    'display_name' => $user->display_name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'co_op_name' => 'Harbor Lobster Co-op',
                    'plan_status' => $user->role === 'paid' ? 'paid' : 'free',
                ],
            );
        });
    }
}
