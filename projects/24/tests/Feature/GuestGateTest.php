<?php

namespace Tests\Feature;

use Tests\TestCase;

class GuestGateTest extends TestCase
{
    /**
     * A visitor can see the landing page and the sign-in page, but cannot
     * draw, save, export, or open a weekly set.
     */
    public function test_guests_are_sent_to_sign_in_for_every_app_page(): void
    {
        foreach (['/dashboard', '/billing', '/saved', '/saved/export', '/weekly', '/history', '/settings'] as $path) {
            $response = $this->get($path);

            $response->assertRedirect('/login');
        }
    }

    public function test_a_guest_cannot_open_a_specific_draw(): void
    {
        $response = $this->get('/draws/1');

        $response->assertRedirect('/login');
    }

    public function test_public_pages_stay_public(): void
    {
        $this->get('/')->assertOk();
        $this->get('/login')->assertOk();
    }
}
