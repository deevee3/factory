<?php

namespace Tests;

use App\Models\Membership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Auth;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /**
     * Create a user the way the WorkOS callback does (no password, a WorkOS
     * id) and start a session for it.
     */
    protected function signInUser(string $name = 'Test Collector'): User
    {
        $user = User::create([
            'name' => $name,
            'email' => strtolower(str_replace(' ', '-', $name)).'@example.com',
            'workos_user_id' => 'user_test_'.uniqid(),
        ]);

        Auth::login($user);

        // The WorkOS callback creates the plan row for every new account;
        // tests mirror that so the billing pages have something to read.
        Membership::firstOrCreate(['user_id' => $user->id], ['plan' => Membership::PLAN_FREE, 'status' => Membership::STATUS_FREE]);

        return $user;
    }
}
