<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AnchorController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\InviteController;
use App\Http\Controllers\OrgController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ResourceController;
use App\Http\Controllers\SettingsController;
use App\Models\Org;
use Illuminate\Support\Facades\Route;

/*
 * Public: the landing page (Hearthline's story, the sample anchor, and the
 * links to sign-in and — once signed in — the org license checkout) plus the
 * help page and the client invite links.
 */
Route::get('/', function () {
    $org = Org::first();

    return view('welcome', [
        'org' => $org,
        'sample' => $org?->sampleAnchor(),
    ]);
})->name('home');

Route::get('/help', [HelpController::class, 'index'])->name('help');

// Client invite links are public so a client can open them before signing in.
Route::get('/invite/{token}', [InviteController::class, 'show'])->name('invites.show');

/*
 * WorkOS AuthKit sign-in through the shared Albert Pass application: this app
 * registers only its own callback/redirect URL under it.
 */
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::get('/auth/start', [AuthController::class, 'login'])->name('auth.start')->middleware('guest');
Route::get('/authenticate', [AuthController::class, 'callback'])->name('auth.callback')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

/*
 * Signed-in area. Role checks run in the controllers before any data is shown,
 * and every query is scoped to the signed-in user's org.
 */
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Client list, client home, onboarding, deactivation.
    Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
    Route::post('/clients', [ClientController::class, 'store'])->name('clients.store');
    Route::get('/clients/{client}', [ClientController::class, 'show'])->name('clients.show');
    Route::put('/clients/{client}', [ClientController::class, 'update'])->name('clients.update');
    Route::post('/clients/{client}/invite', [ClientController::class, 'invite'])->name('clients.invite');
    Route::post('/clients/{client}/deactivate', [ClientController::class, 'deactivate'])->name('clients.deactivate');
    Route::post('/clients/{client}/activate', [ClientController::class, 'activate'])->name('clients.activate');

    // Anchor workspace, completion, anchor history.
    Route::get('/clients/{client}/anchor', [AnchorController::class, 'workspace'])->name('anchors.workspace');
    Route::post('/clients/{client}/anchor', [AnchorController::class, 'store'])->name('anchors.store');
    Route::get('/clients/{client}/history', [AnchorController::class, 'history'])->name('anchors.history');
    Route::post('/anchors/{anchor}/complete', [AnchorController::class, 'complete'])->name('anchors.complete');

    // Org resources and referral path.
    Route::get('/resources', [ResourceController::class, 'index'])->name('resources.index');
    Route::post('/resources', [ResourceController::class, 'store'])->name('resources.store');
    Route::put('/resources/{resource}', [ResourceController::class, 'update'])->name('resources.update');

    // Staff report: filter, CSV export, pilot report.
    Route::get('/report', [ReportController::class, 'index'])->name('report.index');
    Route::get('/report/export', [ReportController::class, 'export'])->name('report.export');
    Route::post('/report/generate', [ReportController::class, 'generate'])->name('report.generate');
    Route::get('/report/{report}/csv', [ReportController::class, 'download'])->name('report.download');

    // Org profile, settings, account.
    Route::get('/org', [OrgController::class, 'show'])->name('org.show');
    Route::put('/org', [OrgController::class, 'update'])->name('org.update');

    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::post('/settings/access', [SettingsController::class, 'updateAccess'])->name('settings.access');

    Route::get('/account', [AccountController::class, 'show'])->name('account.show');
    Route::put('/account', [AccountController::class, 'update'])->name('account.update');

    // Stripe: one-time Org License checkout, Pilot Org ($0) enrollment, retry.
    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::post('/billing/license', [BillingController::class, 'license'])->name('billing.license');
    Route::post('/billing/pilot', [BillingController::class, 'pilot'])->name('billing.pilot');

    Route::get('/checkout/success', [BillingController::class, 'checkoutSuccess'])->name('checkout.success');
    Route::get('/checkout/cancel', [BillingController::class, 'checkoutCancel'])->name('checkout.cancel');
});
