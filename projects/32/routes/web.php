<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OutreachController;
use App\Http\Controllers\RuleController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TargetController;
use App\Http\Controllers\TeardownController;
use App\Models\Rule;
use App\Models\Teardown;
use Illuminate\Support\Facades\Route;

/*
 * Public: the landing page (what the app does, the sample teardown from the
 * seeded data, the plan cards, and the Albert Pass sign-in button).
 */
Route::get('/', function () {
    return view('welcome', [
        'rules' => Rule::orderByDesc('severity')->get(),
        'sampleTeardown' => Teardown::orderBy('id')->first(),
    ]);
})->name('home');

/*
 * WorkOS AuthKit sign-in. SignalTeardown has no WorkOS application of its own:
 * it uses the shared Albert Pass application and registers only its own
 * redirect URL under it.
 */
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::get('/auth/start', [AuthController::class, 'login'])->name('auth.start')->middleware('guest');
Route::get('/authenticate', [AuthController::class, 'callback'])->name('auth.callback')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

/*
 * Signed-in area: dashboard, trigger rules, target URLs, teardowns, the
 * outreach queue, settings and billing.
 */
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/run-checks', [DashboardController::class, 'runChecks'])->name('dashboard.run-checks');

    Route::get('/rules', [RuleController::class, 'index'])->name('rules.index');
    Route::put('/rules/{rule}', [RuleController::class, 'update'])->name('rules.update');

    Route::get('/targets', [TargetController::class, 'index'])->name('targets.index');
    Route::post('/targets', [TargetController::class, 'store'])->name('targets.store');
    Route::post('/targets/{target}/check', [TargetController::class, 'check'])->name('targets.check');

    Route::get('/teardowns', [TeardownController::class, 'index'])->name('teardowns.index');
    Route::post('/teardowns/generate', [TeardownController::class, 'generate'])->name('teardowns.generate');

    Route::get('/outreach', [OutreachController::class, 'index'])->name('outreach.index');
    Route::get('/outreach/export', [OutreachController::class, 'export'])->name('outreach.export');
    Route::put('/outreach/{message}', [OutreachController::class, 'update'])->name('outreach.update');
    Route::post('/outreach/{message}/send', [OutreachController::class, 'send'])->name('outreach.send');
    Route::post('/outreach/{message}/mark-sent', [OutreachController::class, 'markSent'])->name('outreach.mark-sent');

    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::post('/settings/test-db', [SettingsController::class, 'testConnection'])->name('settings.test-db');

    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::post('/billing/subscribe', [BillingController::class, 'subscribe'])->name('billing.subscribe');
    Route::post('/billing/portal', [BillingController::class, 'portal'])->name('billing.portal');
    Route::post('/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');

    Route::get('/checkout/success', [BillingController::class, 'checkoutSuccess'])->name('checkout.success');
    Route::get('/checkout/cancel', [BillingController::class, 'checkoutCancel'])->name('checkout.cancel');
});
