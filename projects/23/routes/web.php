<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HelperController;
use App\Http\Controllers\MedicationController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SummaryController;
use App\Http\Controllers\TaskController;
use App\Models\Workspace;
use Illuminate\Support\Facades\Route;

// Public landing page. Visitors see the story, the plans, and the seeded
// demo household — no care data is created or touched before sign-in.
Route::get('/', function () {
    $demo = Workspace::whereNull('user_id')->first();

    return view('welcome', [
        'demo' => $demo,
        'demoTasks' => $demo ? $demo->openTasks() : collect(),
        'plans' => config('factory.plans'),
    ]);
})->name('home');

// WorkOS AuthKit sign-in flow (shared Albert Pass application).
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::get('/auth/start', [AuthController::class, 'login'])->name('auth.start')->middleware('guest');
Route::get('/authenticate', [AuthController::class, 'callback'])->name('auth.callback')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Signed-in area. Every route here requires a WorkOS-authenticated session,
// and every record is scoped to the signed-in user's workspace.
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Care tasks: add, edit, complete, delete, assign a helper.
    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks');
    Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::get('/tasks/{task}', [TaskController::class, 'show'])->name('tasks.show');
    Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::post('/tasks/{task}/done', [TaskController::class, 'markDone'])->name('tasks.done');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');

    // Medications: schedule and refill dates.
    Route::get('/medications', [MedicationController::class, 'index'])->name('medications');
    Route::post('/medications', [MedicationController::class, 'store'])->name('medications.store');
    Route::post('/medications/{medication}/done', [MedicationController::class, 'markDone'])->name('medications.done');
    Route::delete('/medications/{medication}', [MedicationController::class, 'destroy'])->name('medications.destroy');

    // Appointments: provider visits and follow-ups.
    Route::get('/appointments', [AppointmentController::class, 'index'])->name('appointments');
    Route::post('/appointments', [AppointmentController::class, 'store'])->name('appointments.store');
    Route::post('/appointments/{appointment}/done', [AppointmentController::class, 'markDone'])->name('appointments.done');
    Route::delete('/appointments/{appointment}', [AppointmentController::class, 'destroy'])->name('appointments.destroy');

    // Helpers: family helpers and their task assignments.
    Route::get('/helpers', [HelperController::class, 'index'])->name('helpers');
    Route::post('/helpers', [HelperController::class, 'store'])->name('helpers.store');
    Route::delete('/helpers/{helper}', [HelperController::class, 'destroy'])->name('helpers.destroy');

    // Care notes.
    Route::get('/notes', [NoteController::class, 'index'])->name('notes');
    Route::post('/notes', [NoteController::class, 'store'])->name('notes.store');
    Route::delete('/notes/{note}', [NoteController::class, 'destroy'])->name('notes.destroy');

    // The copyable plain-text care summary.
    Route::get('/summary', [SummaryController::class, 'index'])->name('summary');

    // Settings: workspace/parent profile and the WorkOS-linked account.
    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

    // Billing: subscribe, cancel, plan status, Stripe portal.
    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::post('/billing/subscribe', [BillingController::class, 'subscribe'])->name('billing.subscribe');
    Route::post('/billing/portal', [BillingController::class, 'portal'])->name('billing.portal');
    Route::post('/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');

    Route::get('/checkout/success', [BillingController::class, 'checkoutSuccess'])->name('checkout.success');
    Route::get('/checkout/cancel', [BillingController::class, 'checkoutCancel'])->name('checkout.cancel');
});
