<?php

namespace Tests\Feature;

use App\Models\ContentType;
use App\Models\FocusSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_page_starts_with_the_prd_default_labels(): void
    {
        $this->signIn();

        $response = $this->get('/settings');

        $response->assertOK();
        $response->assertSee('I checked my phone');
        $response->assertSee('I got distracted');
    }

    public function test_saved_settings_are_used_by_the_next_session(): void
    {
        $user = $this->signIn();
        $podcast = ContentType::where('name', 'Podcast')->first();

        $response = $this->put('/settings', [
            'name' => 'Nadia',
            'default_content_type_id' => $podcast->id,
            'default_duration_minutes' => 45,
            'distraction_label_1' => 'Phone check',
            'distraction_label_2' => 'Tab switch',
        ]);

        $response->assertRedirect('/settings');
        $this->assertStringContainsString('Settings saved', session('status'));

        $dashboard = $this->get('/dashboard');
        $dashboard->assertOK()->assertSee('Nadia')->assertSee('Podcast');

        // Start a session with no length: the saved default applies.
        $this->post('/sessions', ['content_type_id' => $podcast->id]);
        $session = FocusSession::where('user_id', $user->id)->first();
        $this->assertSame(45 * 60, $session->duration_seconds);

        // The custom labels appear on the focus page.
        $this->get(route('sessions.show', $session))
            ->assertOK()
            ->assertSee('Phone check')
            ->assertSee('Tab switch');
    }

    public function test_bad_settings_input_is_rejected_with_a_validation_error(): void
    {
        $user = $this->signIn();

        $response = $this->put('/settings', [
            'name' => '',
            'distraction_label_1' => 'x',
            'distraction_label_2' => 'y',
        ]);

        $response->assertSessionHasErrors('name');

        // Nothing was written, and the PRD defaults still apply.
        $this->assertSame(0, \App\Models\SessionSettings::count());
        $this->assertSame('I checked my phone', $user->preferences()->labelOne());
    }

    public function test_a_settings_page_for_a_content_type_that_no_longer_exists_is_rejected(): void
    {
        $this->signIn();

        $response = $this->put('/settings', [
            'name' => 'Nadia',
            'default_content_type_id' => 999,
            'distraction_label_1' => 'Phone check',
            'distraction_label_2' => 'Tab switch',
        ]);

        $response->assertRedirect('/settings');
        $this->assertStringContainsString('no longer exists', session('error'));
    }
}
