<?php

namespace Tests\Feature;

use App\Models\AppSubscription;
use App\Models\Page;
use App\Models\User;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ViewRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_in_pages_render(): void
    {
        $user = User::create(['name' => 'Maya', 'email' => 'maya@example.com']);
        $page = Page::create(['user_id' => $user->id, 'title' => 'Bike repair', 'status' => 'draft']);

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('Your pages');
        $this->actingAs($user)->get('/settings')->assertOk()->assertSee('Contact email shown on your pages');
        $this->actingAs($user)->get('/billing')->assertOk()->assertSee('No plan yet');
        $this->actingAs($user)->get(route('pages.preview', $page))->assertOk()->assertSee('Bike repair');
    }

    public function test_paid_user_sees_the_brief_page_and_the_copy_review_panel(): void
    {
        $user = User::create(['name' => 'Maya', 'email' => 'maya@example.com']);
        AppSubscription::create(['user_id' => $user->id, 'plan_id' => 3, 'status' => 'active']);
        $page = Page::create(['user_id' => $user->id, 'title' => 'Bike repair', 'status' => 'draft']);

        $this->actingAs($user)->get('/brief')->assertOk()->assertSee('Describe the service in a few sentences');
        $this->actingAs($user)->get(route('pages.edit', $page))
            ->assertOk()
            ->assertSee('Copy review')
            ->assertSee('Save draft');
    }
}
