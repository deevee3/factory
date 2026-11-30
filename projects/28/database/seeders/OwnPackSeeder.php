<?php

namespace Database\Seeders;

use App\Models\EmailTemplate;
use App\Models\PilotSignup;
use App\Models\Product;
use App\Models\Rule;
use App\Models\Setting;
use App\Models\StripeProduct;
use Illuminate\Database\Seeder;

/**
 * OwnPack day-one seed data, exactly as the PRD lists it: the three tool
 * slots, the $99 starter pack, the $49 pilot, the rules the landing page
 * reads, the per-app Stripe product mapping, the app settings, the license
 * email templates, and the first named pilot buyer (Alex, pending).
 */
class OwnPackSeeder extends Seeder
{
    public function run(): void
    {
        $starter = Product::firstOrCreate(
            ['slug' => 'starter-pack'],
            [
                'name' => 'OwnPack Starter Pack',
                'kind' => 'starter_pack',
                'price_cents' => (int) config('ownpack.starter_pack_price_cents'),
                'description' => 'Note-taking, PDF editing, and time tracking, running on your own machine. One-time license, nothing to renew.',
                'system_requirements' => 'macOS 12+ or any recent Linux. No account needed to run the tools.',
                'license_type' => 'one_time',
                'is_published' => true,
            ]
        );

        $pilot = Product::firstOrCreate(
            ['slug' => 'ownpack-pilot'],
            [
                'name' => 'OwnPack Pilot',
                'kind' => 'pilot',
                'price_cents' => (int) config('ownpack.pilot_price_cents'),
                'description' => 'Early access to the starter pack for a named buyer in the Den. Same one-time license, same local install.',
                'system_requirements' => 'macOS 12+ or any recent Linux.',
                'license_type' => 'one_time',
                'is_published' => true,
            ]
        );

        $tools = ['note-taking', 'PDF editing', 'time tracking'];

        foreach ([$starter, $pilot] as $product) {
            foreach ($tools as $index => $tool) {
                $product->tools()->firstOrCreate(
                    ['tool_name' => $tool],
                    ['sort_order' => $index + 1]
                );
            }
        }

        $rules = [
            'cta' => config('ownpack.cta_label'),
            'pilot_cta' => config('ownpack.pilot_cta_label'),
            'trust' => config('ownpack.trust_label'),
            'tool_slots' => implode(', ', $tools),
            'starter_pack_price' => (string) config('ownpack.starter_pack_price_cents'),
            'pilot_price' => (string) config('ownpack.pilot_price_cents'),
            'first_named_buyer' => 'Alex, solo creator',
        ];

        foreach ($rules as $key => $value) {
            Rule::updateOrCreate(['rule_key' => $key], ['rule_value' => $value]);
        }

        StripeProduct::updateOrCreate(
            ['app_product_id' => $starter->id],
            [
                'stripe_product_id' => 'prod_ownpack_starter_pack',
                'stripe_price_id' => config('ownpack.stripe_price_starter_pack'),
            ]
        );

        StripeProduct::updateOrCreate(
            ['app_product_id' => $pilot->id],
            [
                'stripe_product_id' => 'prod_ownpack_pilot',
                'stripe_price_id' => config('ownpack.stripe_price_pilot'),
            ]
        );

        Setting::put('download_expiry_days', (string) config('ownpack.download_expiry_days'));
        Setting::put('admin_email', (string) config('ownpack.admin_email'));
        Setting::put('stripe_price_starter_pack', (string) config('ownpack.stripe_price_starter_pack'));
        Setting::put('stripe_price_pilot', (string) config('ownpack.stripe_price_pilot'));

        EmailTemplate::updateOrCreate(
            ['template_key' => 'license_issued'],
            [
                'subject' => 'Your OwnPack license for {product}',
                'body' => "Your OwnPack license for {product} is active.\n\nLicense key: {license_key}\nDownload link: {download_url}\n\nThis is a one-time license: local install, no recurring subscription. System requirements: {system_requirements}",
            ]
        );

        EmailTemplate::updateOrCreate(
            ['template_key' => 'download_link'],
            [
                'subject' => 'Your OwnPack download link',
                'body' => "Download {product} here: {download_url}\n\nThe link is tokenized and expires with your license. If it stops working, reply to this email and we will reissue it.",
            ]
        );

        // First named pilot buyer. Pending until Stripe records the $49 charge.
        PilotSignup::firstOrCreate(
            ['buyer_email' => 'alex@example.com'],
            [
                'buyer_name' => 'Alex',
                'amount_cents' => (int) config('ownpack.pilot_price_cents'),
                'status' => 'pending',
            ]
        );
    }
}
