<?php

namespace Tests\Feature;

use App\Models\AppSubscription;
use App\Models\Page;
use App\Models\SeedPage;
use App\Models\User;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SettingsAndBriefTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_save_only_a_valid_contact_email(): void
    {
        $user = User::create(['name' => 'Maya', 'email' => 'maya@example.com']);

        $this->actingAs($user)->put('/settings', ['contact_email' => 'not-an-email'])
            ->assertSessionHasErrors('contact_email');

        $this->actingAs($user)->put('/settings', ['contact_email' => 'maya@plainpage.test'])
            ->assertRedirect(route('settings'));

        $this->assertSame('maya@plainpage.test', $user->settings()->contact_email);
    }

    public function test_brief_generate_needs_a_brief(): void
    {
        $user = User::create(['name' => 'Maya', 'email' => 'maya@example.com']);
        AppSubscription::create(['user_id' => $user->id, 'plan_id' => 3, 'status' => 'active']);

        $this->actingAs($user)->post('/brief/generate', ['brief' => ''])
            ->assertSessionHasErrors('brief');
    }

    public function test_brief_generate_creates_a_draft_from_the_seed_template(): void
    {
        $user = User::create(['name' => 'Maya', 'email' => 'maya@example.com']);
        AppSubscription::create(['user_id' => $user->id, 'plan_id' => 3, 'status' => 'active']);
        $user->settings()->update(['contact_email' => 'maya@plainpage.test']);

        $this->actingAs($user)->post('/brief/generate', [
            'brief' => 'I repair laptops in Oakland. Same-day fixes for busy people.',
        ])->assertRedirect();

        $page = Page::where('user_id', $user->id)->first();
        $this->assertNotNull($page);
        $this->assertSame('I repair laptops in Oakland.', $page->title);
        $this->assertSame('Indie makers, consultants, and small businesses.', $page->audience);
        $this->assertSame('Email me at maya@plainpage.test', $page->cta);
        $this->assertSame('maya@plainpage.test', $page->contact);
        $this->assertSame('Built in under 1 hour.', $page->proof);
    }

    public function test_seed_page_exists_as_a_real_row(): void
    {
        $this->assertSame(1, SeedPage::count());
    }
}
