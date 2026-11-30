<?php

namespace Tests\Feature;

use App\Models\ExportLog;
use App\Models\User;
use App\Models\WeeklySet;
use Laravel\Cashier\Subscription;
use Tests\TestCase;

class WeeklySetTest extends TestCase
{
    private function user(string $id): User
    {
        return User::create([
            'workos_id' => $id,
            'email' => $id.'@example.com',
            'name' => ucfirst($id),
        ]);
    }

    private function pilot(User $user): void
    {
        Subscription::create([
            'user_id' => $user->id,
            'type' => 'default',
            'stripe_id' => 'sub_test_pilot',
            'stripe_status' => 'active',
            'stripe_price' => 'price_test_pilot',
        ]);

        $user->syncPlan();
    }

    public function test_the_seeded_weekly_set_is_listed_for_every_signed_in_user(): void
    {
        $this->actingAs($this->user('weekly_free'));

        $response = $this->get('/weekly');

        $response->assertOk();
        $response->assertSee('Week 1: offers you can build this week');
        $response->assertSee('Pilot members see the cards');
    }

    public function test_a_free_user_cannot_open_the_cards_of_a_weekly_set(): void
    {
        $this->actingAs($this->user('weekly_free2'));
        $set = WeeklySet::first();

        $response = $this->get(route('weekly.show', $set->id));

        $response->assertOk();
        $response->assertSee('part of the Pilot plan');
        $response->assertDontSee('Standing-offer one-pager');
    }

    public function test_a_pilot_member_sees_the_cards_of_a_weekly_set(): void
    {
        $user = $this->user('weekly_pilot');
        $this->pilot($user);
        $this->actingAs($user);

        $set = WeeklySet::first();

        $this->get(route('weekly.show', $set->id))
            ->assertOk()
            ->assertSee('Standing-offer one-pager')
            ->assertSee('Referral swap circles');
    }

    public function test_exporting_a_weekly_set_requires_the_pilot_plan(): void
    {
        $this->actingAs($this->user('weekly_free3'));
        $set = WeeklySet::first();

        $response = $this->get(route('weekly.export', ['set' => $set->id, 'format' => 'csv']));

        $response->assertRedirect('/billing');
        $response->assertSessionHas('error');
        $this->assertSame(0, ExportLog::count());
    }

    public function test_a_pilot_member_exports_a_weekly_set_as_csv_and_json(): void
    {
        $user = $this->user('weekly_pilot2');
        $this->pilot($user);
        $this->actingAs($user);

        $set = WeeklySet::first();

        $csv = $this->get(route('weekly.export', ['set' => $set->id, 'format' => 'csv']));
        $csv->assertOk();
        $this->assertStringContainsString('"Tools","Standing-offer one-pager"', $csv->getContent());

        $json = $this->get(route('weekly.export', ['set' => $set->id, 'format' => 'json']));
        $json->assertOk();

        $payload = json_decode($json->getContent(), true);
        $this->assertSame($set->title, $payload['set']);
        $this->assertCount(5, $payload['cards']);

        $this->assertSame(2, ExportLog::count());
        $this->assertSame('weekly_set', ExportLog::first()->export_type);
    }
}
