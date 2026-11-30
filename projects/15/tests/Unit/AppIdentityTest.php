<?php

namespace Tests\Unit;

use App\Models\CalendarEvent;
use App\Models\Import;
use App\Models\Profile;
use App\Models\Reminder;
use App\Models\Rule;
use App\Models\Suggestion;
use App\Models\User;
use App\Support\DemoData;
use Tests\TestCase;

class AppIdentityTest extends TestCase
{
    public function test_the_app_uses_the_prd_brand(): void
    {
        $this->assertSame('Afterthought', config('theme.name'));
        $this->assertSame('The assistant that notices before you ask.', config('theme.tagline'));
        $this->assertSame('#162028', config('theme.colors.primary'));
        $this->assertSame('#E4B363', config('theme.colors.accent'));
        $this->assertSame('/images/logo.svg', config('theme.logo'));
    }

    public function test_every_table_is_namespaced_with_the_app_prefix(): void
    {
        foreach ([User::class, Profile::class, Rule::class, Suggestion::class, CalendarEvent::class, Import::class, Reminder::class] as $model) {
            $this->assertTrue(
                str_starts_with((new $model)->getTable(), 'afterthought_'),
                $model.' must use an afterthought_* table',
            );
        }
    }

    public function test_the_app_namespace_and_schedule_come_from_env_not_hard_coded_values(): void
    {
        $this->assertSame('afterthought', config('factory.schema'));
        $this->assertSame(60, config('factory.rule_schedule_minutes'));
        $this->assertSame('afterthought', config('database.connections.pgsql.search_path'));
    }

    public function test_sign_in_and_billing_use_shared_placeholders_and_no_committed_secret(): void
    {
        $env = (string) file_get_contents(base_path('.env.example'));

        // Shared Albert Pass WorkOS application: placeholders only, never a real key,
        // and no app-specific WorkOS application of its own.
        $this->assertStringContainsString('WORKOS_CLIENT_ID=replace_with_the_shared_albert_pass_client_id', $env);
        $this->assertStringContainsString('WORKOS_API_KEY=replace_with_the_shared_albert_pass_api_key', $env);
        $this->assertStringContainsString('STRIPE_PRICE_PRO=replace_with_your_afterthought_pro_price_id', $env);
        $this->assertStringContainsString('STRIPE_WEBHOOK_SECRET=replace_with_your_stripe_webhook_secret', $env);

        foreach (['pk_live_', 'sk_live_', 'whsec_'] as $secretPrefix) {
            $this->assertStringNotContainsString($secretPrefix, $env, '.env.example must not contain a real Stripe secret');
        }
    }

    public function test_no_url_or_database_host_is_hardcoded_in_the_app_code(): void
    {
        $files = [];

        foreach (['app', 'routes', 'resources/views'] as $directory) {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(base_path($directory)));

            foreach ($iterator as $file) {
                if ($file->isFile()) {
                    $files[] = $file->getPathname();
                }
            }
        }

        foreach ($files as $file) {
            $contents = (string) file_get_contents($file);

            $this->assertStringNotContainsString('imac-db-host', $contents, $file.' hard-codes a database host');
            $this->assertStringNotContainsString('localhost:8000', $contents, $file.' hard-codes an app URL');
        }
    }

    public function test_the_prd_rule_table_and_keyword_map_are_seeded(): void
    {
        $rules = DemoData::rules();

        $this->assertCount(4, $rules);

        foreach ($rules as $rule) {
            foreach (['name', 'signal', 'score', 'suggestion', 'status_after_accept', 'keyword_map'] as $column) {
                $this->assertArrayHasKey($column, $rule, 'Rule "'.($rule['name'] ?? '?').'" is missing '.$column);
            }
        }

        $names = array_map(fn (array $rule) => $rule['name'], $rules);

        $this->assertContains('Invoice overdue', $names);
        $this->assertContains('Meeting within 2 hours', $names);
        $this->assertContains('Reply requested', $names);
        $this->assertContains('Newsletter', $names);
    }
}
