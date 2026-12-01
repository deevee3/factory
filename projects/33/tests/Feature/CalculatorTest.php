<?php

namespace Tests\Feature;

use App\Models\Calculation;
use App\Models\User;
use Tests\TestCase;

class CalculatorTest extends TestCase
{
    public function test_the_calculator_page_renders_for_a_visitor(): void
    {
        $response = $this->get('/calculator');

        $response->assertOk();
        $response->assertSee('Freelancer Hourly Rate Calculator');
        $response->assertSee('estimated_hours');
        // The form is pre-filled with the PRD sample dataset.
        $response->assertSee('value="5000"', false);
    }

    public function test_a_visitor_can_calculate_without_an_account(): void
    {
        $before = Calculation::count();

        // The PRD sample dataset. The PRD says the result is $210/hr, but its
        // own rule gives (5000 - 300 - 1000) / 20 = $185.00; the app follows
        // the rule, and this is the number the user actually sees.
        $response = $this->post('/calculator', [
            'project_value' => 5000,
            'expenses' => 300,
            'target_profit' => 1000,
            'estimated_hours' => 20,
        ]);

        $response->assertOk();
        $response->assertSee('$185.00');

        // A visitor is not stored: saving a calculation needs an account.
        $this->assertSame($before, Calculation::count());
    }

    public function test_a_valid_calculation_shows_exactly_one_cta(): void
    {
        $response = $this->post('/calculator', [
            'project_value' => 5000,
            'expenses' => 300,
            'target_profit' => 1000,
            'estimated_hours' => 20,
        ]);

        $response->assertOk();
        $response->assertSee('Get the pricing template — $19');

        // The conversion rule fires once, not twice.
        $this->assertSame(1, substr_count($response->getContent(), 'Get the pricing template'));
    }

    public function test_zero_hours_is_reported_as_invalid_and_shows_no_cta(): void
    {
        $response = $this->post('/calculator', [
            'project_value' => 5000,
            'expenses' => 300,
            'target_profit' => 1000,
            'estimated_hours' => 0,
        ]);

        $response->assertOk();
        $response->assertSee('Estimated hours must be greater than 0');
        $response->assertDontSee('Get the pricing template');
    }

    public function test_missing_inputs_are_rejected(): void
    {
        $response = $this->post('/calculator', ['project_value' => 5000]);

        // Laravel redirects a failed web form back to the page with the errors.
        $response->assertRedirect();
        $response->assertSessionHas('errors');
        $this->assertStringContainsString(
            'estimated hours',
            strtolower(implode(' ', session('errors')->all()))
        );
    }

    public function test_a_free_signed_in_user_saves_the_calculation(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_calc_1']);

        $before = Calculation::count();

        $response = $this->actingAs($user)->post('/calculator', [
            'project_value' => 6000,
            'expenses' => 400,
            'target_profit' => 1200,
            'estimated_hours' => 16,
        ]);

        $response->assertOk();
        $response->assertSee('$275.00');

        $this->assertSame($before + 1, Calculation::count());

        $saved = Calculation::where('user_id', $user->id)->first();
        $this->assertSame(275.0, $saved->hourly_rate);
        $this->assertTrue($saved->valid);
    }

    public function test_the_saved_calculation_shows_on_the_dashboard(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_calc_2']);

        $this->actingAs($user)->post('/calculator', [
            'project_value' => 3000,
            'expenses' => 200,
            'target_profit' => 600,
            'estimated_hours' => 10,
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('$220.00/hr');
    }
}
