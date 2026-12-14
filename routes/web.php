<?php

use App\Http\Controllers\LetterAttachmentController;
use App\Http\Controllers\LetterConfirmationController;
use App\Http\Controllers\LetterController;
use App\Http\Controllers\LetterManageController;
use App\Http\Controllers\LetterOpenController;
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
    Route::get('gerenciar/{token}/anexos/{attachment}', [LetterAttachmentController::class, 'showForToken'])
        ->name('attachments.show');
    Route::delete('gerenciar/{token}/anexos/{attachment}', [LetterAttachmentController::class, 'destroyForToken'])
        ->middleware('throttle:20,1')
        ->name('attachments.destroy');
});

// Abertura da carta entregue (link secreto enviado no e-mail de entrega).
Route::prefix('abrir/{token}')->name('letters.open')->middleware('throttle:60,1')->group(function () {
    Route::get('/', [LetterOpenController::class, 'show']);
    Route::post('/', [LetterOpenController::class, 'markOpened'])->name('.mark');
    Route::get('anexos/{attachment}', [LetterOpenController::class, 'attachment'])->name('.attachment');
    Route::post('metas/{goal}', [LetterOpenController::class, 'markGoal'])->name('.goal');
    Route::get('responder', [LetterOpenController::class, 'reply'])->name('.reply');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [MyLettersController::class, 'index'])->name('dashboard');

    Route::prefix('minhas-cartas/{letter}')->name('my-letters.')->whereUuid('letter')->group(function () {
        Route::get('/', [MyLettersController::class, 'show'])->name('show');
        Route::get('editar', [MyLettersController::class, 'edit'])->name('edit');
        Route::put('/', [MyLettersController::class, 'update'])->name('update');
        Route::post('cancelar', [MyLettersController::class, 'cancel'])->name('cancel');
        Route::post('agendar', [MyLettersController::class, 'confirm'])->name('confirm');
        Route::get('anexos/{attachment}', [LetterAttachmentController::class, 'show'])
            ->scopeBindings()
            ->name('attachments.show');
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
