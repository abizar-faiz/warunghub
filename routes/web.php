<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\OwnerWarungController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicWarungController;
use App\Http\Controllers\RecommendationController;
use Illuminate\Support\Facades\Route;

// Halaman Publik WarungHub (Tanpa Perlu Login)
Route::get('/', [PublicWarungController::class, 'index'])->name('home');
Route::get('/warung/{warung}', [PublicWarungController::class, 'show'])->name('warung.show');
Route::get('/rekomendasi', [RecommendationController::class, 'index'])->name('rekomendasi');

// Halaman Dashboard & Pengelolaan (Wajib Login)
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [OwnerWarungController::class, 'index'])->name('dashboard');

    // Rute Khusus Pemilik Warung
    Route::prefix('owner')->name('owner.')->group(function () {
        Route::get('/warungs/create', [OwnerWarungController::class, 'create'])->name('warungs.create');
        Route::post('/warungs', [OwnerWarungController::class, 'store'])->name('warungs.store');
        Route::get('/warungs/{warung}/manage', [OwnerWarungController::class, 'manage'])->name('warungs.manage');
        Route::put('/warungs/{warung}', [OwnerWarungController::class, 'update'])->name('warungs.update');
        Route::post('/warungs/{warung}/submit', [OwnerWarungController::class, 'submitVerification'])->name('warungs.submit');
        Route::post('/warungs/{warung}/archive', [OwnerWarungController::class, 'toggleArchive'])->name('warungs.archive');

        Route::post('/warungs/{warung}/menus', [OwnerWarungController::class, 'storeMenu'])->name('menus.store');
        Route::patch('/menus/{menu}/availability', [OwnerWarungController::class, 'updateMenuAvailability'])->name('menus.availability');
        Route::patch('/menus/{menu}/price', [OwnerWarungController::class, 'updateMenuPrice'])->name('menus.price');
        Route::delete('/menus/{menu}', [OwnerWarungController::class, 'destroyMenu'])->name('menus.destroy');
    });

    // Rute Khusus Administrator
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'index'])->name('dashboard');
        Route::post('/warungs/{warung}/approve', [AdminController::class, 'approve'])->name('warungs.approve');
        Route::post('/warungs/{warung}/reject', [AdminController::class, 'reject'])->name('warungs.reject');
        Route::post('/warungs/{warung}/suspend', [AdminController::class, 'suspend'])->name('warungs.suspend');

        Route::post('/categories', [AdminController::class, 'storeCategory'])->name('categories.store');
        Route::patch('/categories/{category}', [AdminController::class, 'updateCategory'])->name('categories.update');
        Route::delete('/categories/{category}', [AdminController::class, 'destroyCategory'])->name('categories.destroy');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';