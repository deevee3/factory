<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\SettingsController;
use App\Models\Room;
use App\Services\DatabaseStatus;
use Illuminate\Support\Facades\Route;

/*
 * Public landing page. A visitor can read the product story and the seed demo
 * room (title, description, invite code) — there is no public feed, no search,
 * and no way into a room without signing in and holding a valid invite code.
 */
Route::get('/', function (DatabaseStatus $db) {
    $demoRoom = null;
    $demoPosts = collect();
    $rules = collect();

    if ($db->reachable()) {
        $demoRoom = Room::where('status', 'active')->first();

        if ($demoRoom) {
            $demoPosts = $demoRoom->posts()->take(5)->get();
            $rules = $demoRoom->rules()->get();
        }
    }

    return view('welcome', [
        'demoRoom' => $demoRoom,
        'demoPosts' => $demoPosts,
        'rules' => $rules,
        'dbReady' => $db->reachable(),
    ]);
})->name('home');

/*
 * Sign-in through the shared Albert Pass WorkOS application (one WorkOS
 * application for every factory app; this app registers only its own
 * callback/redirect URL under it).
 */
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::get('/auth/start', [AuthController::class, 'login'])->name('auth.start')->middleware('guest');
Route::get('/authenticate', [AuthController::class, 'callback'])->name('auth.callback')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

/*
 * Signed-in area: join a room, read a room, post, reply, manage a room,
 * subscribe, and check the account.
 */
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/join', [RoomController::class, 'joinForm'])->name('join');
    Route::post('/join', [RoomController::class, 'join'])->name('join.submit');
    Route::post('/rooms/create', [RoomController::class, 'create'])->name('rooms.create');

    Route::get('/rooms/{room}', [RoomController::class, 'feed'])->name('rooms.feed');
    Route::post('/rooms/{room}/posts', [RoomController::class, 'storePost'])->name('rooms.posts.store');
    Route::post('/posts/{post}/replies', [RoomController::class, 'storeReply'])->name('posts.replies.store');
    Route::post('/rooms/{room}/leave', [RoomController::class, 'leave'])->name('rooms.leave');

    Route::get('/rooms/{room}/settings', [RoomController::class, 'settings'])->name('rooms.settings');
    Route::put('/rooms/{room}/settings', [RoomController::class, 'updateSettings'])->name('rooms.settings.update');
    Route::delete('/rooms/{room}', [RoomController::class, 'destroyRoom'])->name('rooms.delete');

    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::post('/billing/subscribe', [BillingController::class, 'subscribe'])->name('billing.subscribe');
    Route::post('/billing/portal', [BillingController::class, 'portal'])->name('billing.portal');
    Route::post('/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');

    Route::get('/checkout/success', [BillingController::class, 'checkoutSuccess'])->name('checkout.success');
    Route::get('/checkout/cancel', [BillingController::class, 'checkoutCancel'])->name('checkout.cancel');

    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
});
