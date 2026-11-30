<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\InboxController;
use App\Http\Controllers\ReminderController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RuleController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SuggestionController;
use App\Http\Controllers\TaskController;
use App\Models\Rule;
use App\Models\User;
use App\Support\DemoData;
use Illuminate\Support\Facades\Route;

/*
 * Public: the landing page explains the app and shows a non-interactive preview
 * built from the seed rows already in the database. There are no fake buttons —
 * the only action offered is sign-in.
 */
Route::get('/', function () {
    // The preview is real data from the database, not a hardcoded mock: it is
    // the same seed rows the app gives a signed-in user.
    $demo = User::firstOrCreate(['email' => 'demo@afterthought.app'], ['name' => 'Demo preview']);
    DemoData::seed($demo);

    return view('welcome', [
        'previewRules' => Rule::where('user_id', $demo->id)->orderBy('score', 'desc')->get(),
        'previewEvents' => $demo->calendarEvents()->orderBy('start_at')->limit(3)->get(),
        'previewMessages' => $demo->inboxMessages()->orderBy('received_at')->limit(4)->get(),
    ]);
})->name('home');

/*
 * WorkOS AuthKit sign-in through the shared Albert Pass application.
 * This app registers only its own redirect URL under that one WorkOS app.
 */
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::get('/auth/start', [AuthController::class, 'login'])->name('auth.start')->middleware('guest');
Route::get('/authenticate', [AuthController::class, 'callback'])->name('auth.callback')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

/*
 * Signed-in area: everything the PRD's app pages describe. Cashier's own
 * POST /stripe/webhook is registered by the package.
 */
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/run-rules', [DashboardController::class, 'runRules'])->name('rules.run');

    Route::get('/inbox', [InboxController::class, 'index'])->name('inbox.index');
    Route::post('/inbox/import', [InboxController::class, 'import'])->name('inbox.import');
    Route::get('/inbox/messages/{message}', [InboxController::class, 'show'])->name('inbox.show');
    Route::post('/inbox/messages/{message}/status', [InboxController::class, 'setStatus'])->name('inbox.status');

    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
    Route::post('/calendar/import', [CalendarController::class, 'import'])->name('calendar.import');
    Route::post('/calendar/events/{event}/reminder', [CalendarController::class, 'addReminder'])->name('calendar.reminder');
    Route::post('/calendar/events/{event}/snooze', [CalendarController::class, 'snooze'])->name('calendar.snooze');

    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::post('/tasks/{task}/complete', [TaskController::class, 'complete'])->name('tasks.complete');
    Route::post('/tasks/{task}/snooze', [TaskController::class, 'snooze'])->name('tasks.snooze');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.delete');

    Route::get('/suggestions', [SuggestionController::class, 'index'])->name('suggestions.index');
    Route::get('/suggestions/{suggestion}', [SuggestionController::class, 'show'])->name('suggestions.show');
    Route::post('/suggestions/{suggestion}/accept', [SuggestionController::class, 'accept'])->name('suggestions.accept');
    Route::put('/suggestions/{suggestion}', [SuggestionController::class, 'update'])->name('suggestions.update');
    Route::post('/suggestions/{suggestion}/ignore', [SuggestionController::class, 'ignore'])->name('suggestions.ignore');
    Route::post('/suggestions/{suggestion}/snooze', [SuggestionController::class, 'snooze'])->name('suggestions.snooze');

    Route::get('/rules', [RuleController::class, 'index'])->name('rules.index');
    Route::post('/rules/{rule}/toggle', [RuleController::class, 'toggle'])->name('rules.toggle');
    Route::put('/rules/{rule}', [RuleController::class, 'update'])->name('rules.update');

    Route::get('/imports', [ImportController::class, 'index'])->name('imports.index');
    Route::post('/imports', [ImportController::class, 'store'])->name('imports.store');
    Route::post('/imports/{import}/retry', [ImportController::class, 'retry'])->name('imports.retry');
    Route::get('/imports/sample/{source}', [ImportController::class, 'sample'])->name('imports.sample');

    Route::get('/reminders', [ReminderController::class, 'index'])->name('reminders.index');
    Route::post('/reminders/{reminder}/snooze', [ReminderController::class, 'snooze'])->name('reminders.snooze');
    Route::post('/reminders/{reminder}/complete', [ReminderController::class, 'complete'])->name('reminders.complete');
    Route::delete('/reminders/{reminder}', [ReminderController::class, 'destroy'])->name('reminders.delete');

    Route::get('/activity', [ActivityController::class, 'index'])->name('activity.index');
    Route::get('/activity/export', [ActivityController::class, 'export'])->name('activity.export');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/download', [ReportController::class, 'download'])->name('reports.download');

    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::post('/settings/reset-demo', [SettingsController::class, 'resetDemo'])->name('settings.reset');

    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::post('/billing/subscribe', [BillingController::class, 'subscribe'])->name('billing.subscribe');
    Route::post('/billing/portal', [BillingController::class, 'portal'])->name('billing.portal');
    Route::post('/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');

    Route::get('/checkout/success', [BillingController::class, 'checkoutSuccess'])->name('checkout.success');
    Route::get('/checkout/cancel', [BillingController::class, 'checkoutCancel'])->name('checkout.cancel');
});
