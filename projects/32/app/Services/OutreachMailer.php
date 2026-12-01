<?php

namespace App\Services;

/**
 * Outreach send is a bypass: it only logs/records, and a missing or broken
 * SMTP config never decides whether the app works. "Configured" means the PRD's
 * SMTP_* env values are real, not the placeholders in .env.example.
 */
class OutreachMailer
{
    public static function configured(): bool
    {
        $smtp = config('mail.mailers.smtp', []);

        foreach (['host', 'username', 'password'] as $key) {
            $value = (string) ($smtp[$key] ?? '');

            if ($value === '' || str_contains($value, 'replace_with_')) {
                return false;
            }
        }

        return true;
    }

    /**
     * The exact env variables the user must set for SMTP send to work.
     */
    public static function missingVariables(): array
    {
        $smtp = config('mail.mailers.smtp', []);
        $missing = [];

        foreach (['SMTP_HOST' => 'host', 'SMTP_PORT' => 'port', 'SMTP_USERNAME' => 'username', 'SMTP_PASSWORD' => 'password'] as $env => $key) {
            $value = (string) ($smtp[$key] ?? '');

            if ($value === '' || str_contains($value, 'replace_with_')) {
                $missing[] = $env;
            }
        }

        return $missing;
    }
}
