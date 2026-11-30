<?php

namespace App\Http\Controllers;

use App\Models\BillingRecord;
use App\Models\Invite;
use App\Models\Member;
use App\Models\Room;
use App\Models\RoomRule;
use App\Models\User;
use App\Services\StripeBilling;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BillingController extends Controller
{
    /**
     * Billing page: plan status, Stripe subscription status, the room each
     * subscription belongs to, and the billing/invoice list. When Stripe keys
     * are still placeholders the page says so instead of offering broken
     * checkout buttons.
     */
    public function index(Request $request, StripeBilling $billing): View
    {
        $user = $request->user();

        return view('billing', [
            'user' => $user,
            'subscription' => $user->subscription('default'),
            'billingConfigured' => $billing->isConfigured(),
            'plans' => StripeBilling::PLANS,
            'rooms' => $user->hostedRooms()->get(),
            'records' => BillingRecord::whereIn('room_id', $user->hostedRooms()->pluck('id'))
                ->orderBy('created_at', 'desc')
                ->get(),
        ]);
    }

    /**
     * Subscribe: create (or reactivate) the host's room, record it in
     * den_rooms_billing as pending, and send them to Stripe Checkout. Stripe's
     * webhook is what flips the room to active.
     */
    public function subscribe(Request $request, StripeBilling $billing): RedirectResponse
    {
        $validated = $request->validate([
            'plan' => ['required', 'string', 'in:host_room'],
        ]);

        $user = $request->user();

        if (! $billing->isConfigured() || ! $billing->priceId($validated['plan'])) {
            return redirect()->route('billing')
                ->with('error', "Stripe isn't set up for this app yet. Copy .env.example to .env and set STRIPE_KEY, STRIPE_SECRET, and STRIPE_PRICE_HOST_ROOM, then subscribe.");
        }

        $room = $this->roomForSubscription($user);

        $checkout = $billing->startSubscription($user, $validated['plan']);

        BillingRecord::create([
            'room_id' => $room->id,
            'stripe_subscription_id' => $checkout['stripe_subscription_id'],
            'plan' => $validated['plan'],
            'status' => 'pending',
            'created_at' => now(),
        ]);

        return $checkout['redirect'];
    }

    /**
     * Cancel: cancel the Stripe subscription, set the room status inactive, and
     * record it. Members can still read the room; posting and invites stop.
     */
    public function cancel(Request $request, StripeBilling $billing): RedirectResponse
    {
        $user = $request->user();

        $billing->cancel($user);

        foreach ($user->hostedRooms()->get() as $room) {
            $room->update(['status' => 'inactive']);

            foreach ($room->billing()->get() as $record) {
                $record->update(['status' => 'cancelled']);
            }
        }

        return redirect()->route('billing')
            ->with('status', 'Subscription cancelled. Your room is read-only from now on.');
    }

    /**
     * Retry payment: open the Stripe billing portal to fix the payment method.
     */
    public function portal(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->subscription('default')) {
            return redirect()->route('billing')
                ->with('error', 'There is no Stripe subscription to retry. Subscribe to the Host room plan first.');
        }

        return $user->redirectToBillingPortal(route('billing'));
    }

    public function checkoutSuccess(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Payment complete. Stripe will confirm the subscription.');
    }

    public function checkoutCancel(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Checkout cancelled. No charge was made.');
    }

    /**
     * The room a subscription belongs to: the host's own room if they have one,
     * otherwise a new one created for them.
     */
    protected function roomForSubscription(User $user): Room
    {
        $room = $user->hostedRooms()->first();

        if ($room) {
            return $room;
        }

        $code = Room::uniqueInviteCode();

        $room = Room::create([
            'host_user_id' => $user->id,
            'title' => $user->name."'s Room",
            'description' => 'A small private room for trusted people.',
            'invite_code' => $code,
            // Inactive until Stripe confirms the payment.
            'status' => 'inactive',
        ]);

        Member::create([
            'room_id' => $room->id,
            'user_id' => $user->id,
            'role' => 'host',
            'joined_at' => now(),
        ]);

        Invite::create([
            'room_id' => $room->id,
            'code' => $code,
            'expires_at' => null,
            'created_by_user_id' => $user->id,
            'created_at' => now(),
        ]);

        foreach ([
            'require_invite' => 'true',
            'allow_deals' => 'true',
            'max_members' => '50',
            'public_discovery' => 'false',
            'reply_enabled' => 'true',
        ] as $key => $value) {
            RoomRule::create([
                'room_id' => $room->id,
                'rule_key' => $key,
                'rule_value' => $value,
            ]);
        }

        return $room;
    }
}
