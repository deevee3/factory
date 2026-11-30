<?php

use App\Http\Controllers\AssistantController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PilotController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RuleController;
use App\Http\Controllers\SettingsController;
use App\Models\Audit;
use Illuminate\Support\Facades\Route;

// Public landing page, with the sample audit from the pattern spec shown
// read-only. Visitors cannot create, edit, or run anything here.
Route::get('/', function () {
    return view('welcome', [
        'sample' => Audit::where('status', 'public')->latest()->first(),
    ]);
})->name('home');

// WorkOS AuthKit sign-in flow (shared Albert Pass application).
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::get('/auth/start', [AuthController::class, 'login'])->name('auth.start')->middleware('guest');
Route::get('/authenticate', [AuthController::class, 'callback'])->name('auth.callback')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Signed-in area. Every audit page is scoped to the signed-in user's audits.
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Audits: create, open the workspace, rename.
    Route::post('/audits', [AuditController::class, 'store'])->name('audits.store');
    Route::get('/audits/{audit}', [AuditController::class, 'show'])->name('audits.show');
    Route::put('/audits/{audit}', [AuditController::class, 'update'])->name('audits.update');

    // Sample tasks.
    Route::get('/audits/{audit}/tasks', [AuditController::class, 'tasks'])->name('audits.tasks');
    Route::post('/audits/{audit}/tasks', [AuditController::class, 'addTask'])->name('audits.tasks.store');
    Route::delete('/tasks/{task}', [AuditController::class, 'removeTask'])->name('tasks.delete');

    // Rules editor.
    Route::get('/audits/{audit}/rules', [RuleController::class, 'index'])->name('audits.rules');
    Route::post('/audits/{audit}/rules', [RuleController::class, 'store'])->name('audits.rules.store');
    Route::put('/rules/{rule}', [RuleController::class, 'update'])->name('rules.update');
    Route::delete('/rules/{rule}', [RuleController::class, 'destroy'])->name('rules.delete');

    // Assistant preview: Ask me, Why did you use this?, Forget this.
    Route::get('/audits/{audit}/preview', [AssistantController::class, 'preview'])->name('audits.preview');
    Route::post('/audits/{audit}/ask', [AssistantController::class, 'ask'])->name('audits.ask');
    Route::post('/audits/{audit}/why', [AssistantController::class, 'why'])->name('audits.why');
    Route::post('/audits/{audit}/forget', [AssistantController::class, 'forget'])->name('audits.forget');

    // Audit report, CSV export, history, detail ledger.
    Route::get('/audits/{audit}/report', [ReportController::class, 'report'])->name('audits.report');
    Route::get('/audits/{audit}/report.csv', [ReportController::class, 'csv'])->name('audits.csv');
    Route::get('/audits/{audit}/history', [ReportController::class, 'history'])->name('audits.history');
    Route::get('/audits/{audit}/details', [ReportController::class, 'ledger'])->name('audits.details');

    // Pilot status for the named buyer.
    Route::get('/audits/{audit}/pilot', [PilotController::class, 'show'])->name('audits.pilot');
    Route::post('/audits/{audit}/pilot', [PilotController::class, 'record'])->name('audits.pilot.record');

    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::post('/billing/subscribe', [BillingController::class, 'subscribe'])->name('billing.subscribe');
    Route::post('/billing/portal', [BillingController::class, 'portal'])->name('billing.portal');
    Route::post('/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');

    Route::get('/checkout/success', [BillingController::class, 'checkoutSuccess'])->name('checkout.success');
    Route::get('/checkout/cancel', [BillingController::class, 'checkoutCancel'])->name('checkout.cancel');
});
