<?php

namespace Tests\Unit;

use App\Services\OutreachMailer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OutreachMailerTest extends TestCase
{
    public function test_send_is_off_while_the_smtp_values_are_placeholders(): void
    {
        $this->assertFalse(OutreachMailer::configured());

        $missing = OutreachMailer::missingVariables();

        $this->assertContains('SMTP_HOST', $missing);
        $this->assertContains('SMTP_USERNAME', $missing);
        $this->assertContains('SMTP_PASSWORD', $missing);
    }

    public function test_send_is_on_once_real_smtp_values_are_present(): void
    {
        config([
            'mail.mailers.smtp' => [
                'transport' => 'smtp',
                'host' => 'smtp.postmarkapp.com',
                'port' => 25,
                'username' => 'real-username',
                'password' => 'real-password',
            ],
        ]);

        $this->assertTrue(OutreachMailer::configured());
        $this->assertSame([], OutreachMailer::missingVariables());
    }
}
