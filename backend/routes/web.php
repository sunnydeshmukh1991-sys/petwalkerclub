<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\Auth\OtpLoginController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Owner\BookingController;
use App\Http\Controllers\Owner\OwnerController;
use App\Http\Controllers\Walker\WalkerController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

// Public
Route::view('/', 'public.home')->name('home');
Route::view('/become-a-walker', 'public.walker')->name('public.walker');
foreach (['terms', 'privacy', 'refunds', 'contact'] as $page) {
    Route::view("/$page", "public.$page")->name("public.$page");
}
Route::post('/webhooks/cashfree', [WebhookController::class, 'cashfree'])->name('cashfree.webhook');
Route::get('/firebase-messaging-sw.js', fn () => response()->view('firebase-sw')->header('Content-Type', 'application/javascript'))->name('firebase.sw');

Route::get('/cron/{token}', \App\Http\Controllers\CronController::class)->middleware('throttle:10,1')->name('cron.run');
Route::get('/install', [\App\Http\Controllers\InstallController::class, 'show'])->name('install');
Route::post('/install', [\App\Http\Controllers\InstallController::class, 'run'])->middleware('throttle:5,1');

// Fallback for hosts where the public/storage symlink can't be created
Route::get('/storage/{path}', function (string $path) {
    abort_if(str_contains($path, '..'), 404);
    $disk = \Illuminate\Support\Facades\Storage::disk('public');
    abort_unless($disk->exists($path), 404);
    return response()->file($disk->path($path), ['Cache-Control' => 'public, max-age=604800']);
})->where('path', '(avatars|pets)/.*')->name('storage.fallback');

