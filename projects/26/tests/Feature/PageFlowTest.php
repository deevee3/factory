<?php

namespace Tests\Feature;

use App\Models\ContactClick;
use App\Models\Export;
use App\Models\Page;
use App\Models\PageRevision;
use App\Models\PageView;
use App\Models\User;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class PageFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function user(): User
    {
        return User::create(['name' => 'Maya', 'email' => 'maya@example.com']);
    }

    public function test_new_page_creates_a_draft_and_opens_the_editor(): void
    {
        $user = $this->user();

        $response = $this->actingAs($user)->post('/pages');

        $response->assertRedirect();
        $page = Page::where('user_id', $user->id)->first();
        $this->assertNotNull($page);
        $this->assertSame('draft', $page->status);

        $this->actingAs($user)->get(route('pages.edit', $page))->assertOk();
    }

    public function test_save_draft_stores_fields_and_records_a_revision(): void
    {
        $user = $this->user();
        $page = Page::create(['user_id' => $user->id, 'status' => 'draft']);

        $this->actingAs($user)->post(route('pages.save', $page), [
            'title' => 'I fix bikes',
            'offer' => 'Same-day bike repair.',
            'audience' => 'People in the neighbourhood.',
            'why' => 'A plain page is enough.',
            'proof' => 'Done since 2019.',
            'cta' => 'Call me',
            'contact' => 'maya@example.com',
        ])->assertRedirect(route('pages.edit', $page));

        $page->refresh();
        $this->assertSame('I fix bikes', $page->title);
        $this->assertSame(1, PageRevision::where('page_id', $page->id)->count());
    }

    public function test_publish_requires_title_offer_cta_and_contact(): void
    {
        $user = $this->user();
        $page = Page::create(['user_id' => $user->id, 'status' => 'draft', 'title' => 'Bikes']);

        $this->actingAs($user)
            ->post(route('pages.publish', $page), ['title' => 'Bikes'])
            ->assertSessionHasErrors(['offer', 'cta', 'contact']);

        $page->refresh();
        $this->assertSame('draft', $page->status);
    }

    public function test_publish_creates_a_unique_slug_and_records_views_and_contact_clicks(): void
    {
        $user = $this->user();

        $first = Page::create([
            'user_id' => $user->id, 'title' => 'Plain page', 'offer' => 'Offer',
            'cta' => 'Email me', 'contact' => 'maya@example.com', 'status' => 'draft',
        ]);

        $this->actingAs($user)->post(route('pages.publish', $first), [
            'title' => 'Plain page', 'offer' => 'Offer', 'cta' => 'Email me', 'contact' => 'maya@example.com',
        ])->assertRedirect();

        $this->assertSame('plain-page', $first->refresh()->slug);

        // Second page with the same title gets a numbered slug.
        $second = Page::create([
            'user_id' => $user->id, 'title' => 'Plain page', 'offer' => 'Offer',
            'cta' => 'Email me', 'contact' => 'maya@example.com', 'status' => 'draft',
        ]);

        $this->actingAs($user)->post(route('pages.publish', $second), [
            'title' => 'Plain page', 'offer' => 'Offer', 'cta' => 'Email me', 'contact' => 'maya@example.com',
        ]);

        $this->assertSame('plain-page-2', $second->refresh()->slug);

        $this->get('/p/plain-page')->assertOk();
        $this->assertSame(1, PageView::where('page_id', $first->id)->count());

        $this->post(route('page.contact', 'plain-page'))->assertRedirect('mailto:maya@example.com');
        $this->assertSame(1, ContactClick::where('page_id', $first->id)->count());
    }

    public function test_a_free_user_gets_one_page_and_a_paid_user_gets_more(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post('/pages');
        $this->assertSame(1, Page::where('user_id', $user->id)->count());

        $this->actingAs($user)->post('/pages')->assertRedirect(route('dashboard'));
        $this->assertSame(1, Page::where('user_id', $user->id)->count());

        \App\Models\AppSubscription::create([
            'user_id' => $user->id, 'plan_id' => 2, 'status' => 'active', 'started_at' => now(),
        ]);

        $this->actingAs($user)->post('/pages')->assertRedirect();
        $this->assertSame(2, Page::where('user_id', $user->id)->count());
    }

    public function test_delete_removes_the_page(): void
    {
        $user = $this->user();
        $page = Page::create(['user_id' => $user->id, 'status' => 'draft']);

        $this->actingAs($user)->post(route('pages.delete', $page))->assertRedirect(route('dashboard'));
        $this->assertSame(0, Page::count());
    }

    public function test_another_users_page_is_not_accessible(): void
    {
        $owner = User::create(['name' => 'Owner', 'email' => 'owner@example.com']);
        $other = User::create(['name' => 'Other', 'email' => 'other@example.com']);
        $page = Page::create(['user_id' => $owner->id, 'status' => 'draft']);

        $this->actingAs($other)->get(route('pages.edit', $page))->assertNotFound();
    }

    public function test_export_downloads_plain_html_and_records_the_export(): void
    {
        $user = $this->user();
        \App\Models\AppSubscription::create(['user_id' => $user->id, 'plan_id' => 2, 'status' => 'active']);

        $page = Page::create([
            'user_id' => $user->id, 'title' => 'Plain page', 'offer' => 'One service.',
            'cta' => 'Email me', 'contact' => 'maya@example.com', 'slug' => 'plain-page', 'status' => 'published',
        ]);

        $response = $this->actingAs($user)->get(route('pages.export', $page));
        $response->assertOk();
        $response->assertHeader('content-disposition', 'attachment; filename="plain-page.html"');
        $response->assertSee('<h1>Plain page</h1>', false);

        $this->assertSame('plain-page.html', Export::where('page_id', $page->id)->first()->filename);
    }

    public function test_copy_review_and_export_are_locked_for_free_users(): void
    {
        $user = $this->user();
        $page = Page::create(['user_id' => $user->id, 'title' => 'A revolutionary platform', 'status' => 'draft']);

        $this->actingAs($user)->post(route('pages.copy-review', $page))
            ->assertRedirect(route('billing'));
        $this->assertSame(0, \App\Models\CopyReviewFlag::count());

        $this->actingAs($user)->get(route('pages.export', $page))->assertRedirect(route('billing'));
        $this->actingAs($user)->get('/brief')->assertRedirect(route('billing'));
    }
}
