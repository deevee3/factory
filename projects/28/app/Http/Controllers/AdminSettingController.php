<?php

namespace App\Http\Controllers;

use App\Models\AdminAction;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StripeProduct;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminSettingController extends Controller
{
    /**
     * Admin settings: Stripe product/price IDs for this app, download
     * expiry, and the admin email. Stored in ownpack_settings.
     */
    public function index(): View
    {
        return view('admin/settings', [
            'settings' => [
                'stripe_product_starter_pack' => Setting::value('stripe_product_starter_pack', ''),
                'stripe_price_starter_pack' => Setting::value('stripe_price_starter_pack', (string) config('ownpack.stripe_price_starter_pack')),
                'stripe_product_pilot' => Setting::value('stripe_product_pilot', ''),
                'stripe_price_pilot' => Setting::value('stripe_price_pilot', (string) config('ownpack.stripe_price_pilot')),
                'download_expiry_days' => Setting::value('download_expiry_days', (string) config('ownpack.download_expiry_days')),
                'admin_email' => Setting::value('admin_email', (string) config('ownpack.admin_email')),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'stripe_product_starter_pack' => ['nullable', 'string', 'max:255'],
            'stripe_price_starter_pack' => ['nullable', 'string', 'max:255'],
            'stripe_product_pilot' => ['nullable', 'string', 'max:255'],
            'stripe_price_pilot' => ['nullable', 'string', 'max:255'],
            'download_expiry_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'admin_email' => ['nullable', 'email', 'max:255'],
        ]);

        foreach ($validated as $key => $value) {
            Setting::put($key, (string) $value);
        }

        // Grant the app role for the configured admin, if that person has
        // already signed in through Albert Pass.
        $adminEmail = $validated['admin_email'] ?? '';

        if ($adminEmail !== '') {
            $adminUser = User::where('email', $adminEmail)->first();

            if ($adminUser) {
                UserRole::grant($adminUser, 'admin');
            }
        }

        // The per-app Stripe mapping (ownpack_stripe_products) is the source
        // checkout reads, so keep it in sync with what the admin typed.
        foreach (Product::all() as $product) {
            if ($product->kind === 'starter_pack') {
                StripeProduct::updateOrCreate(
                    ['app_product_id' => $product->id],
                    [
                        'stripe_product_id' => $validated['stripe_product_starter_pack'] ?: null,
                        'stripe_price_id' => $validated['stripe_price_starter_pack'] ?: null,
                    ]
                );
            } elseif ($product->kind === 'pilot') {
                StripeProduct::updateOrCreate(
                    ['app_product_id' => $product->id],
                    [
                        'stripe_product_id' => $validated['stripe_product_pilot'] ?: null,
                        'stripe_price_id' => $validated['stripe_price_pilot'] ?: null,
                    ]
                );
            }
        }

        AdminAction::record($request->user(), 'settings_updated', null, 'download expiry '.$validated['download_expiry_days'].' days');

        return redirect()->route('admin.settings.index')
            ->with('status', 'Settings saved.');
    }
}
