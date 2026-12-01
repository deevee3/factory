<?php

use App\Http\Controllers\AdAccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\BriefBuilderController;
use App\Http\Controllers\BriefPackController;
use App\Http\Controllers\CaseStudyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PilotController;
use App\Http\Controllers\RuleLibraryController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\WeeklyPipelineController;
use App\Models\AdCreative;
use App\Models\PlanLimit;
use App\Services\BriefGenerator;
use Illuminate\Support\Facades\Route;

// Public landing page: offer, pricing, seeded sample brief, entry points.
Route::get('/', function () {
    $winner = AdCreative::whereNull('user_id')->where('winner_id', 'W1')->first();

    return view('welcome', [
        'plans' => PlanLimit::orderBy('id')->get(),
        'sampleWinner' => $winner,
        'sample' => $winner ? (new BriefGenerator())->generate($winner, 5) : [],
    ]);
})->name('home');

// WorkOS AuthKit sign-in through the shared Albert Pass application.
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::get('/auth/start', [AuthController::class, 'login'])->name('auth.start')->middleware('guest');
Route::get('/authenticate', [AuthController::class, 'callback'])->name('auth.callback')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Signed-in area: every AdLoop page in the PRD.
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Free proof-only pilot: pilot record plus a starter pack.
    Route::get('/pilot/start', [PilotController::class, 'start'])->name('pilot.start');

    // Ad account import (CSV upload or paste).
    Route::get('/import', [AdAccountController::class, 'index'])->name('import');
    Route::post('/import', [AdAccountController::class, 'import'])->name('import.save');
    Route::post('/import/clear', [AdAccountController::class, 'clear'])->name('import.clear');

    // Brief builder.
    Route::get('/briefs/new', [BriefBuilderController::class, 'create'])->name('briefs.create');
    Route::post('/briefs/generate', [BriefBuilderController::class, 'generate'])->name('briefs.generate');
    Route::post('/products', [BriefBuilderController::class, 'storeProduct'])->name('products.store');

    // Brief packs, export preview, downloads, archiving, delete.
    Route::get('/packs', [BriefPackController::class, 'index'])->name('packs.index');
    Route::get('/packs/{pack}', [BriefPackController::class, 'show'])->name('packs.show');
    Route::get('/packs/{pack}/export', [BriefPackController::class, 'exportPreview'])->name('packs.export');
    Route::post('/packs/{pack}/download', [BriefPackController::class, 'download'])->name('packs.download');
    Route::post('/packs/{pack}/archive', [BriefPackController::class, 'archive'])->name('packs.archive');
    Route::delete('/packs/{pack}', [BriefPackController::class, 'destroy'])->name('packs.delete');

    // Weekly pipeline.
    Route::get('/weekly', [WeeklyPipelineController::class, 'index'])->name('weekly');
    Route::post('/weekly/generate', [WeeklyPipelineController::class, 'generate'])->name('weekly.generate');

    // Case study pack.
    Route::get('/case-studies', [CaseStudyController::class, 'index'])->name('case-studies');
    Route::post('/case-studies', [CaseStudyController::class, 'store'])->name('case-studies.store');
    Route::get('/case-studies/{study}/export', [CaseStudyController::class, 'export'])->name('case-studies.export');

    // Rule library.
    Route::get('/rules', [RuleLibraryController::class, 'index'])->name('rules');
    Route::post('/rules/{rule}', [RuleLibraryController::class, 'updateRule'])->name('rules.update');
    Route::post('/maps/{table}/{id}', [RuleLibraryController::class, 'updateMap'])->name('maps.update');

    // Settings / account, including the shared-database connect/disconnect.
    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::post('/settings/db', [SettingsController::class, 'database'])->name('settings.db');

    // Stripe billing (Cashier), AdLoop's own plans.
    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::post('/billing/subscribe', [BillingController::class, 'subscribe'])->name('billing.subscribe');
    Route::post('/billing/portal', [BillingController::class, 'portal'])->name('billing.portal');
    Route::post('/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');

    Route::get('/checkout/success', [BillingController::class, 'checkoutSuccess'])->name('checkout.success');
    Route::get('/checkout/cancel', [BillingController::class, 'checkoutCancel'])->name('checkout.cancel');
});
