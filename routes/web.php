<?php

use App\Http\Controllers\LetterConfirmationController;
use App\Http\Controllers\LetterController;
use App\Http\Controllers\LetterManageController;
use App\Http\Controllers\MyLettersController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LetterController::class, 'create'])->name('home');

Route::prefix('cartas')->name('letters.')->group(function () {
    Route::post('/', [LetterController::class, 'store'])->middleware('throttle:letters')->name('store');
    Route::get('enviada', [LetterController::class, 'sent'])->name('sent');
    Route::get('{letter}/confirmar', LetterConfirmationController::class)->whereUuid('letter')->name('confirm');

    Route::get('gerenciar/{token}', [LetterManageController::class, 'show'])->name('manage');
    Route::post('gerenciar/{token}/cancelar', [LetterManageController::class, 'cancel'])
        ->middleware('throttle:20,1')
        ->name('cancel');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [MyLettersController::class, 'index'])->name('dashboard');

    Route::prefix('minhas-cartas/{letter}')->name('my-letters.')->whereUuid('letter')->group(function () {
        Route::get('/', [MyLettersController::class, 'show'])->name('show');
        Route::get('editar', [MyLettersController::class, 'edit'])->name('edit');
        Route::put('/', [MyLettersController::class, 'update'])->name('update');
        Route::post('cancelar', [MyLettersController::class, 'cancel'])->name('cancel');
        Route::post('agendar', [MyLettersController::class, 'confirm'])->name('confirm');
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
