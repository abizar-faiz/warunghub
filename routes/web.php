<?php

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\AvailabilityController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DeliveryRuleController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\WarungController;
use App\Http\Controllers\Pemilik\AvailabilityController as PemilikAvailabilityController;
use App\Http\Controllers\Pemilik\DashboardController as PemilikDashboardController;
use App\Http\Controllers\Pemilik\MenuController as PemilikMenuController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicAnalyticsController;
use App\Http\Controllers\PublicDirectoryController;
use App\Http\Controllers\RecommendationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicDirectoryController::class, 'index'])->name('home');
Route::get('/warung/{slug}', [PublicDirectoryController::class, 'show'])->name('warung.show');
Route::get('/rekomendasi', [RecommendationController::class, 'index'])->name('rekomendasi');
Route::post('/rekomendasi/cek', [RecommendationController::class, 'revalidate'])->name('rekomendasi.cek')->middleware('throttle:60,1');
Route::post('/analitik/klik-whatsapp', [PublicAnalyticsController::class, 'whatsappClicked'])->name('analitik.whatsapp')->middleware('throttle:60,1');

Route::middleware(['auth', 'pemilik'])->prefix('pemilik')->name('pemilik.')->group(function () {
    Route::get('/dashboard', [PemilikDashboardController::class, 'index'])->name('dashboard');

    Route::get('/warung/baru', [PemilikDashboardController::class, 'createWarung'])->name('warung.create');
    Route::post('/warung', [PemilikDashboardController::class, 'storeWarung'])->name('warung.store');
    Route::get('/warung/{warung}/edit', [PemilikDashboardController::class, 'editWarung'])->name('warung.edit');
    Route::put('/warung/{warung}', [PemilikDashboardController::class, 'updateWarung'])->name('warung.update');
    Route::post('/warung/{warung}/delivery', [PemilikDashboardController::class, 'toggleDelivery'])->name('warung.delivery');
    Route::post('/warung/{warung}/verifikasi', [PemilikDashboardController::class, 'submitVerification'])->name('warung.verify');

    Route::get('/warung/{warung}/menu', [PemilikDashboardController::class, 'menus'])->name('menu.index');
    Route::post('/warung/{warung}/menu', [PemilikMenuController::class, 'store'])->name('menu.store');
    Route::patch('/menu/{menu}', [PemilikMenuController::class, 'update'])->name('menu.update');
    Route::delete('/menu/{menu}', [PemilikMenuController::class, 'destroy'])->name('menu.destroy');
    Route::post('/warung/{warung}/kombinasi', [PemilikMenuController::class, 'storeCombination'])->name('menu.combination.store');
    Route::delete('/kombinasi/{combination}', [PemilikMenuController::class, 'destroyCombination'])->name('menu.combination.destroy');

    Route::get('/warung/{warung}/ketersediaan', [PemilikDashboardController::class, 'availabilities'])->name('availability.index');
    Route::post('/warung/{warung}/ketersediaan', [PemilikAvailabilityController::class, 'store'])->name('availability.store');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/aktivitas', [DashboardController::class, 'activity'])->name('activity');

    Route::get('/warung', [WarungController::class, 'index'])->name('warung.index');
    Route::get('/warung/create', [WarungController::class, 'create'])->name('warung.create');
    Route::post('/warung', [WarungController::class, 'store'])->name('warung.store');
    Route::get('/warung/{warung}/edit', [WarungController::class, 'edit'])->name('warung.edit');
    Route::put('/warung/{warung}', [WarungController::class, 'update'])->name('warung.update');
    Route::post('/warung/{warung}/publish', [WarungController::class, 'publish'])->name('warung.publish');
    Route::post('/warung/{warung}/draft', [WarungController::class, 'toDraft'])->name('warung.draft');
    Route::post('/warung/{warung}/archive', [WarungController::class, 'archive'])->name('warung.archive');
    Route::post('/warung/{warung}/restore', [WarungController::class, 'restore'])->name('warung.restore');
    Route::delete('/warung/{warung}', [WarungController::class, 'destroy'])->name('warung.destroy');
    Route::post('/warung/{warung}/delivery', [WarungController::class, 'toggleDelivery'])->name('warung.delivery');

    Route::get('/kategori', [CategoryController::class, 'index'])->name('category.index');
    Route::post('/kategori', [CategoryController::class, 'store'])->name('category.store');
    Route::patch('/kategori/{category}', [CategoryController::class, 'update'])->name('category.update');
    Route::delete('/kategori/{category}', [CategoryController::class, 'destroy'])->name('category.destroy');

    Route::get('/warung/{warung}/menu', [MenuController::class, 'index'])->name('menu.index');
    Route::post('/warung/{warung}/menu', [MenuController::class, 'store'])->name('menu.store');
    Route::patch('/menu/{menu}', [MenuController::class, 'update'])->name('menu.update');
    Route::delete('/menu/{menu}', [MenuController::class, 'destroy'])->name('menu.destroy');
    Route::post('/warung/{warung}/kombinasi', [MenuController::class, 'storeCombination'])->name('menu.combination.store');
    Route::delete('/kombinasi/{combination}', [MenuController::class, 'destroyCombination'])->name('menu.combination.destroy');

    Route::get('/lokasi', [LocationController::class, 'index'])->name('location.index');
    Route::post('/lokasi', [LocationController::class, 'store'])->name('location.store');
    Route::patch('/lokasi/{location}', [LocationController::class, 'update'])->name('location.update');
    Route::delete('/lokasi/{location}', [LocationController::class, 'destroy'])->name('location.destroy');
    Route::post('/tujuan', [LocationController::class, 'storeDestination'])->name('destination.store');
    Route::patch('/tujuan/{destination}', [LocationController::class, 'updateDestination'])->name('destination.update');
    Route::delete('/tujuan/{destination}', [LocationController::class, 'destroyDestination'])->name('destination.destroy');

    Route::get('/warung/{warung}/cakupan', [DeliveryRuleController::class, 'index'])->name('coverage.index');
    Route::post('/warung/{warung}/cakupan', [DeliveryRuleController::class, 'store'])->name('coverage.store');
    Route::patch('/cakupan/{rule}', [DeliveryRuleController::class, 'update'])->name('coverage.update');
    Route::delete('/cakupan/{rule}', [DeliveryRuleController::class, 'destroy'])->name('coverage.destroy');
    Route::post('/cakupan/{rule}/verifikasi', [DeliveryRuleController::class, 'verify'])->name('coverage.verify');
    Route::post('/warung/{warung}/cakupan/uji', [DeliveryRuleController::class, 'test'])->name('coverage.test');

    Route::get('/warung/{warung}/ketersediaan', [AvailabilityController::class, 'index'])->name('availability.index');
    Route::post('/ketersediaan', [AvailabilityController::class, 'store'])->name('availability.store');
    Route::post('/ketersediaan/massal', [AvailabilityController::class, 'bulk'])->name('availability.bulk');

    Route::get('/analitik', [AnalyticsController::class, 'index'])->name('analytics.index');
});

Route::get('/profile', [ProfileController::class, 'edit'])->middleware('auth')->name('profile.edit');
Route::patch('/profile', [ProfileController::class, 'update'])->middleware('auth')->name('profile.update');

require __DIR__.'/auth.php';
