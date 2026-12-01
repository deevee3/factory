<?php

namespace Database\Seeders;

use App\Models\BillingPlan;
use App\Models\Member;
use App\Models\Team;
use App\Models\WebhookToken;
use App\Services\Workspace;
use Illuminate\Database\Seeder;

/*
 * UndoLedger seed data: the AcmeOps team on the paid pilot with its demo
 * webhook token, the demo team member, the billing plan rows, and the three
 * sample actions in the AcmeOps timeline (each with its create/execute audit
 * events). The shipped undo rules are not seeded here — the migration that
 * creates undo_ledger_action_rules ships them, so a fresh database has them
 * without any seeding.
 *
 * Re-running the seeder does not duplicate rows.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $acme = Team::firstOrCreate(
            ['name' => 'AcmeOps'],
            [
                'plan' => 'paid_pilot',
                'webhook_token' => 'demo-token',
            ],
        );

        Member::firstOrCreate(
            ['team_id' => $acme->id, 'email' => 'caution@example.com'],
            [
                'workos_user_id' => null,
                'role' => 'member',
            ],
        );

        WebhookToken::firstOrCreate(
            ['team_id' => $acme->id, 'token' => 'demo-token'],
            ['status' => 'active'],
        );

        BillingPlan::firstOrCreate(
            ['team_id' => $acme->id, 'plan_name' => 'Free demo'],
            [
                'status' => 'active',
                'started_at' => now(),
            ],
        );

        BillingPlan::firstOrCreate(
            ['team_id' => $acme->id, 'plan_name' => 'Team pilot'],
            [
                'stripe_product_id' => 'prod_undo_ledger_pilot',
                'stripe_price_id' => config('services.stripe.price_pilot'),
                'status' => 'active',
                'started_at' => now(),
            ],
        );

        if ($acme->actions()->count() === 0) {
            app(Workspace::class)->provisionSampleActions($acme, null);
        }
    }
}
