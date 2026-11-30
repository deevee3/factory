<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    public function test_settings_shows_the_albert_pass_email_and_no_local_password(): void
    {
        $user = User::create([
            'workos_user_id' => 'workos_settings',
            'email' => 'taste@example.com',
            'name' => 'Taste',
        ]);

        $response = $this->actingAs($user)->get('/settings');

        $response->assertOk();
        $response->assertSee('taste@example.com');
        $response->assertSee('There is no local password');
        $response->assertSee('Taste profile');
    }

    public function test_the_taste_profile_is_saved_to_recommender_profiles(): void
    {
        $user = User::create([
            'workos_user_id' => 'workos_profile',
            'email' => 'profile@example.com',
            'name' => 'Profile user',
        ]);

        $this->actingAs($user)->put('/settings', [
            'name' => 'Renamed user',
            'taste_tags' => 'Comfort food, Curated finds',
            'dietary_need' => 'Vegetarian',
            'budget_preference' => '$10–25',
            'city' => 'Cincinnati',
        ])->assertRedirect('/settings');

        $profile = $user->profile();
        $this->assertSame('Comfort food, Curated finds', $profile->taste_tags);
        $this->assertSame('Vegetarian', $profile->dietary_need);
        $this->assertSame('$10–25', $profile->budget_preference);
        $this->assertSame('Cincinnati', $profile->city);
        $this->assertSame('Renamed user', $user->refresh()->name);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Comfort food, Curated finds');
    }

    public function test_the_ask_form_defaults_to_the_saved_taste_profile(): void
    {
        $user = User::create([
            'workos_user_id' => 'workos_defaults',
            'email' => 'defaults@example.com',
            'name' => 'Defaults',
        ]);
        $profile = $user->profile();
        $profile->update(['budget_preference' => '$50–80', 'dietary_need' => 'Vegetarian']);

        $response = $this->actingAs($user)->get('/asks');

        $response->assertOk();
        $response->assertSee('$50–80', false);
        $response->assertSee('Vegetarian');
        $response->assertSee('City, occasion, budget band, vibe, dietary need');
    }
}
