<?php

namespace Tests\Support;

use App\Models\User;
use App\Services\PackCheckout;

/**
 * Stands in for Stripe in tests.
 *
 * PackCheckout::start() sends the user to Stripe's hosted Checkout, which
 * needs a real Stripe secret and network access, so the test double keeps the
 * same contract (isConfigured / priceId / start) and records the Stripe
 * product and price the pack would be created with. The webhook side is not
 * faked: it is exercised through Cashier's real WebhookReceived event against
 * the real purchase-status logic.
 */
class FakePackCheckout extends PackCheckout
{
    public static array $calls = [];

    public function isConfigured(): bool
    {
        return true;
    }

    public function priceId(): ?string
    {
        return 'price_mock_pack_19';
    }

    public function start(User $user): array
    {
        self::$calls[] = [
            'user_id' => $user->id,
            'price' => $this->priceId(),
            'product' => 'attention_repair_pack',
        ];

        // Cashier creates the Stripe customer on the first Checkout; tests
        // mirror that so the receipts list has something to show.
        $user->update([
            'stripe_id' => 'cus_mock_'.$user->id,
            'stripe_payment_intent_id' => 'pi_mock_pack_001',
        ]);

        return ['redirect' => redirect('/billing')];
    }
}
