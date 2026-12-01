<?php

namespace Tests;

use App\Models\User;
use App\Services\PackCheckout;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Cashier\Events\WebhookReceived;
use Tests\Support\FakePackCheckout;

abstract class TestCase extends BaseTestCase
{
    /**
     * Create a user and sign the test client in.
     *
     * Real sign-in is WorkOS (Albert Pass); in tests we put the user directly
     * in the session, which is the same state the callback produces.
     */
    protected function signIn(array $attributes = []): User
    {
        $user = User::create(array_merge([
            'workos_user_id' => 'user_'.uniqid(),
            'email' => 'reader'.uniqid().'@example.com',
            'name' => 'Reader',
        ], $attributes));

        $this->actingAs($user);

        return $user;
    }

    /**
     * Buy the pack through the real route, then deliver the Stripe event the
     * way Cashier's /stripe/webhook controller would: a WebhookReceived payload
     * that the app's listener turns into a paid purchase.
     *
     * Stripe's hosted Checkout needs a live secret and network access, so only
     * the Checkout call is replaced (see tests/Support/FakePackCheckout.php).
     */
    protected function buyPack(User $user): void
    {
        $this->app->bind(PackCheckout::class, FakePackCheckout::class);

        $this->post('/billing/buy-pack');

        event(new WebhookReceived([
            'type' => 'checkout.session.completed',
            'data' => ['object' => [
                'id' => $user->fresh()->stripe_id,
                'customer' => $user->fresh()->stripe_id,
                'payment_intent' => 'pi_mock_pack_001',
            ]],
        ]));

        $this->actingAs($user->fresh());
    }
}
