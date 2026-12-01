<?php

namespace Tests\Feature;

use App\Models\Couple;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Shared setup for the feature tests: a signed-in account with a couple
 * profile, the shape every page in the PRD works on.
 */
trait CoupleFixture
{
    protected function user(array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'role' => 'user',
            'plan' => 'free',
        ], $attributes));
    }

    protected function couple(User $user): Couple
    {
        return Couple::create([
            'user_id' => $user->id,
            'partner_a_name' => 'A',
            'partner_b_name' => 'B',
            'timezone' => 'UTC',
            'reminder_time' => '20:00',
        ]);
    }

    protected function signInCouple(array $attributes = []): Couple
    {
        $user = $this->user($attributes);
        $couple = $this->couple($user);

        Auth::login($user);

        return $couple;
    }
}