// Auth
Route::middleware('guest')->group(function () {
    Route::get('/login', [OtpLoginController::class, 'show'])->name('login');
    Route::get('/walker/login', [OtpLoginController::class, 'walker'])->name('walker.login');
    Route::get('/admin/login', [AdminLoginController::class, 'show'])->name('admin.login');
    Route::post('/admin/login', [AdminLoginController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/otp/send', [OtpLoginController::class, 'send'])->middleware('throttle:10,1')->name('otp.send');
    Route::post('/otp/verify', [OtpLoginController::class, 'verify'])->middleware('throttle:20,1')->name('otp.verify');
});
Route::post('/logout', [OtpLoginController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
    Route::get('/notifications/unread', [NotificationController::class, 'unread'])->name('notifications.unread');
    Route::post('/fcm-token', [NotificationController::class, 'fcmToken'])->name('fcm.token');
});

// Pet owner
Route::middleware('role:owner')->prefix('app')->name('owner.')->group(function () {
    Route::get('/', [OwnerController::class, 'home'])->name('home');
    Route::get('/profile', [OwnerController::class, 'profile'])->name('profile');
    Route::post('/profile', [OwnerController::class, 'saveProfile']);
    Route::get('/pets', [OwnerController::class, 'pets'])->name('pets');
    Route::get('/pets/new', [OwnerController::class, 'createPet'])->name('pets.create');
    Route::post('/pets', [OwnerController::class, 'savePet'])->name('pets.store');
    Route::get('/pets/{pet}/edit', [OwnerController::class, 'editPet'])->name('pets.edit');
    Route::post('/pets/{pet}', [OwnerController::class, 'savePet'])->name('pets.update');
    Route::delete('/pets/{pet}', [OwnerController::class, 'deletePet'])->name('pets.delete');
    Route::get('/pets/{pet}/vaccine', [OwnerController::class, 'vaccine'])->name('pets.vaccine');

    Route::get('/book', [BookingController::class, 'create'])->name('book');
    Route::post('/book/quote', [BookingController::class, 'quote'])->name('book.quote');
    Route::post('/book', [BookingController::class, 'store'])->name('book.store');
    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings');
    Route::get('/bookings/{booking:code}', [BookingController::class, 'show'])->name('bookings.show');
    Route::get('/bookings/{booking:code}/live', [BookingController::class, 'live'])->name('bookings.live');
    Route::get('/bookings/{booking:code}/pay', [BookingController::class, 'pay'])->name('bookings.pay');
    Route::get('/bookings/{booking:code}/paid', [BookingController::class, 'paid'])->name('bookings.paid');
    Route::post('/bookings/{booking:code}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::post('/bookings/{booking:code}/rate', [BookingController::class, 'rate'])->name('bookings.rate');
});

// Pet walker
Route::middleware('role:walker')->prefix('walker')->name('walker.')->group(function () {
    Route::get('/', [WalkerController::class, 'home'])->name('home');
    Route::get('/kyc', [WalkerController::class, 'kyc'])->name('kyc');
    Route::post('/kyc', [WalkerController::class, 'saveKyc']);
    Route::post('/online', [WalkerController::class, 'toggleOnline'])->name('online');
    Route::post('/location', [WalkerController::class, 'location'])->name('location');
    Route::get('/requests', [WalkerController::class, 'requests'])->name('requests');
    Route::get('/jobs', [WalkerController::class, 'jobs'])->name('jobs');
    Route::get('/jobs/{booking:code}', [WalkerController::class, 'show'])->name('jobs.show');
    Route::post('/jobs/{booking:code}/rate', [WalkerController::class, 'rate'])->name('jobs.rate');
    Route::post('/jobs/{booking:code}/{action}', [WalkerController::class, 'action'])->whereIn('action', ['accept', 'decline', 'start', 'complete', 'release'])->name('jobs.action');
    Route::get('/earnings', [WalkerController::class, 'earnings'])->name('earnings');
});

// Admin
Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');

    Route::get('/bookings', [Admin\BookingController::class, 'index'])->name('bookings');
    Route::get('/bookings/{booking:code}', [Admin\BookingController::class, 'show'])->name('bookings.show');
    Route::post('/bookings/{booking:code}/cancel', [Admin\BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::post('/bookings/{booking:code}/assign', [Admin\BookingController::class, 'assign'])->name('bookings.assign');
    Route::post('/bookings/{booking:code}/status', [Admin\BookingController::class, 'status'])->name('bookings.status');
    Route::post('/bookings/{booking:code}/verify-payment', [Admin\BookingController::class, 'verifyPayment'])->name('bookings.verify');
    Route::post('/bookings/{booking:code}/payout', [Admin\BookingController::class, 'payout'])->name('bookings.payout');

    Route::get('/owners', [Admin\UserController::class, 'owners'])->name('owners');
    Route::get('/owners/{user}', [Admin\UserController::class, 'showOwner'])->name('owners.show');
    Route::get('/walkers', [Admin\UserController::class, 'walkers'])->name('walkers');
    Route::get('/walkers/live', [Admin\UserController::class, 'liveWalkers'])->name('walkers.live');
    Route::get('/walkers/{user}', [Admin\UserController::class, 'showWalker'])->name('walkers.show');
    Route::get('/pets/{pet}/vaccine', [Admin\UserController::class, 'petVaccine'])->name('pets.vaccine');
    Route::get('/walkers/{user}/doc/{doc}', [Admin\UserController::class, 'kycDoc'])->name('walkers.doc');
    Route::post('/walkers/{user}/kyc', [Admin\UserController::class, 'kyc'])->name('walkers.kyc');
    Route::post('/users/{user}/ban', [Admin\UserController::class, 'ban'])->name('users.ban');

    Route::get('/areas', [Admin\CatalogController::class, 'areas'])->name('areas');
    Route::post('/areas/{area?}', [Admin\CatalogController::class, 'saveArea'])->name('areas.save');
    Route::delete('/areas/{area}', [Admin\CatalogController::class, 'deleteArea'])->name('areas.delete');
    Route::get('/pet-types', [Admin\CatalogController::class, 'petTypes'])->name('pet-types');
    Route::post('/pet-types/{petType?}', [Admin\CatalogController::class, 'savePetType'])->name('pet-types.save');
    Route::delete('/pet-types/{petType}', [Admin\CatalogController::class, 'deletePetType'])->name('pet-types.delete');
    Route::get('/surge', [Admin\CatalogController::class, 'surge'])->name('surge');
    Route::post('/surge/{surge?}', [Admin\CatalogController::class, 'saveSurge'])->name('surge.save');
    Route::post('/surge/{surge}/toggle', [Admin\CatalogController::class, 'toggleSurge'])->name('surge.toggle');
    Route::delete('/surge/{surge}', [Admin\CatalogController::class, 'deleteSurge'])->name('surge.delete');

    Route::get('/reports', [Admin\ReportController::class, 'index'])->name('reports');
    Route::get('/reports/export', [Admin\ReportController::class, 'export'])->name('reports.export');

    Route::get('/system', [Admin\SettingsController::class, 'system'])->name('system');
    Route::post('/system/cron-token', [Admin\SettingsController::class, 'newCronToken'])->name('system.cron-token');
    Route::post('/system/update', [Admin\SettingsController::class, 'runUpdates'])->name('system.update');
    Route::get('/settings/{group?}', [Admin\SettingsController::class, 'edit'])->name('settings');
    Route::post('/settings/{group}', [Admin\SettingsController::class, 'update'])->name('settings.update');
    Route::post('/settings/{group}/test', [Admin\SettingsController::class, 'test'])->name('settings.test');
    Route::get('/account', [Admin\SettingsController::class, 'account'])->name('account');
    Route::post('/account', [Admin\SettingsController::class, 'saveAccount']);
    Route::post('/account/admins', [Admin\SettingsController::class, 'addAdmin'])->name('account.add');
});
