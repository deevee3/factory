<?php

namespace App\Http\Controllers;

use App\Models\AdCreative;
use App\Models\BriefPack;
use App\Models\PilotSignup;
use App\Models\Product;
use App\Services\BriefGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

/**
 * Free proof-only pilot (PRD Billing): a pilot signup record plus a starter
 * pack. No charge is created — the Stripe customer record is made only when
 * real keys exist, and billing starts on the first paid plan.
 */
class PilotController extends Controller
{
    public function start(): RedirectResponse
    {
        $user = Auth::user();

        $signup = PilotSignup::firstOrCreate(
            ['user_id' => $user->id],
            [
                'brand_name' => 'Reynard\'s',
                'price' => 0,
                'status' => 'pilot',
                'signed_at' => now(),
            ]
        );

        $user->update(['pilot_status' => 'pilot']);

        // Real Stripe action when keys are configured: create the customer record
        // with the pilot flag, no charge. If Stripe is not configured, the pilot
        // is still recorded locally and the user is told why.
        $stripeNote = '';

        if ($this->billingConfigured()) {
            try {
                $user->createUser();
                $stripeNote = ' Stripe customer record created (no charge).';
            } catch (\Throwable $e) {
                $stripeNote = ' Stripe customer record could not be created: '.$e->getMessage();
            }
        }

        $winner = AdCreative::availableFor($user)->where('winner_id', 'W1')->first();

        if ($winner !== null && BriefPack::where('user_id', $user->id)->count() < $user->limits()->max_weekly_packs) {
            $pack = BriefPack::create([
                'user_id' => $user->id,
                'product_id' => Product::availableFor($user)->first()?->id,
                'winner_id' => $winner->id,
                'week_start' => now()->startOfWeek(),
                'target_count' => min(5, $user->limits()->max_variations),
                'status' => 'generated',
            ]);

            foreach (new BriefGenerator()->generate($winner, $pack->target_count) as $brief) {
                $pack->briefs()->create($brief);
            }

            return redirect()->route('packs.show', $pack)
                ->with('status', 'Proof-only pilot opened for '.$signup->brand_name.' with a 5-brief starter pack.'.$stripeNote);
        }

        return redirect()->route('dashboard')
            ->with('status', 'Proof-only pilot opened for '.$signup->brand_name.'.'.$stripeNote);
    }

    private function billingConfigured(): bool
    {
        $key = (string) config('services.stripe.key');
        $secret = (string) config('services.stripe.secret');

        return $key !== ''
            && $secret !== ''
            && ! str_contains($key, 'your_')
            && ! str_contains($secret, 'your_');
    }
}
