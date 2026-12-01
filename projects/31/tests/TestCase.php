<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Feature tests need an app key for session/cookie encryption. This repo
     * ships no committed .env, so the test run supplies a throwaway key that is
     * never used outside the test suite.
     */
    public function createApplication()
    {
        if (! getenv('APP_KEY')) {
            putenv('APP_KEY=base64:'.base64_encode(str_repeat('a', 32)));
        }

        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        return $app;
    }
}
