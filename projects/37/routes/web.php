<?php

use App\Http\Controllers\ActionController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\WebhookIntakeController;
use App\Models\ActionRule;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public pages
|--------------------------------------------------------------------------
|
| The landing page and sign-in are open. Everything else needs a WorkOS
| session; bootstrap/app.php sends guests to /login.
|
*/

Route::get('/', function () {
    return view('welcome', [
        'rules' => ActionRule::query()->orderBy('id')->get(),
    ]);
})->name('home');

Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::get('/auth/start', [AuthController::class, 'login'])->name('auth.start')->middleware('guest');
Route::get('/authenticate', [AuthController::class, 'callback'])->name('auth.callback')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

/*
|--------------------------------------------------------------------------
| The undo ledger
|--------------------------------------------------------------------------
|
| HTML pages and the PRD's API endpoints share the same controllers, so every
| button on every page hits a real server endpoint. Cashier registers
| POST /stripe/webhook; AppServiceProvider listens to the WebhookReceived
| event it dispatches to set the team plan.
|
*/

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [ActionController::class, 'dashboard'])->name('dashboard');

    // Action timeline, detail and undo confirmation.
    Route::get('/actions', [ActionController::class, 'index'])->name('actions.index');
    Route::get('/actions/{id}', [ActionController::class, 'show'])->name('actions.show');
    Route::get('/actions/{id}/confirm', [ActionController::class, 'confirm'])->name('actions.confirm');
    Route::put('/actions/{id}', [ActionController::class, 'update'])->name('actions.update');

    // PRD API endpoints.
    Route::post('/undo-ledger/actions', [ActionController::class, 'store'])->name('actions.store');
    Route::post('/undo-ledger/actions/{id}/execute', [ActionController::class, 'execute'])->name('actions.execute');
    Route::post('/undo-ledger/actions/{id}/undo', [ActionController::class, 'undo'])->name('actions.undo');
    Route::delete('/undo-ledger/actions/{id}/delete', [ActionController::class, 'destroy'])->name('actions.destroy');
    Route::get('/undo-ledger/audit', [AuditController::class, 'api'])->name('audit.api');
    Route::get('/undo-ledger/audit/export', [AuditController::class, 'export'])->name('audit.export');
    Route::get('/undo-ledger/settings', [SettingsController::class, 'apiShow'])->name('settings.api.show');
    Route::put('/undo-ledger/settings', [SettingsController::class, 'apiUpdate'])->name('settings.api.update');

    // Audit trail page.
    Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');

    // Team workspace and webhook settings.
    Route::get('/team', [TeamController::class, 'workspace'])->name('team.workspace');
    Route::post('/team', [TeamController::class, 'create'])->name('team.create');
    Route::post('/team/members', [TeamController::class, 'addMember'])->name('team.addMember');
    Route::get('/webhook', [TeamController::class, 'webhook'])->name('webhook.index');
    Route::post('/webhook/tokens', [TeamController::class, 'generateToken'])->name('webhook.token.generate');
    Route::post('/webhook/tokens/revoke', [TeamController::class, 'revokeToken'])->name('webhook.token.revoke');

    // Settings: account, team, members, undo rule overrides, billing plan.
    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::post('/settings/overrides', [SettingsController::class, 'addOverride'])->name('settings.override.add');
    Route::delete('/settings/overrides/{id}', [SettingsController::class, 'removeOverride'])->name('settings.override.remove');

    // Billing.
    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::post('/billing/subscribe', [BillingController::class, 'subscribe'])->name('billing.subscribe');
    Route::post('/billing/portal', [BillingController::class, 'portal'])->name('billing.portal');
    Route::post('/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');
    Route::get('/checkout/success', [BillingController::class, 'checkoutSuccess'])->name('checkout.success');
    Route::get('/checkout/cancel', [BillingController::class, 'checkoutCancel'])->name('checkout.cancel');
});

/*
|--------------------------------------------------------------------------
| Agent webhook intake
|--------------------------------------------------------------------------
|
| POST /api/undo-ledger/actions is authenticated by the team's webhook token,
| not a browser session, so it is exempt from CSRF (bootstrap/app.php) and
| rate limited (30 requests per minute per caller).
|
*/
Route::post('/api/undo-ledger/actions', [WebhookIntakeController::class, 'store'])
    ->middleware('throttle:30,1')
    ->name('webhook.intake');
