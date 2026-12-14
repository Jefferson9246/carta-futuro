<?php

use App\Http\Controllers\LetterConfirmationController;
use App\Http\Controllers\LetterController;
use App\Http\Controllers\LetterManageController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', [LetterController::class, 'create'])->name('home');

Route::prefix('cartas')->name('letters.')->group(function () {
    Route::post('/', [LetterController::class, 'store'])->middleware('throttle:letters')->name('store');
    Route::get('enviada', [LetterController::class, 'sent'])->name('sent');
    Route::get('{letter}/confirmar', LetterConfirmationController::class)->name('confirm');

    Route::get('gerenciar/{token}', [LetterManageController::class, 'show'])->name('manage');
    Route::post('gerenciar/{token}/cancelar', [LetterManageController::class, 'cancel'])
        ->middleware('throttle:20,1')
        ->name('cancel');
});

Route::get('dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
