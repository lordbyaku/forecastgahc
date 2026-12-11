<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\DailyRevenueController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GeminiSettingController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SegmentReportController;
use App\Http\Controllers\SharedViewController;
use App\Http\Controllers\ShareLinkController;
use App\Http\Controllers\ThemeController;
use App\Http\Controllers\TrisnaController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Halaman tamu
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
});

// Link share read-only (tanpa login)
Route::get('/share/{token}', [SharedViewController::class, 'show'])
    ->where('token', '[A-Za-z0-9]{40}')
    ->middleware('throttle:60,1')
    ->name('share.show');

// Deploy hook didaftarkan di bootstrap/app.php (di luar grup web: tanpa sesi/cache database).

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/meeting-room', [AvailabilityController::class, 'index'])->name('availability.index');
    Route::get('/meeting-room/check', [AvailabilityController::class, 'check'])->name('availability.check');

    Route::patch('/bookings/{booking}/status', [BookingController::class, 'quickStatus'])->name('bookings.status');
    Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::resource('bookings', BookingController::class);

    Route::get('/revenue', [DailyRevenueController::class, 'index'])->name('revenue.index');
    Route::post('/revenue', [DailyRevenueController::class, 'store'])->name('revenue.store');
    Route::post('/revenue/{revenue}/lock', [DailyRevenueController::class, 'toggleLock'])->name('revenue.lock');
    Route::post('/revenue/import', [DailyRevenueController::class, 'importPreview'])->name('revenue.import');
    Route::post('/revenue/import/confirm', [DailyRevenueController::class, 'importConfirm'])->name('revenue.import.confirm');
    Route::get('/revenue/template', [DailyRevenueController::class, 'template'])->name('revenue.template');

    Route::get('/budget', [BudgetController::class, 'index'])->name('budget.index');
    Route::get('/budget/export', [BudgetController::class, 'export'])->name('budget.export');
    Route::get('/budget/{year}/input', [BudgetController::class, 'edit'])->whereNumber('year')->name('budget.edit');
    Route::put('/budget/{year}', [BudgetController::class, 'update'])->whereNumber('year')->name('budget.update');

    Route::get('/laporan/segment', [SegmentReportController::class, 'index'])->name('segments.index');
    Route::get('/laporan/segment/export', [SegmentReportController::class, 'export'])->name('segments.export');

    Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/laporan/kontak', [ReportController::class, 'contacts'])->name('reports.contacts');
    Route::get('/laporan/kontak/export', [ReportController::class, 'contactsExport'])->name('reports.contacts.export');
    Route::get('/laporan/forecast', [ReportController::class, 'bookings'])->name('reports.bookings');
    Route::get('/laporan/revenue', [ReportController::class, 'revenue'])->name('reports.revenue');

    Route::get('/master/ai-trisna', [GeminiSettingController::class, 'edit'])->name('settings.gemini');
    Route::put('/master/ai-trisna', [GeminiSettingController::class, 'update'])->name('settings.gemini.update');
    Route::delete('/master/ai-trisna', [GeminiSettingController::class, 'destroy'])->name('settings.gemini.destroy');
    Route::post('/master/ai-trisna/tes', [GeminiSettingController::class, 'test'])->middleware('throttle:10,1')->name('settings.gemini.test');
    Route::get('/master/{type?}', [MasterDataController::class, 'index'])->name('master.index');
    Route::post('/master/{type}', [MasterDataController::class, 'store'])->name('master.store');
    Route::put('/master/{type}/{id}', [MasterDataController::class, 'update'])->whereNumber('id')->name('master.update');
    Route::delete('/master/{type}/{id}', [MasterDataController::class, 'destroy'])->whereNumber('id')->name('master.destroy');

    Route::get('/pengguna', [UserController::class, 'index'])->name('users.index');
    Route::post('/pengguna', [UserController::class, 'store'])->name('users.store');
    Route::put('/pengguna/{user}', [UserController::class, 'update'])->name('users.update');

    Route::get('/share-links', [ShareLinkController::class, 'index'])->name('share-links.index');
    Route::post('/share-links', [ShareLinkController::class, 'store'])->name('share-links.store');
    Route::post('/share-links/{shareLink}/revoke', [ShareLinkController::class, 'revoke'])->name('share-links.revoke');

    Route::get('/riwayat', [ActivityLogController::class, 'index'])->name('logs.index');

    Route::put('/tema', [ThemeController::class, 'update'])->name('theme.update');
    Route::get('/panduan', GuideController::class)->name('guide');
    Route::post('/trisna', [TrisnaController::class, 'ask'])->middleware('throttle:20,1')->name('trisna.ask');

    Route::get('/akun/pin', [ProfileController::class, 'edit'])->name('profile.pin');
    Route::put('/akun/pin', [ProfileController::class, 'updatePin'])->name('profile.pin.update');
});
