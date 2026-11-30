<?php

namespace Tests\Feature;

use App\Models\BillingEvent;
use App\Models\Org;
use App\Models\PilotLimit;
use App\Models\Report;
use Laravel\Cashier\Events\WebhookReceived;
use Tests\Support\OrgFixture;
use Tests\TestCase;

class BillingTest extends TestCase
{
    /**
     * The payload shape Stripe actually sends to POST /stripe/webhook, so the
     * listener is tested against the real contract rather than a guess.
     */
    private function stripeEvent(string $type, string $customerId, int $amount): void
    {
        event(new WebhookReceived([
            'id' => 'evt_'.strtolower($type),
            'type' => $type,
            'data' => [
                'object' => [
                    'id' => 'pi_'.substr(md5($type.$customerId), 0, 12),
                    'object' => 'payment_intent',
                    'customer' => $customerId,
                    'amount' => $amount,
                    'status' => $type === 'payment_intent.succeeded' ? 'succeeded' : 'requires_payment_method',
                ],
            ],
        ]));
    }

    public function test_a_successful_org_license_payment_marks_the_org_paid_and_unlocks_export(): void
    {
        $org = Org::first();
        $org->update(['stripe_customer_id' => 'cus_license_paid']);
        $admin = OrgFixture::admin($org);

        $this->stripeEvent('payment_intent.succeeded', 'cus_license_paid', 100000);

        $this->assertSame('paid', $org->fresh()->license_status);

        $event = BillingEvent::where('org_id', $org->id)->first();
        $this->assertSame('payment_intent.succeeded', $event->event_type);
        $this->assertSame(100000, $event->amount);
        $this->assertSame('succeeded', $event->status);

        $export = $this->actingAs($admin)->get(route('report.export'));

        $export->assertOk();
        $this->assertSame('text/csv; charset=utf-8', $export->headers->get('content-type'));
        $this->assertStringContainsString('client,account_status,anchor,keyword,next_action,completed', $export->getContent());
    }

    public function test_a_failed_payment_keeps_paid_features_locked_and_records_the_failure(): void
    {
        $org = Org::first();
        $org->update(['stripe_customer_id' => 'cus_license_failed', 'license_status' => 'paid']);
        $admin = OrgFixture::admin($org);

        $this->stripeEvent('payment_intent.payment_failed', 'cus_license_failed', 100000);

        $this->assertSame('trial', $org->fresh()->license_status);

        $event = BillingEvent::where('org_id', $org->id)->latest('id')->first();
        $this->assertSame('failed', $event->status);

        $response = $this->actingAs($admin)->get(route('report.export'));

        $response->assertRedirect(route('billing'));
        $response->assertSessionHas('error');
        $this->assertStringContainsString('Org License feature', session('error'));
        $this->assertStringContainsString('$1,000', session('error'));
    }

    public function test_a_pilot_org_cannot_export_csv_or_generate_the_pilot_report(): void
    {
        $org = Org::first();
        $admin = OrgFixture::admin($org);

        $export = $this->actingAs($admin)->get(route('report.export'));
        $export->assertRedirect(route('billing'));
        $this->assertStringContainsString('Pilot Org plan', session('error'));

        $report = $this->actingAs($admin)->post(route('report.generate'), ['report_name' => 'Pilot report']);
        $report->assertRedirect(route('billing'));
        $this->assertStringContainsString('Org License feature', session('error'));

        $this->assertSame(0, Report::count());
    }

    public function test_a_paid_org_generates_a_pilot_report_from_shared_database_rows(): void
    {
        $org = Org::first();
        $org->update(['license_status' => 'paid']);
        $admin = OrgFixture::admin($org);

        OrgFixture::clientUser($org, 'Report Client One');
        OrgFixture::clientUser($org, 'Report Client Two');

        $response = $this->actingAs($admin)->post(route('report.generate'), ['report_name' => 'Cincinnati pilot report']);

        $response->assertRedirect(route('report.index'));
        $response->assertSessionHas('status');

        $report = Report::first();

        $this->assertSame('Cincinnati pilot report', $report->report_name);

        $download = $this->actingAs($admin)->get(route('report.download', $report));
        $download->assertOk();

        $csv = $download->getContent();
        $this->assertStringContainsString('Report Client One', $csv);
        $this->assertStringContainsString('Report Client Two', $csv);
        $this->assertSame(2, substr_count($csv, "\n") - 1);
    }

    public function test_checkout_is_refused_with_the_exact_env_vars_when_stripe_is_not_configured(): void
    {
        $org = Org::first();
        $admin = OrgFixture::admin($org);

        $response = $this->actingAs($admin)->post(route('billing.license'));

        $response->assertRedirect(route('billing'));
        $response->assertSessionHas('error');

        $error = session('error');
        $this->assertStringContainsString('STRIPE_KEY', $error);
        $this->assertStringContainsString('STRIPE_SECRET', $error);
        $this->assertStringContainsString('STRIPE_PRICE_ORG_LICENSE', $error);

        $this->assertSame(0, BillingEvent::count());
    }

    public function test_pilot_enrollment_sets_the_20_client_limit_even_without_stripe_keys(): void
    {
        $org = OrgFixture::org('New Pilot Org');
        $admin = OrgFixture::admin($org);

        $response = $this->actingAs($admin)->post(route('billing.pilot'));

        $response->assertRedirect(route('billing'));
        $response->assertSessionHas('status');
        $this->assertStringContainsString('Pilot Org limits are set (20 clients)', session('status'));

        $limit = PilotLimit::where('org_id', $org->id)->first();

        $this->assertNotNull($limit);
        $this->assertSame(20, $limit->max_clients);
    }

    public function test_clients_cannot_open_the_billing_page(): void
    {
        $org = Org::first();
        [$clientUser, $client] = OrgFixture::clientUser($org, 'Billing Viewer');

        $response = $this->actingAs($clientUser)->get(route('billing'));

        $response->assertRedirect('/dashboard');
        $response->assertSessionHas('error');
        $this->assertStringContainsString('Clients do not manage org billing', session('error'));
    }

    public function test_the_billing_page_shows_plan_status_and_the_retry_button(): void
    {
        $org = Org::first();
        $admin = OrgFixture::admin($org);

        $response = $this->actingAs($admin)->get(route('billing'));

        $response->assertOk();
        $response->assertSee('Pilot Org');
        $response->assertSee('Org License');
        $response->assertSee('Buy Org License ($1,000 one-time)');
        $response->assertSee('Stripe is not configured for this app yet');
    }
}
