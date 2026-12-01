<?php

namespace Tests\Unit;

use App\Models\Calculation;
use PHPUnit\Framework\TestCase;

class CalculationTest extends TestCase
{
    /**
     * The PRD rule: rate = (project value - expenses - target profit) / hours.
     * The PRD sample dataset is 5000 / 300 / 1000 / 20. Its stated result,
     * "$210/hr", does not follow from its own rule: (5000 - 300 - 1000) / 20
     * = 185.00. The app implements the rule, so this is what the user sees.
     */
    public function test_the_prd_sample_dataset_follows_the_prd_rule(): void
    {
        $this->assertSame(185.0, Calculation::hourlyRate(5000, 300, 1000, 20));
    }

    public function test_the_rate_is_rounded_to_cents(): void
    {
        // (1000 - 100 - 200) / 7 = 100
        $this->assertSame(100.0, Calculation::hourlyRate(1000, 100, 200, 7));
        // (500 - 0 - 0) / 3 = 166.67
        $this->assertSame(166.67, Calculation::hourlyRate(500, 0, 0, 3));
    }

    public function test_zero_hours_is_not_a_valid_calculation(): void
    {
        $this->assertNull(Calculation::hourlyRate(5000, 300, 1000, 0));
    }

    public function test_negative_hours_are_not_a_valid_calculation(): void
    {
        $this->assertNull(Calculation::hourlyRate(5000, 300, 1000, -5));
    }
}
