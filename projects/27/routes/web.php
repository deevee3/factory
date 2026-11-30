<?php

use App\Http\Controllers\AgentDeskController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OutcomeController;
use App\Http\Controllers\RuleController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TaskController;
use App\Models\Scenario;
use App\Services\StripeBilling;
use Illuminate\Support\Facades\Route;

/*
 * Public pages: landing, pricing and sample scenarios, and help. Visitors
 * never need an account to read these.
 */
Route::get('/', function () {
    return view('welcome', [
        'scenarios' => Scenario::all(),
        'plans' => StripeBilling::PLANS,
    ]);
})->name('home');

Route::get('/help', function () {
    return view('help');
})->name('help');

/*
 * WorkOS AuthKit sign-in (shared Albert Pass application; HoldKeeper
 * registers only its own redirect URL under it).
 */
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::get('/auth/start', [AuthController::class, 'login'])->name('auth.start')->middleware('guest');
Route::get('/authenticate', [AuthController::class, 'callback'])->name('auth.callback')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

/*
 * Signed-in area: tasks, outcomes, attachments, billing, settings.
 */
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/tasks/create', [TaskController::class, 'create'])->name('tasks.create');
    Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::get('/tasks/{task}', [TaskController::class, 'show'])->name('tasks.show');
    Route::get('/tasks/{task}/edit', [TaskController::class, 'edit'])->name('tasks.edit');
    Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::post('/tasks/{task}/submit', [TaskController::class, 'submit'])->name('tasks.submit');
    Route::post('/tasks/{task}/decide', [TaskController::class, 'decide'])->name('tasks.decide');
    Route::post('/tasks/{task}/resolve', [TaskController::class, 'resolve'])->name('tasks.resolve');
    Route::post('/tasks/{task}/retry', [TaskController::class, 'retry'])->name('tasks.retry');

    Route::get('/outcomes', [OutcomeController::class, 'index'])->name('outcomes');

    Route::get('/attachments', [AttachmentController::class, 'index'])->name('attachments');
    Route::post('/attachments', [AttachmentController::class, 'store'])->name('attachments.store');
    Route::get('/attachments/{document}', [AttachmentController::class, 'download'])->name('attachments.download');
    Route::delete('/attachments/{document}', [AttachmentController::class, 'destroy'])->name('attachments.delete');

    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::post('/billing/subscribe', [BillingController::class, 'subscribe'])->name('billing.subscribe');
    Route::post('/billing/portal', [BillingController::class, 'portal'])->name('billing.portal');
    Route::post('/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');

    Route::get('/checkout/success', [BillingController::class, 'checkoutSuccess'])->name('checkout.success');
    Route::get('/checkout/cancel', [BillingController::class, 'checkoutCancel'])->name('checkout.cancel');

    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
});

/*
 * Staff-only pages. The desk is open to `agent` and `admin`; the rule editor
 * and role changes are `admin` only.
 */
Route::middleware(['auth', 'role:agent,admin'])->group(function () {
    Route::get('/agent-desk', [AgentDeskController::class, 'index'])->name('agent.desk');
    Route::get('/agent-desk/{task}', [AgentDeskController::class, 'workbench'])->name('agent.workbench');
    Route::post('/agent-desk/{task}/assign', [AgentDeskController::class, 'assign'])->name('agent.assign');
    Route::post('/agent-desk/{task}/status', [AgentDeskController::class, 'setStatus'])->name('agent.status');
    Route::post('/agent-desk/{task}/transcript', [AgentDeskController::class, 'addTranscript'])->name('agent.transcript');
    Route::post('/agent-desk/{task}/outcome', [AgentDeskController::class, 'recordOutcome'])->name('agent.outcome');
    Route::post('/agent-desk/{task}/needs-user', [AgentDeskController::class, 'markNeedsUser'])->name('agent.needs-user');
    Route::post('/agent-desk/{task}/fail', [AgentDeskController::class, 'markFailed'])->name('agent.fail');
    Route::post('/agent-desk/{task}/document', [AgentDeskController::class, 'attachDocument'])->name('agent.document');
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/rules', [RuleController::class, 'index'])->name('rules.index');
    Route::post('/rules', [RuleController::class, 'store'])->name('rules.store');
    Route::put('/rules/{rule}', [RuleController::class, 'update'])->name('rules.update');
    Route::delete('/rules/{rule}', [RuleController::class, 'destroy'])->name('rules.destroy');
    Route::put('/scenarios/{scenario}', [RuleController::class, 'updateScenario'])->name('scenarios.update');
    Route::post('/settings/{user}/role', [SettingsController::class, 'updateRole'])->name('settings.role');
});
