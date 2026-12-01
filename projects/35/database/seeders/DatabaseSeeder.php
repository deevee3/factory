<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use App\Models\Place;
use App\Models\PlaceRule;
use App\Models\StripeProduct;
use App\Models\Venue;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Day-one data from projects/35/PRD.md: five Over-the-Rhine places, five
     * filter rules, one venue host (Cincinnati Run Club), no active subscription.
     * Safe to run more than once.
     */
    public function run(): void
    {
        $neighborhood = config('thirdplace.neighborhood');

        AppSetting::put('billing_grace_days', (string) config('thirdplace.grace_days'));
        AppSetting::put('neighborhood', $neighborhood);

        foreach (config('thirdplace.seed_places') as $place) {
            Place::updateOrCreate(
                ['name' => $place['name']],
                $place + [
                    'neighborhood' => $neighborhood,
                    'featured' => false,
                    'weekly_line' => null,
                ]
            );
        }

        foreach (config('thirdplace.filter_rules') as $rule) {
            PlaceRule::updateOrCreate(
                ['keyword' => $rule['keyword']],
                ['filter_type' => $rule['filter_type'], 'filter_value' => $rule['filter_value']]
            );
        }

        foreach (config('thirdplace.plans') as $key => $plan) {
            StripeProduct::updateOrCreate(
                ['plan_name' => $key],
                [
                    'stripe_product_id' => $plan['product'],
                    'stripe_price_id' => $plan['price'],
                    'price_cents' => $plan['price_cents'],
                ]
            );
        }

        $runClub = Place::where('name', 'Cincinnati Run Club')->first();

        Venue::updateOrCreate(
            ['email' => config('thirdplace.seed_venue')['email']],
            [
                'name' => config('thirdplace.seed_venue')['name'],
                'place_id' => $runClub?->id,
            ]
        );
    }
}
