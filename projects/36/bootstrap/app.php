<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Stripe signs its webhook payloads; the browser cannot, so CSRF is
        // skipped on this app's webhook endpoint (verified in the controller).
        $middleware->validateCsrfTokens(except: [
            'stripe/webhook',
            'webhooks/stripe/second-act',
        ]);

        // Staff-only pages (the admin review queue) check the allowlist stored
        // in second_act_app_settings.
        $middleware->alias([
            'staff' => \App\Http\Middleware\StaffOnly::class,
        ]);

        // Guests go to sign-in; signed-in users go to the dashboard.
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/dashboard');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
