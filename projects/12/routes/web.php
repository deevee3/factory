<?php

use App\Http\Controllers\Api\SpendRequestApiController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ApiKeyController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FraudFlagController;
use App\Http\Controllers\RuleController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SpendRequestController;
use App\Http\Controllers\TransactionController;
use App\Models\Rule;
use Illuminate\Support\Facades\Route;

/*
 * Public: the landing page (what SpendGate does, the plans, the sign-in and
 * sample-rules links) and the public sample rules page. A visitor never needs
 * an account to read the rules.
 */
Route::get('/', function () {
    $sampleTeam = \App\Models\Team::sampleTeam();

    return view('welcome', [
        'sampleRequests' => $sampleTeam ? $sampleTeam->requests()->orderBy('id')->get() : collect(),
        'planLimits' => \App\Models\PlanLimit::all(),
        'plans' => \App\Services\StripeBilling::PLANS,
    ]);
})->name('home');

Route::get('/sample-rules', function () {
    return view('rules/sample', [
        'rules' => Rule::publicDefaults(),
        'keywords' => \App\Models\Keyword::whereNull('team_id')->orderBy('id')->get(),
        'categories' => \App\Models\MerchantCategory::whereNull('team_id')->orderBy('status')->orderBy('name')->get(),
    ]);
})->name('rules.sample');

/*
 * WorkOS AuthKit sign-in through the shared Albert Pass application.
 * Cashier registers POST /stripe/webhook itself.
 */
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::get('/auth/start', [AuthController::class, 'login'])->name('auth.start')->middleware('guest');
Route::get('/authenticate', [AuthController::class, 'callback'])->name('auth.callback')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

/*
 * Signed-in area: the spend loop, receipts, flags, rules, keys, settings,
 * billing, and the audit export.
 */
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/requests/create', [SpendRequestController::class, 'create'])->name('requests.create');
    Route::post('/requests', [SpendRequestController::class, 'store'])->name('requests.store');

    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions');
    Route::get('/transactions/export', [TransactionController::class, 'export'])->name('transactions.export');
    Route::get('/transactions/{request}', [TransactionController::class, 'show'])->name('transactions.show');

    Route::get('/flags', [FraudFlagController::class, 'index'])->name('flags');
    Route::get('/flags/export', [FraudFlagController::class, 'export'])->name('flags.export');
    Route::post('/flags/{flag}/review', [FraudFlagController::class, 'review'])->name('flags.review');
    Route::post('/flags/{flag}/note', [FraudFlagController::class, 'note'])->name('flags.note');

    Route::get('/rules', [RuleController::class, 'index'])->name('rules');
    Route::post('/rules', [RuleController::class, 'store'])->name('rules.store');
    Route::put('/rules/{rule}', [RuleController::class, 'update'])->name('rules.update');
    Route::delete('/rules/{rule}', [RuleController::class, 'destroy'])->name('rules.destroy');
    Route::post('/rules/{rule}/toggle', [RuleController::class, 'toggle'])->name('rules.toggle');
    Route::post('/rules/keywords', [RuleController::class, 'addKeyword'])->name('rules.keywords');
    Route::post('/rules/categories', [RuleController::class, 'addCategory'])->name('rules.categories');

    Route::get('/api-keys', [ApiKeyController::class, 'index'])->name('api-keys');
    Route::post('/api-keys', [ApiKeyController::class, 'generate'])->name('api-keys.generate');
    Route::post('/api-keys/{key}/revoke', [ApiKeyController::class, 'revoke'])->name('api-keys.revoke');

    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::post('/settings/team', [SettingsController::class, 'renameTeam'])->name('settings.team');
    Route::post('/settings/cards', [SettingsController::class, 'createCard'])->name('settings.cards');
    Route::post('/settings/cards/{card}', [SettingsController::class, 'updateCard'])->name('settings.card');

    Route::get('/audit/export', [AuditController::class, 'export'])->name('audit.export');

    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::post('/billing/subscribe', [BillingController::class, 'subscribe'])->name('billing.subscribe');
    Route::post('/billing/portal', [BillingController::class, 'portal'])->name('billing.portal');
    Route::post('/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');
    Route::get('/checkout/success', [BillingController::class, 'checkoutSuccess'])->name('checkout.success');
    Route::get('/checkout/cancel', [BillingController::class, 'checkoutCancel'])->name('checkout.cancel');
});

/*
 * The agent-facing API. Authentication is the API key in the Authorization
 * header, not the browser session, so this route is exempt from the browser
 * CSRF token check — an agent POSTing JSON has no session token to send.
 * Without this exemption a real (non-test) POST returns 419.
 */
Route::post('/api/spend-requests', [SpendRequestApiController::class, 'store'])
    ->name('api.spend-requests')
    ->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class);

/*
 * Stripe sends the subscription lifecycle here. Cashier provides the Stripe
 * client but no route, so SpendGate owns this endpoint.
 */
Route::post('/stripe/webhook', [BillingController::class, 'webhook'])->name('stripe.webhook');
