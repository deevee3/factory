<?php

namespace Tests\Feature\Concerns;

use App\Models\PlanState;
use App\Models\User;

trait SignalTeardownUser
{
    /**
     * Create a signed-in user and, when paid, an active Pilot plan state.
     */
    protected function makeUser(bool $paid = false): User
    {
        $user = User::create([
            'workos_id' => 'user_'.($paid ? 'paid' : 'free').'-'.uniqid(),
            'email' => ($paid ? 'pilot' : 'free').'-'.uniqid().'@example.com',
            'name' => 'Test Operator',
        ]);

        PlanState::create([
            'user_id' => $user->id,
            'plan' => $paid ? 'Pilot' : 'Free',
            'status' => $paid ? 'active' : 'free',
            'stripe_subscription_id' => $paid ? 'sub_test_123' : null,
        ]);

        return $user;
    }
}
