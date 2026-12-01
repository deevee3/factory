<?php

namespace Database\Seeders;

use App\Models\Check;
use App\Models\Message;
use App\Models\Rule;
use App\Models\Target;
use App\Models\Teardown;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Day-one seed data from the PRD: the three trigger rules with their
     * keyword maps, and the Acme Checkout Co. sample target, check, teardown
     * and message. Re-running the seeder never duplicates rows.
     */
    public function run(): void
    {
        $this->call([TriggerRuleSeeder::class]);

        $demoUser = User::firstOrCreate(
            ['workos_id' => 'workos_seed_maya'],
            ['email' => 'maya@acmecheckout.example.com', 'name' => 'Maya (sample)', 'role' => 'free']
        );

        $target = Target::firstOrCreate(
            ['url' => 'https://acmecheckout.example.com/checkout'],
            [
                'user_id' => $demoUser->id,
                'company' => 'Acme Checkout Co.',
                'recipient_name' => 'Maya',
                'recipient_email' => 'maya@acmecheckout.example.com',
                'trigger_type' => 'broken_checkout_page',
                'status' => 'trigger_found',
                'last_checked_at' => now(),
            ]
        );

        if (Check::where('target_id', $target->id)->count() === 0) {
            Check::create([
                'target_id' => $target->id,
                'trigger_type' => 'broken_checkout_page',
                'status' => 'triggered',
                'evidence_text' => 'Sample evidence: the final checkout screen shows "Continue to payment" but no shipping cost line.',
                'severity' => 8,
                'checked_at' => now(),
            ]);
        }

        if (Teardown::where('target_id', $target->id)->count() === 0) {
            $teardown = Teardown::create([
                'target_id' => $target->id,
                'trigger_type' => 'broken_checkout_page',
                'issue' => 'Shipping cost appears only after the user clicks "Continue to payment".',
                'evidence' => 'Screenshot description: final checkout screen shows "Continue to payment" but no shipping cost line.',
                'why_it_matters' => 'Unexpected shipping cost causes checkout abandonment.',
                'fix' => 'Show shipping cost above "Continue to payment".',
                'estimated_impact' => '+5-10% checkout completion (proposal)',
                'generated_at' => now(),
            ]);

            Message::create([
                'teardown_id' => $teardown->id,
                'body' => implode("\n\n", [
                    'Hi Maya,',
                    'I noticed Acme Checkout Co. does not show shipping cost before the "Continue to payment" button.',
                    'Fix: show shipping cost above the payment button.',
                    'Impact: likely reduces checkout abandonment.',
                    'Reply if you want the full teardown.',
                ]),
                'status' => 'Draft',
            ]);
        }
    }
}
